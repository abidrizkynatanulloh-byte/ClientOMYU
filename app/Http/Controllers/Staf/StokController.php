<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\LogAktivitas;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Support\KapasitasMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;

class StokController extends Controller
{
    private const SATUAN_INPUT = ['kg', 'g', 'gram', 'gr', 'pcs', 'pack', 'ml', 'liter', 'l'];

    public function __construct(private KapasitasMenu $kapasitasMenu) {}

    public function index(Request $request)
    {
        $statusFilter = in_array($request->get('tab'), ['semua', 'kritis', 'habis'], true) ? $request->get('tab') : 'semua';
        $cari = $request->get('cari');

        $queryBahan = Bahan::query();

        if ($cari) {
            $queryBahan->where('nama', 'like', "%{$cari}%");
        }

        $semuaBahanList = Bahan::all();
        $totalItem = $semuaBahanList->count();
        $stokKritisCount = $semuaBahanList->filter(function ($bahan) {
            return $bahan->stok_tersedia > 0 && $bahan->stok_tersedia <= (float) $bahan->batas_minimum;
        })->count();
        $habisCount = $semuaBahanList->filter(function ($bahan) {
            return $bahan->stok_tersedia <= 0;
        })->count();

        if ($statusFilter === 'kritis') {
            $queryBahan->whereRaw('stok > 0 AND stok <= batas_minimum');
        } elseif ($statusFilter === 'habis') {
            $queryBahan->whereRaw('stok <= 0');
        }

        $daftarBahan = $queryBahan->orderByRaw("FIELD(jenis, 'buah', 'bahan_lain', 'kemasan') ASC")
            ->orderBy('stok', 'asc')
            ->get();

        $queryProduk = Produk::with('kategori')->where('aktif', 1);
        if ($cari) {
            $queryProduk->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhere('barcode', 'like', "%{$cari}%");
            });
        }
        $katalogProduk = $queryProduk->take(12)->get();

        $riwayatStok = RiwayatStok::with(['produk', 'pengguna'])
            ->latest()
            ->take(15)
            ->get();

        $pergerakanBahan = DB::table('pergerakan_stok')
            ->join('bahan', 'bahan.id', '=', 'pergerakan_stok.bahan_id')
            ->select('pergerakan_stok.*', 'bahan.nama as nama_bahan', 'bahan.satuan_dasar')
            ->latest('pergerakan_stok.created_at')
            ->take(15)
            ->get();

        $logAktivitasStok = LogAktivitas::with('pengguna')
            ->whereIn('aksi', [
                'pasokan_bahan_masuk', 'pembuangan_bahan_rusak', 'audit_stok_bahan',
                'penyesuaian_stok', 'catat_waste_gagal_racik',
            ])
            ->latest()
            ->take(15)
            ->get();

        return view('panel.staf.stok.index', compact(
            'daftarBahan',
            'semuaBahanList',
            'totalItem',
            'stokKritisCount',
            'habisCount',
            'statusFilter',
            'katalogProduk',
            'riwayatStok',
            'pergerakanBahan',
            'logAktivitasStok',
            'cari'
        ));
    }

    public function pasokanMasuk(Request $request)
    {
        $request->validate([
            'bahan_id' => 'required|exists:bahan,id',
            'jumlah_masuk' => 'required|numeric|min:0.001',
            'satuan_input' => 'required|in:'.implode(',', self::SATUAN_INPUT),
            'total_harga' => 'nullable|numeric|min:0',
            'catatan' => 'nullable|string|max:255',
        ]);

        $bahan = Bahan::findOrFail($request->bahan_id);
        $jumlahInput = (float) $request->jumlah_masuk;

        try {
            $jumlahFisikDasar = $bahan->konversiKeDasar($request->satuan_input, $jumlahInput);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $jumlahDasar = Bahan::konversiRendemen($jumlahFisikDasar, (float) $bahan->rendemen_standar);

        if ($jumlahDasar <= 0) {
            return back()->with('error', 'Jumlah pasokan setelah rendemen harus lebih dari nol.')->withInput();
        }

        $nilai = $request->filled('total_harga')
            ? (float) $request->total_harga
            : $jumlahDasar * (float) $bahan->biaya_rata_rata;

        try {
            DB::transaction(function () use ($bahan, $jumlahDasar, $jumlahInput, $request, $nilai) {
                $bahanLock = Bahan::whereKey($bahan->id)->lockForUpdate()->firstOrFail();
                $stokSebelum = (float) $bahanLock->stok;
                $stokSesudah = $stokSebelum + $jumlahDasar;

                if ($stokSesudah <= 0) {
                    throw new RuntimeException('Stok setelah pasokan harus lebih dari nol.');
                }

                // Biaya rata-rata bergerak: nilai stok lama + nilai pasokan baru dibagi total stok.
                $biayaRataRataBaru = round(
                    ((($stokSebelum * (float) $bahanLock->biaya_rata_rata) + $nilai) / $stokSesudah),
                    4
                );

                $bahanLock->update([
                    'stok' => $stokSesudah,
                    'biaya_rata_rata' => $biayaRataRataBaru,
                    'aktif' => 1,
                ]);
                $bahanLock->catatPergerakan(
                    'pembelian',
                    $jumlahDasar,
                    $stokSesudah,
                    'pasokan',
                    null,
                    auth()->id(),
                    $request->catatan ?: 'Pasokan bahan masuk',
                    $nilai
                );

                LogAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'aksi' => 'pasokan_bahan_masuk',
                    'tipe_objek' => 'bahan',
                    'id_objek' => $bahan->id,
                    'deskripsi' => 'Staf '.auth()->user()->nama.' menginput pasokan masuk '.$bahan->nama.' sebanyak '.$jumlahInput.' '.$request->satuan_input.' ('.($request->catatan ?: 'Restock Supplier').')',
                    'alasan' => $request->catatan,
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $this->kapasitasMenu->sinkronkan();

        $stokSiapPakai = number_format($jumlahDasar, 2, ',', '.');

        return back()->with('sukses', "Pasokan {$bahan->nama} sebanyak {$jumlahInput} {$request->satuan_input} berhasil ditambahkan. Stok siap pakai bertambah {$stokSiapPakai} {$bahan->satuan_dasar} setelah rendemen. Kas keluar Rp ".number_format($nilai, 0, ',', '.').' dicatat atas nama '.auth()->user()->nama.'. Biaya rata-rata bahan dan HPP per cup ikut disesuaikan.');
    }

    public function catatPembuangan(Request $request)
    {
        $request->validate([
            'bahan_id' => 'required|exists:bahan,id',
            'jumlah_buang' => 'required|numeric|min:0.001',
            'satuan_input' => 'required|in:'.implode(',', self::SATUAN_INPUT),
            'alasan' => 'required|string|min:3|max:255',
        ], [
            'alasan.required' => 'Wajib mengisi alasan pembuangan bahan rusak/busuk.',
        ]);

        $bahan = Bahan::findOrFail($request->bahan_id);
        $jumlahInput = (float) $request->jumlah_buang;

        try {
            $jumlahFisikDasar = $bahan->konversiKeDasar($request->satuan_input, $jumlahInput);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $jumlahDasar = Bahan::konversiRendemen($jumlahFisikDasar, (float) $bahan->rendemen_standar);
        $nilaiRugi = 0.0;

        try {
            DB::transaction(function () use ($bahan, $jumlahDasar, $jumlahInput, $request, &$nilaiRugi) {
                $bahanLock = Bahan::whereKey($bahan->id)->lockForUpdate()->firstOrFail();

                if ((float) $bahanLock->stok < $jumlahDasar) {
                    throw new RuntimeException('Jumlah yang dibuang melebihi stok siap pakai yang tersedia.');
                }

                $stokSesudah = (float) $bahanLock->stok - $jumlahDasar;
                $nilaiRugi = $jumlahDasar * (float) $bahanLock->biaya_rata_rata;
                $bahanLock->update(['stok' => $stokSesudah]);
                $bahanLock->catatPergerakan('rusak', -$jumlahDasar, $stokSesudah, 'pembuangan', null, auth()->id(), $request->alasan, $nilaiRugi);

                LogAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'aksi' => 'pembuangan_bahan_rusak',
                    'tipe_objek' => 'bahan',
                    'id_objek' => $bahan->id,
                    'deskripsi' => 'Pembuangan '.$bahan->nama.' sebanyak '.$jumlahInput.' '.$request->satuan_input.'. Alasan: '.$request->alasan,
                    'alasan' => $request->alasan,
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $this->kapasitasMenu->sinkronkan();

        $stokSiapPakai = number_format($jumlahDasar, 2, ',', '.');
        $rugiTampil = number_format($nilaiRugi, 0, ',', '.');

        return back()->with('sukses', "Pembuangan {$bahan->nama} ({$jumlahInput} {$request->satuan_input}) tercatat setara {$stokSiapPakai} {$bahan->satuan_dasar} siap pakai (rendemen {$bahan->rendemen_standar}%). Kerugian Rp {$rugiTampil} masuk laporan laba rugi.");
    }

    public function toggleAktif(Request $request, $id)
    {
        $bahan = Bahan::findOrFail($id);
        $statusBaru = ! (bool) $bahan->aktif;

        DB::transaction(function () use ($bahan, $statusBaru, $request) {
            $bahan->update(['aktif' => $statusBaru]);

            LogAktivitas::create([
                'pengguna_id' => auth()->id(),
                'aksi' => 'toggle_status_bahan',
                'tipe_objek' => 'bahan',
                'id_objek' => $bahan->id,
                'deskripsi' => 'Mengubah status bahan '.$bahan->nama.' menjadi '.($statusBaru ? 'Tersedia (Aktif)' : 'Tutup (Nonaktif)'),
                'ip_address' => $request->ip(),
            ]);
        });

        $this->kapasitasMenu->sinkronkan();

        if ($request->wantsJson()) {
            return response()->json([
                'sukses' => true,
                'aktif' => $statusBaru,
                'pesan' => 'Status '.$bahan->nama.' berhasil diubah.',
            ]);
        }

        return back()->with('sukses', "Status ketersediaan {$bahan->nama} diubah menjadi ".($statusBaru ? 'Tersedia' : 'Tutup/Nonaktif').'.');
    }

    public function auditBahan(Request $request, $id)
    {
        $request->validate([
            'stok_fisik' => 'required|numeric|min:0',
            'satuan_input' => 'required|in:'.implode(',', self::SATUAN_INPUT),
            'catatan' => 'required|string|min:3|max:255',
        ]);

        $bahan = Bahan::findOrFail($id);

        try {
            $stokFisikDasar = $bahan->konversiKeDasar($request->satuan_input, (float) $request->stok_fisik);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $stokSiapPakai = Bahan::konversiRendemen($stokFisikDasar, (float) $bahan->rendemen_standar);
        $stokSistem = 0.0;
        $selisih = 0.0;
        $nilaiSelisih = 0.0;

        DB::transaction(function () use ($bahan, $stokSiapPakai, $request, &$stokSistem, &$selisih, &$nilaiSelisih) {
            $bahanLock = Bahan::whereKey($bahan->id)->lockForUpdate()->firstOrFail();
            $stokSistem = (float) $bahanLock->stok;
            $selisih = $stokSiapPakai - $stokSistem;
            $nilaiSelisih = $selisih < 0 ? abs($selisih) * (float) $bahanLock->biaya_rata_rata : 0.0;
            $bahanLock->update([
                'stok' => $stokSiapPakai,
                'aktif' => $stokSiapPakai > 0 ? 1 : 0,
            ]);
            $bahanLock->catatPergerakan('opname', $selisih, $stokSiapPakai, 'audit', null, auth()->id(), $request->catatan, $nilaiSelisih);

            LogAktivitas::create([
                'pengguna_id' => auth()->id(),
                'aksi' => 'audit_stok_bahan',
                'tipe_objek' => 'bahan',
                'id_objek' => $bahan->id,
                'deskripsi' => 'Audit stok '.$bahan->nama.' disesuaikan dari '.$stokSistem.' menjadi '.$stokSiapPakai.' (Selisih: '.$selisih.').',
                'alasan' => $request->catatan,
                'ip_address' => $request->ip(),
                'nilai_sebelum' => ['stok' => $stokSistem],
                'nilai_sesudah' => ['stok' => $stokSiapPakai, 'selisih' => $selisih],
            ]);
        });

        $this->kapasitasMenu->sinkronkan();

        $stokTampil = number_format($stokSiapPakai, 2, ',', '.');
        $pesanRugi = $nilaiSelisih > 0
            ? ' Kerugian selisih Rp '.number_format($nilaiSelisih, 0, ',', '.').' masuk laporan laba rugi.'
            : '';

        return back()->with('sukses', "Audit opname {$bahan->nama} berhasil. Input fisik {$request->stok_fisik} {$request->satuan_input} dengan rendemen {$bahan->rendemen_standar}% menjadi {$stokTampil} {$bahan->satuan_dasar} siap pakai.".$pesanRugi);
    }

    public function penyesuaian(Request $request, $id)
    {
        $request->validate([
            'tipe_aksi' => 'required|in:tambah,kurang,atur',
            'jumlah' => [
                'required',
                Rule::when(
                    $request->input('tipe_aksi') === 'atur',
                    ['integer', 'min:0'],
                    ['integer', 'min:1']
                ),
            ],
            'alasan' => 'required|string|min:3|max:255',
        ]);

        $produk = Produk::findOrFail($id);
        $jumlahInput = (int) $request->jumlah;
        $alasan = $request->alasan;
        $stokLama = 0;
        $stokBaru = 0;
        $selisih = 0;
        $jenisRiwayat = 'penyesuaian';

        try {
            DB::transaction(function () use ($id, $request, $jumlahInput, $alasan, &$produk, &$stokLama, &$stokBaru, &$selisih, &$jenisRiwayat) {
                $produk = Produk::whereKey($id)->lockForUpdate()->firstOrFail();
                $stokLama = (int) $produk->stok;
                $stokManualLama = (int) $produk->stok_manual;

                if ($request->tipe_aksi === 'tambah') {
                    $selisih = $jumlahInput;
                    $stokBaru = $stokLama + $jumlahInput;
                    $jenisRiwayat = 'masuk';
                } elseif ($request->tipe_aksi === 'kurang') {
                    if ($stokLama < $jumlahInput) {
                        throw new RuntimeException('Jumlah pengurangan melebihi stok yang tersedia.');
                    }

                    $selisih = -$jumlahInput;
                    $stokBaru = $stokLama - $jumlahInput;
                } else {
                    $stokBaru = $jumlahInput;
                    $selisih = $stokBaru - $stokLama;
                }

                if ($stokBaru < 0) {
                    throw new RuntimeException('Stok akhir tidak boleh kurang dari nol.');
                }

                $stokManualBaru = $stokManualLama + $selisih;
                $produk->update(['stok' => $stokBaru, 'stok_manual' => $stokManualBaru]);

                RiwayatStok::create([
                    'produk_id' => $produk->id,
                    'pengguna_id' => auth()->id(),
                    'jenis' => $jenisRiwayat,
                    'jumlah' => $selisih,
                    'stok_setelah' => $stokBaru,
                    'catatan' => $alasan,
                ]);

                LogAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'aksi' => 'penyesuaian_stok',
                    'tipe_objek' => 'produk',
                    'id_objek' => $produk->id,
                    'deskripsi' => 'Penyesuaian stok '.$produk->nama.' dari '.$stokLama.' ke '.$stokBaru.' ('.$alasan.')',
                    'alasan' => $alasan,
                    'ip_address' => $request->ip(),
                    'nilai_sebelum' => ['stok' => $stokLama],
                    'nilai_sesudah' => ['stok' => $stokBaru],
                ]);
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return back()->with('sukses', "Stok {$produk->nama} berhasil disesuaikan menjadi {$stokBaru}.");
    }
}
