<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\KerugianProduk;
use App\Models\LogAktivitas;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Models\VarianProduk;
use App\Support\KapasitasMenu;
use App\Support\ResepItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ProduksiController extends Controller
{
    public function __construct(
        private KapasitasMenu $kapasitasMenu,
        private ResepItem $resepItem
    ) {}

    public function index()
    {
        $pesananAktif = Pesanan::with(['itemPesanan.produk', 'pembayaran'])
            ->whereIn('status_pesanan', ['diproses', 'dikonfirmasi', 'menunggu_verifikasi'])
            ->where('status_pembayaran', 'lunas')
            ->orderByRaw("FIELD(status_pesanan, 'diproses', 'dikonfirmasi', 'menunggu_verifikasi') ASC")
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($pesanan) {
                $pesanan->durasi_menit = (int) $pesanan->created_at->diffInMinutes(now());
                $pesanan->rincianItem = $pesanan->itemPesanan->mapWithKeys(function ($item) {
                    return [$item->id => $this->resepItem->rincian(
                        $item->resep_id ? (int) $item->resep_id : null,
                        $item->varian_id ? (int) $item->varian_id : null,
                        is_array($item->detail_mix) ? $item->detail_mix : null,
                    )];
                });

                return $pesanan;
            });

        $totalAktifCount = $pesananAktif->count();

        if ($totalAktifCount >= 5) {
            $statusBeban = 'Pagi Ramai';
            $bebanWarna = 'merah';
        } elseif ($totalAktifCount >= 2) {
            $statusBeban = 'Sedang';
            $bebanWarna = 'oranye';
        } else {
            $statusBeban = 'Santai';
            $bebanWarna = 'hijau';
        }

        $daftarProduk = Produk::where('aktif', 1)->orderBy('nama')->get();
        $daftarBahan = Bahan::where('aktif', 1)->orderBy('nama')->get();

        return view('panel.staf.produksi.index', compact(
            'pesananAktif',
            'totalAktifCount',
            'statusBeban',
            'bebanWarna',
            'daftarProduk',
            'daftarBahan'
        ));
    }

    public function mulaiRacik(Request $request, $id)
    {
        $pesanan = Pesanan::findOrFail($id);

        if (in_array($pesanan->status_pesanan, ['selesai', 'dibatalkan', 'kedaluwarsa', 'siap_diambil'], true)) {
            return back()->with('error', 'Pesanan tidak dapat diproses karena sudah selesai, dibatalkan, atau siap diambil.');
        }

        if ($pesanan->status_pembayaran !== 'lunas') {
            return back()->with('error', 'Pembayaran pesanan belum diverifikasi.');
        }

        if ($pesanan->status_pesanan === 'diproses') {
            return back()->with('info', 'Pesanan ini sudah sedang diracik.');
        }

        DB::transaction(function () use ($pesanan, $request) {
            $pesanan->status_pesanan = 'diproses';
            $pesanan->ditangani_oleh = auth()->id();
            $pesanan->save();

            LogAktivitas::create([
                'pengguna_id' => auth()->id(),
                'aksi' => 'mulai_racik_produksi',
                'tipe_objek' => 'pesanan',
                'id_objek' => $pesanan->id,
                'deskripsi' => 'Barista '.auth()->user()->nama.' mulai meracik pesanan #'.$pesanan->kode_pesanan,
                'ip_address' => $request->ip(),
                'nilai_sesudah' => ['status_pesanan' => 'diproses'],
            ]);
        });

        return back()->with('sukses', 'Pesanan #'.$pesanan->kode_pesanan.' sekarang sedang diracik di blender.');
    }

    public function selesaiRacik(Request $request, $id)
    {
        $pesanan = Pesanan::findOrFail($id);

        if (! in_array($pesanan->status_pesanan, ['diproses', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Pesanan harus diproses terlebih dahulu sebelum ditandai selesai.');
        }

        if ($pesanan->status_pembayaran !== 'lunas') {
            return back()->with('error', 'Pembayaran pesanan belum diverifikasi.');
        }

        try {
            DB::transaction(function () use ($pesanan, $request) {
                $pesanan->catatPenguranganStokProduksi(auth()->id());
                $pesanan->status_pesanan = 'siap_diambil';
                $pesanan->ditangani_oleh = auth()->id();
                $pesanan->save();

                LogAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'aksi' => 'selesai_racik_produksi',
                    'tipe_objek' => 'pesanan',
                    'id_objek' => $pesanan->id,
                    'deskripsi' => 'Barista '.auth()->user()->nama.' menyelesaikan racikan pesanan #'.$pesanan->kode_pesanan.' (Siap Diambil)',
                    'ip_address' => $request->ip(),
                    'nilai_sesudah' => ['status_pesanan' => 'siap_diambil'],
                ]);
            });
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->kapasitasMenu->sinkronkan();

        return back()->with('sukses', 'Pesanan #'.$pesanan->kode_pesanan.' selesai diracik dan dipindahkan ke meja Pick-Up!');
    }

    public function catatGagal(Request $request)
    {
        $request->validate([
            'tipe_item' => 'required|in:produk,bahan',
            'item_id' => 'required|integer',
            'jumlah' => 'required|numeric|min:0.001',
            'satuan' => 'nullable|string|max:10',
            'alasan' => 'required|string|min:3|max:255',
        ], [
            'alasan.required' => 'Wajib mengisi alasan bahan tumpah atau gagal racik.',
        ]);

        $alasan = $request->alasan;

        try {
            DB::transaction(function () use ($request, $alasan) {
                if ($request->tipe_item === 'produk') {
                    $jumlahInput = (float) $request->jumlah;

                    if (abs($jumlahInput - round($jumlahInput)) > 0.000001 || $jumlahInput < 1) {
                        throw new RuntimeException('Jumlah waste produk harus bilangan bulat minimal 1 cup.');
                    }

                    $jumlah = (int) $jumlahInput;
                    $produk = Produk::whereKey($request->item_id)->lockForUpdate()->firstOrFail();

                    if ($produk->stok < $jumlah) {
                        throw new RuntimeException('Stok produk '.$produk->nama.' tidak mencukupi untuk dicatat sebagai waste.');
                    }

                    $stokSesudah = $produk->stok - $jumlah;
                    $stokManualBaru = (int) $produk->stok_manual - $jumlah;
                    $produk->update(['stok' => $stokSesudah, 'stok_manual' => $stokManualBaru]);

                    RiwayatStok::create([
                        'produk_id' => $produk->id,
                        'pengguna_id' => auth()->id(),
                        'jenis' => 'penyesuaian',
                        'jumlah' => -$jumlah,
                        'stok_setelah' => $stokSesudah,
                        'catatan' => '[Gagal Racik/Waste] '.$alasan,
                    ]);

                    // Produk jadi yang dibuang bukan penjualan, jadi HPP-nya
                    // dicatat sebagai kerugian non-kas agar masuk laba rugi
                    // dan Buku Mutasi Kas tanpa mengubah saldo kas.
                    $nilaiKerugian = (int) round($this->hitungHppProduk($produk) * $jumlah);

                    KerugianProduk::create([
                        'produk_id' => $produk->id,
                        'nama_produk' => $produk->nama,
                        'pengguna_id' => auth()->id(),
                        'jumlah' => $jumlah,
                        'nilai' => $nilaiKerugian,
                        'alasan' => $alasan,
                    ]);

                    $namaItem = $produk->nama;
                } else {
                    $bahan = Bahan::whereKey($request->item_id)->lockForUpdate()->firstOrFail();
                    $jumlahFisikDasar = $bahan->konversiKeDasar($request->satuan ?: $bahan->satuan_dasar, (float) $request->jumlah);
                    $jumlah = Bahan::konversiRendemen($jumlahFisikDasar, (float) $bahan->rendemen_standar);

                    if ($jumlah <= 0) {
                        throw new RuntimeException('Jumlah waste bahan setelah rendemen harus lebih dari nol.');
                    }

                    if ($bahan->stok_tersedia < $jumlah) {
                        throw new RuntimeException('Stok bahan '.$bahan->nama.' tidak mencukupi untuk dicatat sebagai waste.');
                    }

                    $stokSesudah = (float) $bahan->stok - $jumlah;
                    $nilaiKerugian = $jumlah * (float) $bahan->biaya_rata_rata;
                    $bahan->update(['stok' => $stokSesudah]);
                    $bahan->catatPergerakan('rusak', -$jumlah, $stokSesudah, 'waste', null, auth()->id(), $alasan, $nilaiKerugian);
                    $namaItem = $bahan->nama;
                }

                LogAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'aksi' => 'catat_waste_gagal_racik',
                    'tipe_objek' => $request->tipe_item,
                    'id_objek' => $request->item_id,
                    'deskripsi' => 'Barista '.auth()->user()->nama.' mencatat gagal racik/tumpah '.$namaItem.' sebanyak '.$request->jumlah.': '.$alasan,
                    'alasan' => $alasan,
                    'ip_address' => $request->ip(),
                ]);
            });
        } catch (RuntimeException|InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $this->kapasitasMenu->sinkronkan();

        return back()->with('sukses', 'Laporan bahan tumpah/gagal racik berhasil disimpan dan stok otomatis disesuaikan.');
    }

    /**
     * HPP satu unit produk diambil dari resep varian aktifnya. Produk jadi
     * yang dibuang dinilai sebesar biaya bahan + kemasan yang sudah terpakai.
     */
    private function hitungHppProduk(Produk $produk): float
    {
        $varian = VarianProduk::query()
            ->where('produk_id', $produk->id)
            ->whereHas('resepAktif')
            ->orderByDesc('aktif')
            ->orderBy('id')
            ->first();

        if (! $varian instanceof VarianProduk) {
            return 0.0;
        }

        $hitungan = $this->resepItem->hitung(null, (int) $varian->id);

        return (float) $hitungan['hpp_bahan'] + (float) $hitungan['hpp_kemasan'];
    }
}
