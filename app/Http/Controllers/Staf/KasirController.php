<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Models\VarianProduk;
use App\Support\KapasitasMenu;
use App\Support\MixBuah;
use App\Support\ResepItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class KasirController extends Controller
{
    public function __construct(
        private KapasitasMenu $kapasitasMenu,
        private MixBuah $mixBuah,
        private ResepItem $resepItem,
    ) {}

    public function index(Request $request)
    {
        $kategoriList = Kategori::where('aktif', 1)->get();

        $query = Produk::with('varian')->where('aktif', 1);

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('cari')) {
            $query->where('nama', 'like', '%'.$request->cari.'%');
        }

        $daftarProduk = $query->orderBy('nama', 'asc')->get();
        $daftarBuahMix = $this->mixBuah->daftarBuah();
        $biayaMix = MixBuah::BIAYA_TAMBAHAN;

        return view('panel.staf.kasir.index', compact(
            'daftarProduk',
            'kategoriList',
            'daftarBuahMix',
            'biayaMix'
        ));
    }

    public function simpanTransaksi(Request $request)
    {
        $request->validate([
            'metode_bayar' => 'required|in:tunai,qris,transfer',
            'uang_diterima' => 'nullable|numeric|min:0',
            'nama_pembeli' => 'nullable|string|max:100',
            'telepon_pembeli' => 'nullable|string|max:20',
            'catatan' => 'nullable|string|max:255',
            'referensi_bayar' => 'required_if:metode_bayar,qris,transfer|nullable|string|max:100',
            'bukti_bayar' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
            'items' => 'required|array|min:1',
            'items.*' => 'array',
            'items.*.id' => 'required|exists:produk,id',
            'items.*.varian_id' => 'nullable|integer|exists:varian_produk,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.buah_ids' => 'nullable|array',
            'items.*.buah_ids.*' => 'integer',
        ], [
            'items.required' => 'Pilih minimal satu menu untuk transaksi kasir.',
            'items.min' => 'Pilih minimal satu menu untuk transaksi kasir.',
            'referensi_bayar.required_if' => 'Referensi pembayaran wajib diisi untuk QRIS/transfer.',
        ]);

        $itemsDiminta = collect($request->input('items', []))
            ->map(function (array $item): array {
                $buahIds = collect($item['buah_ids'] ?? [])
                    ->filter(fn ($id): bool => is_numeric($id))
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                return [
                    'id' => (int) $item['id'],
                    'varian_id' => ! empty($item['varian_id']) ? (int) $item['varian_id'] : null,
                    'qty' => (int) $item['qty'],
                    'buah_ids' => $buahIds,
                ];
            })
            ->groupBy(fn (array $item): string => $item['id'].'_'.($item['varian_id'] ?? '0')
                .($item['buah_ids'] !== [] ? '_mix'.implode('-', $item['buah_ids']) : ''))
            ->map(function ($group): array {
                $pertama = $group->first();

                return [
                    'id' => $pertama['id'],
                    'varian_id' => $pertama['varian_id'],
                    'qty' => (int) $group->sum('qty'),
                    'buah_ids' => $pertama['buah_ids'],
                ];
            })
            ->values()
            ->all();

        $buktiPath = null;

        if ($request->hasFile('bukti_bayar')) {
            $buktiPath = $request->file('bukti_bayar')->store('bukti-pembayaran', 'public');
        }

        $pesananId = null;
        $totalAkhir = 0;
        $kembalianAkhir = 0;
        $transaksiSukses = false;

        try {
            DB::transaction(function () use (
                $request,
                $itemsDiminta,
                $buktiPath,
                &$pesananId,
                &$totalAkhir,
                &$kembalianAkhir
            ) {
                $produkList = Produk::whereIn('id', collect($itemsDiminta)->pluck('id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $varianList = VarianProduk::whereIn('id', collect($itemsDiminta)->pluck('varian_id')->filter())
                    ->get()
                    ->keyBy('id');

                $sisaStokProduk = $produkList->mapWithKeys(fn (Produk $produk): array => [
                    $produk->id => (int) $produk->stok,
                ]);

                $itemsData = [];
                $subtotal = 0;

                foreach ($itemsDiminta as $item) {
                    $produk = $produkList->get($item['id']);
                    $qty = $item['qty'];

                    if (! $produk || ! $produk->aktif) {
                        throw new RuntimeException('Produk tidak ditemukan atau sedang tidak aktif.');
                    }

                    $varian = $varianList->get($item['varian_id']);

                    if ($varian && ($varian->produk_id !== $produk->id || ! $varian->aktif)) {
                        throw new RuntimeException('Varian yang dipilih tidak tersedia untuk menu ini.');
                    }

                    if (! $varian) {
                        $varian = $produk->varian()->where('aktif', 1)->first();
                    }

                    $detailMix = null;
                    $namaVarian = $varian?->nama ?? 'Reguler';
                    $hargaSatuan = $varian && $varian->harga > 0 ? (int) $varian->harga : (int) $produk->harga;

                    if ($item['buah_ids'] !== []) {
                        if (! $produk->mix_dinamis) {
                            throw new RuntimeException("Menu {$produk->nama} tidak bisa dipesan versi mix.");
                        }

                        $pilihanMix = $this->susunPilihanMix($produk, $item['buah_ids']);

                        $detailMix = $pilihanMix['detail'];
                        $namaVarian = $pilihanMix['nama_varian'];
                        $hargaSatuan = (int) $pilihanMix['harga'];
                    } elseif ($produk->mix_dinamis) {
                        throw new RuntimeException("Pilih 2 sampai 3 buah untuk menu mix {$produk->nama}.");
                    }

                    if ($sisaStokProduk->get($produk->id) < $qty) {
                        throw new RuntimeException("Stok untuk {$produk->nama} tidak mencukupi (Tersedia: {$sisaStokProduk->get($produk->id)}, Diminta: {$qty}).");
                    }

                    $stokSesudah = $sisaStokProduk->get($produk->id) - $qty;
                    $sisaStokProduk->put($produk->id, $stokSesudah);

                    $lineTotal = $hargaSatuan * $qty;
                    $subtotal += $lineTotal;
                    $itemsData[] = [
                        'produk' => $produk,
                        'varian' => $varian,
                        'nama_varian' => $namaVarian,
                        'detail_mix' => $detailMix,
                        'jumlah' => $qty,
                        'harga' => $hargaSatuan,
                        'subtotal' => $lineTotal,
                        'stok_sesudah' => $stokSesudah,
                    ];
                }

                $total = $subtotal;
                $metodeBayar = $request->metode_bayar;
                $uangDiterima = $metodeBayar === 'tunai'
                    ? (float) $request->uang_diterima
                    : (float) $total;
                $kembalian = max(0, $uangDiterima - $total);

                if ($metodeBayar === 'tunai' && $uangDiterima < $total) {
                    throw new RuntimeException('Uang tunai yang diterima kurang dari total pembayaran.');
                }

                do {
                    $kodePesanan = 'OMYU-POS-'.date('Ymd').'-'.strtoupper(Str::random(6));
                } while (Pesanan::withTrashed()->where('kode_pesanan', $kodePesanan)->exists());

                $pesanan = Pesanan::create([
                    'kode_pesanan' => $kodePesanan,
                    'token_akses' => hash('sha256', Str::random(64)),
                    'jenis' => 'langsung',
                    'nama_pembeli' => $request->filled('nama_pembeli') ? $request->nama_pembeli : 'Pelanggan Kasir',
                    'telepon_pembeli' => $request->filled('telepon_pembeli') ? $request->telepon_pembeli : '-',
                    'email_pembeli' => null,
                    'alamat_pengiriman' => 'Penjualan Langsung Kasir (Takeaway/Dine-In)',
                    'catatan' => $request->catatan,
                    'subtotal' => $subtotal,
                    'ongkir' => 0,
                    'total' => $total,
                    'metode_bayar' => $metodeBayar,
                    'kode_unik' => 0,
                    'status_pembayaran' => 'lunas',
                    'status_pesanan' => 'selesai',
                    'kedaluwarsa_pada' => now()->addDay(),
                    'dibayar_pada' => now(),
                    'ditangani_oleh' => auth()->id(),
                    'uang_diterima' => $uangDiterima,
                    'kembalian' => $kembalian,
                ]);

                $pesananId = $pesanan->id;
                $totalAkhir = $total;
                $kembalianAkhir = $kembalian;

                foreach ($itemsData as $data) {
                    $produk = $data['produk'];
                    $qty = $data['jumlah'];

                    $varian = $data['varian'];
                    $detailMix = $data['detail_mix'];
                    $hitunganResep = $this->resepItem->hitung(null, $varian?->id, $detailMix);

                    $kebutuhanBahan = [];
                    foreach ($hitunganResep['kebutuhan'] as $bahanId => $takaranPerCup) {
                        $kebutuhan = (float) $takaranPerCup * $qty;

                        if ($kebutuhan <= 0) {
                            continue;
                        }

                        $kebutuhanBahan[(int) $bahanId] = ($kebutuhanBahan[(int) $bahanId] ?? 0) + $kebutuhan;
                    }

                    $bahanIds = array_keys($kebutuhanBahan);
                    sort($bahanIds);

                    foreach ($bahanIds as $bahanId) {
                        $bahan = Bahan::whereKey($bahanId)->lockForUpdate()->first();

                        if (! $bahan) {
                            continue;
                        }

                        $kebutuhan = $kebutuhanBahan[$bahanId];

                        if ($bahan->stok_tersedia < $kebutuhan) {
                            throw new RuntimeException("Stok bahan {$bahan->nama} tidak mencukupi untuk transaksi ini.");
                        }

                        $biayaSatuan = (float) $bahan->biaya_rata_rata;
                        $biaya = $kebutuhan * $biayaSatuan;
                        $stokSesudah = (float) $bahan->stok - $kebutuhan;
                        $bahan->update(['stok' => $stokSesudah]);
                        $bahan->catatPergerakan(
                            'pemakaian_resep',
                            -$kebutuhan,
                            $stokSesudah,
                            'pesanan',
                            $pesanan->id,
                            auth()->id(),
                            'Penjualan POS '.$kodePesanan,
                            $biaya
                        );
                    }

                    ItemPesanan::create([
                        'pesanan_id' => $pesanan->id,
                        'produk_id' => $produk->id,
                        'varian_id' => $varian?->id,
                        'nama_produk' => $produk->nama,
                        'nama_varian' => $data['nama_varian'],
                        'harga' => $data['harga'],
                        'jumlah' => $qty,
                        'subtotal' => $data['subtotal'],
                        'resep_id' => $hitunganResep['resep_id'],
                        'hpp_bahan' => round($hitunganResep['hpp_bahan'], 2),
                        'hpp_kemasan' => round($hitunganResep['hpp_kemasan'], 2),
                        'detail_mix' => $detailMix,
                    ]);

                    $stokSesudah = (int) $data['stok_sesudah'];
                    $produk->update(['stok' => $stokSesudah]);

                    RiwayatStok::create([
                        'produk_id' => $produk->id,
                        'pengguna_id' => auth()->id(),
                        'pesanan_id' => $pesanan->id,
                        'jenis' => 'keluar_pesanan',
                        'jumlah' => -$qty,
                        'stok_setelah' => $stokSesudah,
                        'catatan' => 'Penjualan kasir POS: '.$kodePesanan,
                    ]);
                }

                Pembayaran::create([
                    'pesanan_id' => $pesanan->id,
                    'gerbang' => 'kasir',
                    'referensi_gerbang' => 'POS-'.strtoupper(uniqid()),
                    'metode' => $metodeBayar,
                    'bukti_path' => $buktiPath,
                    'jumlah' => $total,
                    'status' => 'lunas',
                    'dibayar_pada' => now(),
                    'diverifikasi_oleh' => auth()->id(),
                    'diverifikasi_pada' => now(),
                    'catatan_verifikasi' => 'Diverifikasi langsung oleh kasir POS',
                    'data_mentah' => [
                        'uang_diterima' => $uangDiterima,
                        'kembalian' => $kembalian,
                        'kasir' => auth()->user()->nama,
                        'referensi_bayar' => $request->referensi_bayar,
                    ],
                ]);

                LogAktivitas::create([
                    'pengguna_id' => auth()->id(),
                    'aksi' => 'penjualan_langsung',
                    'tipe_objek' => 'pesanan',
                    'id_objek' => $pesanan->id,
                    'deskripsi' => 'Kasir '.auth()->user()->nama.' melayani penjualan langsung '.$kodePesanan.' total Rp '.number_format($total, 0, ',', '.'),
                    'ip_address' => $request->ip(),
                    'nilai_sesudah' => ['total' => $total, 'metode_bayar' => $metodeBayar],
                ]);
            });

            $transaksiSukses = true;
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        } finally {
            if (! $transaksiSukses && $buktiPath) {
                Storage::disk('public')->delete($buktiPath);
            }
        }

        $this->kapasitasMenu->sinkronkan();

        return redirect()->route('panel.staf.kasir.struk', $pesananId)
            ->with('sukses', 'Transaksi kasir berhasil disimpan!')
            ->with('kembalian', $kembalianAkhir);
    }

    public function struk($id)
    {
        $pesanan = Pesanan::with(['itemPesanan.produk', 'pembayaran', 'penangan'])->findOrFail($id);

        return view('panel.staf.kasir.struk', compact('pesanan'));
    }

    /**
     * @param  array<int, int>  $buahIds
     * @return array{ids: array<int, int>, detail: array<int, array{produk_id: int, nama: string, harga: int, resep_id: int, stok: int}>, harga: int, nama_varian: string, catatan: string}
     */
    private function susunPilihanMix(Produk $menuMix, array $buahIds): array
    {
        try {
            return $this->mixBuah->susun($menuMix, $buahIds);
        } catch (ValidationException $exception) {
            throw new RuntimeException(
                collect($exception->errors())->flatten()->first() ?? 'Pilihan mix tidak valid.'
            );
        }
    }
}
