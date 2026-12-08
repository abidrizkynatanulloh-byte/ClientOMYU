<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\RiwayatStok;
use App\Support\KapasitasMenu;
use App\Support\MixBuah;
use App\Support\ResepItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PelangganPesananController extends Controller
{
    public function __construct(
        private KapasitasMenu $kapasitasMenu,
        private MixBuah $mixBuah,
        private ResepItem $resepItem,
    ) {}

    private function pelangganAktif(): ?Pelanggan
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        return $pelanggan instanceof Pelanggan ? $pelanggan : null;
    }

    /**
     * Segarkan item keranjang dari data produk/varian/mix terbaru agar harga
     * dan ketersediaan yang ditampilkan tidak basi.
     *
     * @param  array<string, array<string, mixed>>  $keranjang
     * @return array<string, array<string, mixed>>
     */
    private function sinkronkanKeranjang(array $keranjang): array
    {
        if ($keranjang === []) {
            return [];
        }

        $produkIds = collect($keranjang)->pluck('produk_id')->filter()->unique()->values()->all();
        $produkList = Produk::with(['varian' => fn ($query) => $query->where('aktif', 1)->orderBy('id')])
            ->whereIn('id', $produkIds)
            ->get()
            ->keyBy('id');

        foreach ($keranjang as $kunci => $item) {
            /** @var Produk|null $produk */
            $produk = $produkList->get($item['produk_id'] ?? null);
            $item['tersedia'] = true;
            $item['masalah'] = null;
            $item['harga_berubah'] = false;

            if (! $produk || ! $produk->aktif) {
                $item['tersedia'] = false;
                $item['masalah'] = 'Menu ini sudah tidak tersedia.';
                $item['gambar_url'] = asset('images/logo_omyu.png');
                $keranjang[$kunci] = $item;

                continue;
            }

            $item['nama_produk'] = $produk->nama;
            $item['gambar_url'] = $produk->gambarUrl(200);

            $varian = null;
            $varianId = isset($item['varian_id']) && is_numeric($item['varian_id']) ? (int) $item['varian_id'] : null;

            if ($varianId) {
                $varian = $produk->varian->firstWhere('id', $varianId);
                if (! $varian) {
                    $item['tersedia'] = false;
                    $item['masalah'] = 'Varian menu ini sudah tidak tersedia.';
                }
            } else {
                $varian = $produk->varian->first();
            }

            $hargaLama = (int) ($item['harga'] ?? 0);
            $detailMix = is_array($item['detail_mix'] ?? null) ? $item['detail_mix'] : null;

            if ($produk->mix_dinamis && ($detailMix === null || $detailMix === [])) {
                // Draft menu mix dari "Pesan Langsung": belum ada buah yang dipilih.
                $item['varian_id'] = null;
                $item['nama_varian'] = 'Mix';
                $item['harga'] = (int) $produk->harga;
                $item['detail_mix'] = null;
                $item['perlu_mix'] = true;
                $item['tersedia'] = false;
                $item['masalah'] = 'Pilih 2–3 buah untuk menu mix.';
                $item['harga_berubah'] = false;
                $keranjang[$kunci] = $item;

                continue;
            }

            if ($detailMix !== [] && $detailMix !== null) {
                try {
                    $pilihanMix = $this->mixBuah->susun($produk, collect($detailMix)->pluck('produk_id')->all());
                    $item['detail_mix'] = $pilihanMix['detail'];
                    $item['nama_varian'] = $pilihanMix['nama_varian'];
                    $item['harga'] = (int) $pilihanMix['harga'];
                    $catatanLama = trim((string) ($item['catatan'] ?? ''));
                    $catatanMixBaru = $pilihanMix['catatan'];
                    if ($catatanLama !== '' && $catatanLama !== '-' && ! str_starts_with($catatanLama, 'Mix:')) {
                        $item['catatan'] = Str::limit($catatanMixBaru.' | '.$catatanLama, 150);
                    } elseif (! str_contains($catatanLama, ' | ')) {
                        $item['catatan'] = $catatanMixBaru;
                    } else {
                        $tambahan = trim((string) Str::after($catatanLama, ' | '));
                        $item['catatan'] = $tambahan !== ''
                            ? Str::limit($catatanMixBaru.' | '.$tambahan, 150)
                            : $catatanMixBaru;
                    }

                    foreach ($pilihanMix['detail'] as $buah) {
                        if ((int) $buah['stok'] < (int) ($item['qty'] ?? 1)) {
                            $item['tersedia'] = false;
                            $item['masalah'] = "Stok {$buah['nama']} untuk mix tidak mencukupi.";
                            break;
                        }
                    }
                } catch (ValidationException $exception) {
                    $item['tersedia'] = false;
                    $item['masalah'] = collect($exception->errors())->flatten()->first() ?? 'Pilihan mix tidak valid.';
                }
            } else {
                $hargaBaru = (int) ($varian && $varian->harga > 0 ? $varian->harga : $produk->harga);
                $item['harga'] = $hargaBaru;
                $item['nama_varian'] = $varian?->nama ?? ($item['nama_varian'] ?? 'Reguler');
                $item['varian_id'] = $varian?->id;

                if ((int) $produk->stok < (int) ($item['qty'] ?? 1)) {
                    $item['tersedia'] = false;
                    $item['masalah'] = "Stok {$produk->nama} tidak mencukupi (sisa {$produk->stok} cup).";
                }
            }

            $item['harga_berubah'] = $hargaLama !== 0 && $hargaLama !== (int) $item['harga'];
            $keranjang[$kunci] = $item;
        }

        return $keranjang;
    }

    private function lampirkanGambarProduk(array $keranjang): array
    {
        // sinkronkanKeranjang sudah mengisi gambar_url untuk setiap item, termasuk
        // menu yang sudah tidak tersedia. Di sini hanya disiapkan cadangan gambar.
        $keranjang = $this->sinkronkanKeranjang($keranjang);

        foreach ($keranjang as $kunci => $item) {
            if (empty($item['gambar_url'])) {
                $keranjang[$kunci]['gambar_url'] = asset('images/logo_omyu.png');
            }
        }

        return $keranjang;
    }

    /**
     * Saring item keranjang berdasarkan daftar kunci yang dipilih pelanggan.
     *
     * @param  array<string, array<string, mixed>>  $keranjang
     * @return array<string, array<string, mixed>>
     */
    private function saringKeranjangPilihan(array $keranjang, mixed $pilihan): array
    {
        if (! is_array($pilihan)) {
            return [];
        }

        $kunci = array_filter($pilihan, fn ($nilai): bool => is_string($nilai));

        return array_intersect_key($keranjang, array_flip($kunci));
    }

    private function deviceToken(Request $request): string
    {
        $token = (string) $request->cookie('omyu_device_token', '');
        if (! preg_match('/\A[a-f0-9]{40,80}\z/', $token)) {
            $token = hash('sha256', Str::random(64));
            Cookie::queue(Cookie::make(
                'omyu_device_token',
                $token,
                60 * 24 * 365,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'Lax'
            ));
        }

        return $token;
    }

    /**
     * Mengubah pilihan tanggal + rentang jam ("15.30-16.00 WIB") menjadi
     * pasangan waktu mulai/selesai untuk kolom jadwal_ambil_*.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function jadwalPengambilan(string $tanggal, string $jam): array
    {
        $hari = Carbon::parse($tanggal);

        if (preg_match('/(\d{1,2})[.:](\d{2})\s*[-\x{2013}]\s*(\d{1,2})[.:](\d{2})/u', $jam, $cocok)) {
            $mulai = $hari->copy()->setTime((int) $cocok[1], (int) $cocok[2]);
            $selesai = $hari->copy()->setTime((int) $cocok[3], (int) $cocok[4]);

            if ($selesai->lessThanOrEqualTo($mulai)) {
                $selesai = $mulai->copy()->addHour();
            }

            return [$mulai, $selesai];
        }

        if (preg_match('/(\d{1,2})[.:](\d{2})/', $jam, $cocok)) {
            $mulai = $hari->copy()->setTime((int) $cocok[1], (int) $cocok[2]);

            return [$mulai, $mulai->copy()->addHour()];
        }

        // Format jam tidak dikenali: anggap berlaku sepanjang hari pengambilan.
        return [$hari->copy()->startOfDay(), $hari->copy()->endOfDay()];
    }

    /**
     * P-02: Katalog Menu untuk Pembeli
     */
    public function katalog(Request $request)
    {
        $kategoriList = Kategori::where('aktif', 1)->get();
        $query = Produk::with(['kategori', 'varian'])
            ->withCount('ulasan')
            ->withAvg('ulasan', 'bintang')
            ->where('aktif', 1);

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('cari')) {
            $query->where('nama', 'like', '%'.$request->cari.'%');
        }

        $daftarProduk = $query->orderBy('nama', 'asc')->get();
        $daftarBuahMix = $this->mixBuah->daftarBuah();
        $biayaMix = MixBuah::BIAYA_TAMBAHAN;

        return view('pelanggan.katalog', compact(
            'daftarProduk',
            'kategoriList',
            'daftarBuahMix',
            'biayaMix'
        ));
    }

    /**
     * P-04: Tambah Menu ke Keranjang Belanja (Session)
     */
    public function tambahKeranjang(Request $request)
    {
        $request->validate([
            'produk_id' => 'required|exists:produk,id',
            'varian_id' => 'nullable|integer|exists:varian_produk,id',
            'qty' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:150',
            'mode_pesan' => 'nullable|string|in:reguler,mix',
            'buah_ids' => 'nullable|array',
            'buah_ids.*' => 'integer',
        ]);

        $produk = Produk::with('varian')->findOrFail($request->produk_id);

        if ($request->filled('varian_id')) {
            $varian = $produk->varian()->whereKey((int) $request->varian_id)->where('aktif', 1)->first();

            if (! $varian) {
                return back()->with('galat', 'Varian yang dipilih tidak tersedia untuk menu ini.');
            }
        } else {
            $varian = $produk->varian()->where('aktif', 1)->first();
        }

        if ($produk->stok < $request->qty) {
            return back()->with('galat', "Stok {$produk->nama} tidak mencukupi (sisa {$produk->stok} cup).");
        }

        $modePesan = $request->input('mode_pesan');
        $modePesan = in_array($modePesan, ['reguler', 'mix'], true)
            ? $modePesan
            : ($request->filled('buah_ids') ? 'mix' : 'reguler');

        $menuMix = (bool) $produk->mix_dinamis;

        if (! $menuMix && ($modePesan === 'mix' || $request->filled('buah_ids'))) {
            return back()->with('galat', 'Menu ini tidak bisa dipesan versi mix. Pilih menu Mix Buah untuk campuran buah.');
        }

        $detailMix = null;
        $perluMix = false;
        $namaVarian = $varian?->nama ?? 'Reguler';
        $catatan = trim((string) $request->input('catatan', '')) ?: '-';
        $cartKey = $produk->id.'_'.($varian?->id ?? '0');

        if ($menuMix) {
            $buahIds = $request->input('buah_ids');

            if ($request->boolean('langsung') && empty($buahIds)) {
                // Pesan langsung dari beranda: simpan dulu sebagai draft, pelanggan
                // memilih buah di halaman checkout.
                $perluMix = true;
                $harga = (int) $produk->harga;
                $namaVarian = 'Mix';
                $catatan = 'Mix: belum dipilih';
                $cartKey .= '_mixdraft';
            } else {
                $pilihanMix = $this->mixBuah->susun($produk, $buahIds);

                foreach ($pilihanMix['detail'] as $buah) {
                    if ($buah['stok'] < $request->qty) {
                        throw ValidationException::withMessages([
                            'buah_ids' => "Stok {$buah['nama']} tidak mencukupi untuk mix.",
                        ]);
                    }
                }

                $detailMix = $pilihanMix['detail'];
                $harga = $pilihanMix['harga'];
                $namaVarian = $pilihanMix['nama_varian'];
                $catatan = $pilihanMix['catatan'];

                if (trim((string) $request->input('catatan', '')) !== '') {
                    $catatan .= ' | '.$request->catatan;
                }

                $catatan = Str::limit($catatan, 150);
                $cartKey .= '_mix'.implode('-', $pilihanMix['ids']);
            }
        } else {
            $harga = $varian && $varian->harga > 0 ? $varian->harga : $produk->harga;
        }

        $keranjang = session()->get('keranjang', []);
        $itemBaru = [
            'produk_id' => $produk->id,
            'varian_id' => $varian?->id,
            'nama_produk' => $produk->nama,
            'nama_varian' => $namaVarian,
            'harga' => (int) $harga,
            'qty' => (int) $request->qty,
            'catatan' => $catatan,
            'detail_mix' => $detailMix,
            'perlu_mix' => $perluMix,
        ];

        if ($request->boolean('langsung')) {
            // "Pesan Langsung" hanya checkout item ini, tanpa menggabungkan keranjang lama.
            session()->put('checkout_langsung', [$cartKey => $itemBaru]);

            return redirect()->route('pelanggan.checkout', ['mode' => 'langsung'])
                ->with('sukses', "{$produk->nama} siap dipesan langsung!");
        }

        if (isset($keranjang[$cartKey])) {
            $keranjang[$cartKey]['qty'] += $request->qty;
            if ($catatan !== '-') {
                $keranjang[$cartKey]['catatan'] = $catatan;
            }
        } else {
            $keranjang[$cartKey] = $itemBaru;
        }

        session()->put('keranjang', $keranjang);

        return back()->with('sukses', "{$produk->nama} berhasil ditambahkan ke keranjang!");
    }

    /**
     * Ubah varian, pilihan buah mix, atau jumlah item langsung dari halaman checkout.
     */
    public function perbaruiItemCheckout(Request $request)
    {
        $request->validate([
            'key' => 'required|string',
            'mode' => 'nullable|in:keranjang,langsung',
            'varian_id' => 'nullable|integer|exists:varian_produk,id',
            'qty' => 'required|integer|min:1',
            'buah_ids' => 'nullable|array',
            'buah_ids.*' => 'integer',
            'catatan' => 'nullable|string|max:150',
        ]);

        $mode = $request->input('mode') === 'langsung' ? 'langsung' : 'keranjang';
        $sessionKey = $mode === 'langsung' ? 'checkout_langsung' : 'keranjang';
        $daftar = session()->get($sessionKey, []);
        $kunci = (string) $request->input('key');

        $tujuanCheckout = $mode === 'langsung'
            ? redirect()->route('pelanggan.checkout', ['mode' => 'langsung'])
            : redirect()->route('pelanggan.checkout');

        if (! isset($daftar[$kunci])) {
            return $tujuanCheckout->with('galat', 'Item tidak ditemukan. Silakan ulangi dari menu.');
        }

        $item = $daftar[$kunci];
        $produk = Produk::with(['varian' => fn ($query) => $query->where('aktif', 1)->orderBy('id')])
            ->find($item['produk_id'] ?? null);

        if (! $produk || ! $produk->aktif) {
            return $tujuanCheckout->with('galat', 'Menu ini sudah tidak tersedia.');
        }

        $qty = (int) $request->input('qty');

        if ($qty > (int) $produk->stok) {
            return $tujuanCheckout->with('galat', "Stok {$produk->nama} tidak mencukupi (sisa {$produk->stok} cup).");
        }

        $catatanLama = trim((string) ($item['catatan'] ?? ''));
        $catatanUserLama = '';

        if (str_starts_with($catatanLama, 'Mix:')) {
            $catatanUserLama = str_contains($catatanLama, ' | ') ? trim(Str::after($catatanLama, ' | ')) : '';
        } elseif ($catatanLama !== '-' && $catatanLama !== 'Mix: belum dipilih') {
            $catatanUserLama = $catatanLama;
        }

        $catatanTambahan = trim((string) $request->input('catatan', $catatanUserLama));

        if ($produk->mix_dinamis) {
            try {
                $pilihanMix = $this->mixBuah->susun($produk, $request->input('buah_ids'));
            } catch (ValidationException $exception) {
                return $tujuanCheckout->with('galat',
                    collect($exception->errors())->flatten()->first() ?? 'Pilihan buah mix tidak valid.');
            }

            foreach ($pilihanMix['detail'] as $buah) {
                if ($buah['stok'] < $qty) {
                    return $tujuanCheckout->with('galat', "Stok {$buah['nama']} tidak mencukupi untuk mix.");
                }
            }

            $item['varian_id'] = null;
            $item['nama_varian'] = $pilihanMix['nama_varian'];
            $item['harga'] = (int) $pilihanMix['harga'];
            $item['detail_mix'] = $pilihanMix['detail'];
            $item['perlu_mix'] = false;
            $item['catatan'] = $catatanTambahan !== ''
                ? Str::limit($pilihanMix['catatan'].' | '.$catatanTambahan, 150)
                : $pilihanMix['catatan'];
        } else {
            $varian = $request->filled('varian_id')
                ? $produk->varian->firstWhere('id', (int) $request->input('varian_id'))
                : $produk->varian->first();

            if ($request->filled('varian_id') && ! $varian) {
                return $tujuanCheckout->with('galat', 'Varian yang dipilih tidak tersedia untuk menu ini.');
            }

            $item['varian_id'] = $varian?->id;
            $item['nama_varian'] = $varian?->nama ?? 'Reguler';
            $item['harga'] = (int) ($varian && $varian->harga > 0 ? $varian->harga : $produk->harga);
            $item['detail_mix'] = null;
            $item['perlu_mix'] = false;
            $item['catatan'] = $catatanTambahan !== '' ? $catatanTambahan : '-';
        }

        $item['qty'] = $qty;
        $daftar[$kunci] = $item;
        session()->put($sessionKey, $daftar);

        return $tujuanCheckout->with('sukses', 'Pesanan berhasil diperbarui.');
    }

    /**
     * P-04: Halaman Keranjang Belanja
     */
    public function lihatKeranjang()
    {
        $keranjang = $this->lampirkanGambarProduk(session()->get('keranjang', []));
        $totalHarga = 0;

        foreach ($keranjang as $item) {
            $totalHarga += ($item['harga'] * $item['qty']);
        }

        return view('pelanggan.keranjang', compact('keranjang', 'totalHarga'));
    }

    /**
     * P-04: Update Qty Keranjang Belanja (+ / -)
     */
    public function updateKeranjang(Request $request)
    {
        $request->validate([
            'key' => 'required',
            'aksi' => 'required|in:tambah,kurang',
        ]);

        $keranjang = session()->get('keranjang', []);
        $key = $request->key;

        if (isset($keranjang[$key])) {
            if ($request->aksi === 'tambah') {
                $keranjang[$key]['qty'] += 1;
            } elseif ($request->aksi === 'kurang') {
                $keranjang[$key]['qty'] -= 1;
                if ($keranjang[$key]['qty'] <= 0) {
                    unset($keranjang[$key]);
                }
            }
            session()->put('keranjang', $keranjang);
        }

        return back();
    }

    /**
     * Hapus Item dari Keranjang Belanja
     */
    public function hapusKeranjang($key)
    {
        $keranjang = session()->get('keranjang', []);

        if (isset($keranjang[$key])) {
            unset($keranjang[$key]);
            session()->put('keranjang', $keranjang);
        }

        return back()->with('sukses', 'Item berhasil dihapus dari keranjang.');
    }

    /**
     * P-05: Halaman Checkout & Jadwal Pengambilan
     */
    public function checkout(Request $request)
    {
        $modeLangsung = $request->query('mode') === 'langsung';
        $semuaItem = $this->lampirkanGambarProduk($modeLangsung
            ? session()->get('checkout_langsung', [])
            : session()->get('keranjang', []));

        if (empty($semuaItem)) {
            if ($modeLangsung) {
                return redirect()->route('pelanggan.katalog')
                    ->with('galat', 'Item pesan langsung tidak ditemukan. Silakan pilih menu lagi.');
            }

            return redirect()->route('pelanggan.katalog')
                ->with('galat', 'Keranjang Anda masih kosong. Silakan pilih menu jus terlebih dahulu.');
        }

        if ($modeLangsung) {
            $keranjang = $semuaItem;
        } else {
            $keranjang = $this->saringKeranjangPilihan($semuaItem, $request->query('pilih'));

            if ($keranjang === [] && $request->boolean('dari_keranjang')) {
                return redirect()->route('pelanggan.keranjang')
                    ->with('galat', 'Pilih minimal satu menu yang ingin di-checkout.');
            }

            // Akses langsung tanpa parameter pilihan tetap memakai seluruh isi keranjang.
            if ($keranjang === []) {
                $keranjang = $semuaItem;
            }
        }

        $totalHarga = 0;
        foreach ($keranjang as $item) {
            $totalHarga += ($item['harga'] * $item['qty']);
        }

        $pelanggan = $this->pelangganAktif();

        $produkCheckout = Produk::with(['varian' => fn ($query) => $query->where('aktif', 1)->orderBy('id')])
            ->whereIn('id', collect($keranjang)->pluck('produk_id')->filter()->unique()->values()->all())
            ->get()
            ->keyBy('id');

        return view('pelanggan.checkout', [
            'keranjang' => $keranjang,
            'totalHarga' => $totalHarga,
            'modeCheckout' => $modeLangsung ? 'langsung' : 'keranjang',
            'pelanggan' => $pelanggan,
            'produkCheckout' => $produkCheckout,
            'daftarBuahMix' => $this->mixBuah->daftarBuah(),
            'biayaMix' => MixBuah::BIAYA_TAMBAHAN,
        ]);
    }

    /**
     * P-05: Proses Simpan Pesanan Online & Cadangkan Bahan Baku (Bab 2.9)
     */
    public function prosesCheckout(Request $request)
    {
        $request->validate([
            'nama_pembeli' => 'nullable|string|max:100',
            'telepon_pembeli' => 'nullable|string|max:20',
            'tanggal_ambil' => 'required|date|after_or_equal:today',
            'jam_ambil' => 'required|string|max:30',
            'metode_bayar' => 'required|in:qris,transfer,bayar_ditempat',
            'catatan' => 'nullable|string|max:255',
            'mode_checkout' => 'nullable|in:keranjang,langsung',
            'pilih' => 'nullable|array',
            'pilih.*' => 'string',
            'dari_keranjang' => 'nullable|boolean',
        ]);

        $modeCheckout = $request->input('mode_checkout', 'keranjang');
        $semuaItem = $this->sinkronkanKeranjang($modeCheckout === 'langsung'
            ? session()->get('checkout_langsung', [])
            : session()->get('keranjang', []));

        if ($modeCheckout === 'langsung') {
            $keranjang = $semuaItem;
        } else {
            $keranjang = $this->saringKeranjangPilihan($semuaItem, $request->input('pilih'));

            // Permintaan lama tanpa parameter pilihan tetap memproses seluruh keranjang.
            if ($keranjang === [] && ! $request->has('pilih') && ! $request->boolean('dari_keranjang')) {
                $keranjang = $semuaItem;
            }
        }

        if (empty($keranjang)) {
            if ($modeCheckout !== 'langsung' && ! empty($semuaItem)) {
                return redirect()->route('pelanggan.keranjang')
                    ->with('galat', 'Pilih minimal satu menu yang ingin di-checkout.');
            }

            return redirect()->route('pelanggan.katalog')->with('galat',
                $modeCheckout === 'langsung'
                    ? 'Item pesan langsung tidak ditemukan. Silakan pilih menu lagi.'
                    : 'Keranjang belanja kosong.'
            );
        }

        $itemPerluMix = collect($keranjang)->first(fn (array $item): bool => ! empty($item['perlu_mix']));
        if (is_array($itemPerluMix)) {
            return back()->with('galat', 'Lengkapi pilihan 2–3 buah untuk menu mix terlebih dahulu.');
        }

        $itemTidakTersedia = collect($keranjang)->first(fn (array $item): bool => ! ($item['tersedia'] ?? true));
        if (is_array($itemTidakTersedia)) {
            $pesan = $itemTidakTersedia['masalah'] ?? 'Ada menu yang sudah tidak tersedia.';

            if ($modeCheckout === 'langsung') {
                session()->forget('checkout_langsung');

                return redirect()->route('pelanggan.katalog')->with('galat', $pesan);
            }

            return redirect()->route('pelanggan.keranjang')->with('galat', $pesan);
        }

        $subtotal = 0;
        foreach ($keranjang as $item) {
            $subtotal += ($item['harga'] * $item['qty']);
        }

        $pesananBaru = null;

        $pelanggan = $this->pelangganAktif();
        $deviceToken = $this->deviceToken($request);

        $namaPembeli = $pelanggan?->nama ?? trim((string) $request->input('nama_pembeli', ''));
        $teleponPembeli = preg_replace('/\D+/', '', (string) ($pelanggan?->telepon ?? $request->input('telepon_pembeli', '')));

        if ($namaPembeli === '' || $teleponPembeli === '') {
            return back()->withErrors(['nama_pembeli' => 'Nama dan nomor WhatsApp wajib diisi.'])->withInput();
        }

        try {
            DB::transaction(function () use ($request, $keranjang, &$subtotal, &$pesananBaru, $pelanggan, $deviceToken, $namaPembeli, $teleponPembeli) {
                $kodePesanan = 'OMYU-ORD-'.date('Ymd').'-'.strtoupper(Str::random(4));
                $tokenAkses = hash('sha256', Str::random(40).uniqid());
                $subtotal = 0;

                $catatanJadwal = "Jadwal Ambil: {$request->tanggal_ambil} pukul {$request->jam_ambil}";
                if ($request->filled('catatan')) {
                    $catatanJadwal .= ' | Catatan: '.$request->catatan;
                }

                [$jadwalMulai, $jadwalSelesai] = $this->jadwalPengambilan(
                    (string) $request->tanggal_ambil,
                    (string) $request->jam_ambil,
                );

                $catatanItem = collect($keranjang)
                    ->pluck('catatan')
                    ->filter(fn ($catatan): bool => is_string($catatan) && trim($catatan) !== '' && trim($catatan) !== '-')
                    ->unique()
                    ->implode('; ');

                if ($catatanItem !== '') {
                    $catatanJadwal .= ' | Detail menu: '.$catatanItem;
                }

                // 1. Simpan Pesanan
                $pesananBaru = Pesanan::create([
                    'kode_pesanan' => $kodePesanan,
                    'token_akses' => $tokenAkses,
                    'device_token' => $pelanggan ? null : $deviceToken,
                    'pelanggan_id' => $pelanggan?->id,
                    'jenis' => 'online',
                    'nama_pembeli' => $namaPembeli,
                    'telepon_pembeli' => $teleponPembeli,
                    'email_pembeli' => null,
                    'alamat_pengiriman' => 'Ambil Sendiri di Outlet (Self Pickup)',
                    'catatan' => $catatanJadwal,
                    'subtotal' => 0,
                    'ongkir' => 0,
                    'total' => 0,
                    'metode_bayar' => $request->metode_bayar,
                    'status_pembayaran' => 'menunggu',
                    'status_pesanan' => 'menunggu_pembayaran',
                    'kedaluwarsa_pada' => now()->addMinutes(2), // batas bayar 2 menit
                    'jadwal_ambil_mulai' => $jadwalMulai,
                    'jadwal_ambil_selesai' => $jadwalSelesai,
                ]);

                // 2. Simpan Item Pesanan, Hitung HPP & Cadangkan Bahan Baku (Bab 2.9)
                foreach ($keranjang as $item) {
                    $produk = Produk::whereKey($item['produk_id'])->lockForUpdate()->first();
                    $qty = (int) $item['qty'];
                    $varianId = ! empty($item['varian_id']) ? (int) $item['varian_id'] : null;
                    $detailMix = is_array($item['detail_mix'] ?? null) ? $item['detail_mix'] : null;

                    if (! $produk || ! $produk->aktif) {
                        throw new \RuntimeException('Menu yang dipilih sudah tidak tersedia.');
                    }

                    $varian = $varianId
                        ? $produk->varian()->whereKey($varianId)->where('aktif', 1)->first()
                        : $produk->varian()->where('aktif', 1)->first();

                    if ($varianId && ! $varian) {
                        throw new \RuntimeException('Varian menu yang dipilih sudah tidak tersedia.');
                    }

                    if ($detailMix !== null) {
                        $pilihanMix = $this->mixBuah->susun($produk, collect($detailMix)->pluck('produk_id')->all());
                        $detailMix = $pilihanMix['detail'];
                        $namaVarian = $pilihanMix['nama_varian'];
                        $harga = (int) $pilihanMix['harga'];
                    } else {
                        $namaVarian = $item['nama_varian'] ?? ($varian?->nama ?? 'Reguler');
                        $harga = (int) ($varian && $varian->harga > 0 ? $varian->harga : $produk->harga);
                    }

                    $hitunganResep = $this->resepItem->hitung(null, $varian?->id, $detailMix);
                    $kebutuhanBahan = [];

                    foreach ($hitunganResep['kebutuhan'] as $bahanId => $takaran) {
                        $kebutuhanBahan[(int) $bahanId] = ($kebutuhanBahan[(int) $bahanId] ?? 0) + $takaran * $qty;
                    }

                    // Kunci bahan sebelum cek agar checkout bersamaan tidak oversell.
                    $bahanIds = array_keys($kebutuhanBahan);
                    sort($bahanIds);

                    $bahanTerkunci = [];
                    foreach ($bahanIds as $bahanId) {
                        $bahanTerkunci[$bahanId] = Bahan::whereKey($bahanId)->lockForUpdate()->first();
                    }

                    if ((int) $produk->stok < $qty) {
                        throw new \RuntimeException("Stok {$produk->nama} tidak mencukupi (sisa {$produk->stok} cup).");
                    }

                    foreach ($kebutuhanBahan as $bahanId => $kebutuhan) {
                        $bahan = $bahanTerkunci[$bahanId] ?? null;
                        if (! $bahan) {
                            throw new \RuntimeException('Bahan untuk pesanan tidak ditemukan.');
                        }
                        if ((float) $bahan->stok < $kebutuhan) {
                            throw new \RuntimeException("Stok bahan {$bahan->nama} tidak mencukupi untuk pesanan ini.");
                        }
                    }

                    $subtotal += $harga * $qty;

                    ItemPesanan::create([
                        'pesanan_id' => $pesananBaru->id,
                        'produk_id' => $produk->id,
                        'varian_id' => $varian?->id,
                        'nama_produk' => $produk->nama,
                        'nama_varian' => $namaVarian,
                        'harga' => $harga,
                        'jumlah' => $qty,
                        'subtotal' => $harga * $qty,
                        'resep_id' => $hitunganResep['resep_id'],
                        'hpp_bahan' => round($hitunganResep['hpp_bahan'], 2),
                        'hpp_kemasan' => round($hitunganResep['hpp_kemasan'], 2),
                        'detail_mix' => $detailMix,
                    ]);

                    // Kurangi stok display produk dan catat agar tidak dipotong dua kali saat produksi
                    $stokSesudah = max(0, (int) $produk->stok - $qty);
                    $produk->update(['stok' => $stokSesudah]);
                    RiwayatStok::create([
                        'produk_id' => $produk->id,
                        'pesanan_id' => $pesananBaru->id,
                        'jenis' => 'keluar_pesanan',
                        'jumlah' => -$qty,
                        'stok_setelah' => $stokSesudah,
                        'catatan' => 'Pesanan online '.$kodePesanan,
                    ]);

                    // Kurangi stok bahan langsung saat pesanan masuk (tanpa cadangan).
                    foreach ($kebutuhanBahan as $bahanId => $kebutuhan) {
                        $bahan = Bahan::whereKey($bahanId)->lockForUpdate()->firstOrFail();
                        $biayaSatuan = (float) $bahan->biaya_rata_rata;
                        $biaya = $kebutuhan * $biayaSatuan;
                        $stokBahanSesudah = (float) $bahan->stok - $kebutuhan;
                        $bahan->update(['stok' => $stokBahanSesudah]);

                        DB::table('pergerakan_stok')->insert([
                            'bahan_id' => $bahan->id,
                            'jenis' => 'pemakaian_resep',
                            'jumlah' => -$kebutuhan,
                            'nilai' => $biaya,
                            'stok_setelah' => $stokBahanSesudah,
                            'biaya_rata_rata_setelah' => $biayaSatuan,
                            'rujukan_tipe' => 'pesanan',
                            'rujukan_id' => $pesananBaru->id,
                            'pengguna_id' => null,
                            'alasan' => 'Pesanan online '.$kodePesanan,
                            'created_at' => now(),
                        ]);
                    }
                }

                $pesananBaru->update([
                    'subtotal' => $subtotal,
                    'total' => $subtotal,
                ]);

                // 3. Buat Catatan Pembayaran Menunggu
                Pembayaran::create([
                    'pesanan_id' => $pesananBaru->id,
                    'gerbang' => 'manual',
                    'metode' => $request->metode_bayar,
                    'jumlah' => $subtotal,
                    'status' => 'menunggu',
                ]);

                // 4. Catat Log Aktivitas Sistem (K-14)
                LogAktivitas::create([
                    'pengguna_id' => null,
                    'aksi' => 'pesanan_online_baru',
                    'tipe_objek' => 'pesanan',
                    'id_objek' => $pesananBaru->id,
                    'deskripsi' => "Pesanan online baru dibuat: {$kodePesanan} oleh {$namaPembeli} total Rp ".number_format($subtotal, 0, ',', '.'),
                ]);
            });
        } catch (\RuntimeException $exception) {
            return back()
                ->with('galat', $exception->getMessage())
                ->withInput();
        }

        $this->kapasitasMenu->sinkronkan();

        // Bersihkan session sesuai mode checkout; item yang tidak dipilih tetap di keranjang.
        if ($modeCheckout === 'langsung') {
            session()->forget('checkout_langsung');
        } else {
            $sisaKeranjang = array_diff_key($semuaItem, $keranjang);

            if ($sisaKeranjang === []) {
                session()->forget('keranjang');
            } else {
                session()->put('keranjang', $sisaKeranjang);
            }
        }

        session()->put('kode_pesanan_terakhir', $pesananBaru->kode_pesanan);

        return redirect()->route('pelanggan.pembayaran', $pesananBaru->kode_pesanan)
            ->with('sukses', 'Pesanan Anda berhasil dibuat! Silakan lakukan pembayaran.');
    }

    /**
     * P-06 & P-07: Halaman Instruksi Pembayaran & Konfirmasi
     */
    private function temukanPesananUntukAkses(Request $request, string $kode): Pesanan
    {
        $query = Pesanan::where('kode_pesanan', $kode);
        $pelanggan = $this->pelangganAktif();
        $deviceToken = $this->deviceToken($request);

        $query->where(function ($q) use ($pelanggan, $deviceToken) {
            if ($pelanggan) {
                $q->where('pelanggan_id', $pelanggan->id)
                    ->orWhere(function ($dq) use ($deviceToken) {
                        $dq->whereNull('pelanggan_id')->where('device_token', $deviceToken);
                    });
            } else {
                $q->whereNull('pelanggan_id')->where('device_token', $deviceToken);
            }
        });

        return $query->firstOrFail();
    }

    public function halamanPembayaran(Request $request, $kode)
    {
        $pesanan = $this->temukanPesananUntukAkses($request, $kode);
        $pesanan->load(['itemPesanan', 'pembayaran']);

        return view('pelanggan.pembayaran', compact('pesanan'));
    }

    /**
     * P-06: Pembeli Menekan Tombol "Saya Sudah Bayar" / Upload Bukti
     */
    public function konfirmasiBayar(Request $request, $kode)
    {
        $pesanan = $this->temukanPesananUntukAkses($request, $kode);

        $request->validate([
            'bukti_transfer' => 'required|image|max:3072', // wajib upload bukti pembayaran
        ], [
            'bukti_transfer.required' => 'Bukti pembayaran wajib diupload.',
            'bukti_transfer.image' => 'Bukti pembayaran harus berupa gambar.',
            'bukti_transfer.max' => 'Ukuran bukti pembayaran maksimal 3MB.',
        ]);

        $buktiPath = null;

        try {
            $hasil = DB::transaction(function () use ($request, $pesanan, &$buktiPath): array {
                $pesananTerkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

                if ($pesananTerkunci->status_pembayaran === 'lunas') {
                    return ['tipe' => 'info', 'pesan' => 'Pembayaran pesanan ini sudah dikonfirmasi.'];
                }

                if (in_array($pesananTerkunci->status_pesanan, ['dibatalkan', 'kedaluwarsa', 'selesai'], true)) {
                    return ['tipe' => 'galat', 'pesan' => 'Pesanan ini sudah tidak bisa dikonfirmasi pembayarannya.'];
                }

                if (! in_array($pesananTerkunci->status_pesanan, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                    return ['tipe' => 'galat', 'pesan' => 'Status pesanan ini tidak bisa diubah dari halaman konfirmasi pembayaran.'];
                }

                if ($request->hasFile('bukti_transfer')) {
                    $buktiPath = $request->file('bukti_transfer')->store('bukti_bayar', 'public');
                }

                if ($pesananTerkunci->status_pesanan === 'menunggu_verifikasi') {
                    $updatePembayaran = [];
                    if ($buktiPath) {
                        $updatePembayaran['bukti_path'] = $buktiPath;
                    }

                    if ($updatePembayaran !== []) {
                        Pembayaran::where('pesanan_id', $pesananTerkunci->id)->update($updatePembayaran);
                    }

                    return ['tipe' => 'info', 'pesan' => 'Bukti pembayaran sudah diterima. Pesanan sedang menunggu verifikasi staf.'];
                }

                // Ubah status agar muncul di menu Verifikasi Pembayaran staf (K-05)
                $pesananTerkunci->update([
                    'status_pesanan' => 'menunggu_verifikasi',
                ]);

                $updatePembayaran = ['status' => 'menunggu_verifikasi'];
                if ($buktiPath) {
                    $updatePembayaran['bukti_path'] = $buktiPath;
                }

                Pembayaran::where('pesanan_id', $pesananTerkunci->id)->update($updatePembayaran);

                LogAktivitas::create([
                    'pengguna_id' => null,
                    'aksi' => 'konfirmasi_pembayaran_pembeli',
                    'tipe_objek' => 'pesanan',
                    'id_objek' => $pesananTerkunci->id,
                    'deskripsi' => "Pembeli {$pesananTerkunci->nama_pembeli} mengonfirmasi pembayaran untuk {$pesananTerkunci->kode_pesanan}.",
                ]);

                return ['tipe' => 'sukses', 'pesan' => 'Pembayaran berhasil dikonfirmasi! Pesanan Anda sedang diverifikasi oleh staf kami.'];
            });
        } catch (\Throwable $exception) {
            if ($buktiPath) {
                Storage::disk('public')->delete($buktiPath);
            }

            throw $exception;
        }

        return redirect()->route('pelanggan.lacak', ['kode' => $pesanan->kode_pesanan])
            ->with($hasil['tipe'], $hasil['pesan']);
    }

    /**
     * P-08: Lacak Status Pesanan Real-time
     */
    public function lacakStatus(Request $request)
    {
        $kode = trim((string) $request->query('kode', ''));
        $pelanggan = $this->pelangganAktif();
        $deviceToken = $this->deviceToken($request);
        $daftarPesanan = collect();

        $query = Pesanan::with(['itemPesanan.produk', 'pembayaran', 'ulasan']);

        if ($pelanggan) {
            $query->where(function ($q) use ($pelanggan, $deviceToken) {
                $q->where('pelanggan_id', $pelanggan->id)
                    ->orWhere(function ($dq) use ($deviceToken) {
                        $dq->whereNull('pelanggan_id')->where('device_token', $deviceToken);
                    });
            });
        } else {
            $query->whereNull('pelanggan_id')->where('device_token', $deviceToken);
        }

        if ($kode !== '') {
            $query->where(function ($q) use ($kode) {
                $q->where('kode_pesanan', 'like', "%{$kode}%")
                    ->orWhere('nama_pembeli', 'like', "%{$kode}%")
                    ->orWhere('telepon_pembeli', 'like', "%{$kode}%");
            });
        }

        $daftarPesanan = $query->latest()->limit(20)->get();

        if ($request->boolean('partial')) {
            return view('pelanggan._lacak-list', compact('daftarPesanan', 'kode'));
        }

        return view('pelanggan.lacak', compact('daftarPesanan', 'kode'));
    }
}
