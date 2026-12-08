<?php

namespace App\Models;

use App\Support\ResepItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class Pesanan extends Model
{
    use SoftDeletes;

    protected $table = 'pesanan';

    protected $fillable = [
        'kode_pesanan', 'token_akses', 'device_token', 'pelanggan_id', 'jenis', 'nama_pembeli', 'telepon_pembeli',
        'email_pembeli', 'alamat_pengiriman', 'catatan', 'subtotal', 'ongkir',
        'total', 'metode_bayar', 'kode_unik', 'status_pembayaran', 'status_pesanan',
        'kedaluwarsa_pada', 'dibayar_pada', 'ditangani_oleh', 'nomor_resi',
        'uang_diterima', 'kembalian', 'jadwal_ambil_mulai', 'jadwal_ambil_selesai',
        'alasan_batal', 'diselesaikan_pada', 'shift_id',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'ongkir' => 'integer',
        'total' => 'integer',
        'kode_unik' => 'integer',
        'uang_diterima' => 'decimal:2',
        'kembalian' => 'decimal:2',
        'kedaluwarsa_pada' => 'datetime',
        'dibayar_pada' => 'datetime',
        'jadwal_ambil_mulai' => 'datetime',
        'jadwal_ambil_selesai' => 'datetime',
        'diselesaikan_pada' => 'datetime',
        'shift_id' => 'integer',
    ];

    public function itemPesanan()
    {
        return $this->hasMany(ItemPesanan::class, 'pesanan_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'pesanan_id');
    }

    public function pembayaranUntukDitampilkan(): ?Pembayaran
    {
        $daftar = $this->relationLoaded('pembayaran')
            ? $this->pembayaran
            : $this->pembayaran()->get();

        $prioritas = [
            'menunggu_verifikasi' => 4,
            'menunggu' => 3,
            'lunas' => 2,
            'ditolak' => 0,
        ];

        return $daftar
            ->reject(fn (Pembayaran $pembayaran): bool => $pembayaran->status === 'ditolak')
            ->sortByDesc(fn (Pembayaran $pembayaran): string => sprintf(
                '%d-%020d',
                $prioritas[$pembayaran->status] ?? 1,
                $pembayaran->created_at?->getTimestamp() ?? 0
            ))
            ->first();
    }

    public function ulasan()
    {
        return $this->hasMany(Ulasan::class, 'pesanan_id');
    }

    public function penangan()
    {
        return $this->belongsTo(Pengguna::class, 'ditangani_oleh');
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function riwayatStok()
    {
        return $this->hasMany(RiwayatStok::class, 'pesanan_id');
    }

    public function scopeLunas($query)
    {
        return $query->where('status_pembayaran', 'lunas');
    }

    public static function kedaluwarsakanYangLewat(): int
    {
        $jumlah = 0;

        static::query()
            ->where('status_pesanan', 'menunggu_pembayaran')
            ->whereNotNull('kedaluwarsa_pada')
            ->where('kedaluwarsa_pada', '<=', now())
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int $id) use (&$jumlah): void {
                $diproses = DB::transaction(function () use ($id): bool {
                    $pesanan = static::whereKey($id)->lockForUpdate()->first();

                    if (! $pesanan) {
                        return false;
                    }

                    if (
                        $pesanan->status_pesanan !== 'menunggu_pembayaran'
                        || $pesanan->status_pembayaran === 'lunas'
                        || ! $pesanan->kedaluwarsa_pada
                        || $pesanan->kedaluwarsa_pada->isFuture()
                    ) {
                        return false;
                    }

                    $pesanan->kembalikanStokPesanan(0, 'pesanan_kedaluwarsa');

                    $pesanan->update([
                        'status_pesanan' => 'kedaluwarsa',
                    ]);

                    LogAktivitas::create([
                        'pengguna_id' => null,
                        'aksi' => 'pesanan_kedaluwarsa',
                        'tipe_objek' => 'pesanan',
                        'id_objek' => $pesanan->id,
                        'deskripsi' => "Pesanan {$pesanan->kode_pesanan} kedaluwarsa karena melewati batas pembayaran.",
                    ]);

                    return true;
                });

                if ($diproses) {
                    $jumlah++;
                }
            });

        return $jumlah;
    }

    /**
     * Menyelesaikan pesanan "siap_diambil" yang jadwal pengambilannya sudah lewat
     * tetapi staf lupa menekan tombol "Serahkan".
     *
     * Pesanan tanpa jadwal (data lama) memakai umur pesanan sebagai cadangan.
     */
    public static function selesaikanYangLewatJadwal(?int $tenggangMenit = null): int
    {
        $tenggangMenit ??= max(0, (int) config('pesanan.auto_selesai_menit', 120));
        $batasTanpaJadwal = now()->subHours(max(1, (int) config('pesanan.auto_selesai_tanpa_jadwal_jam', 24)));

        $jumlah = 0;

        static::query()
            ->where('status_pesanan', 'siap_diambil')
            ->where(function ($query) use ($tenggangMenit, $batasTanpaJadwal): void {
                $query->where(function ($jadwal) use ($tenggangMenit): void {
                    $jadwal->whereNotNull('jadwal_ambil_selesai')
                        ->where('jadwal_ambil_selesai', '<=', now()->subMinutes($tenggangMenit));
                })->orWhere(function ($tanpaJadwal) use ($batasTanpaJadwal): void {
                    $tanpaJadwal->whereNull('jadwal_ambil_selesai')
                        ->where('created_at', '<=', $batasTanpaJadwal);
                });
            })
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int $id) use (&$jumlah): void {
                $diproses = DB::transaction(function () use ($id): bool {
                    $pesanan = static::whereKey($id)->lockForUpdate()->first();

                    if (
                        ! $pesanan
                        || $pesanan->status_pesanan !== 'siap_diambil'
                        || filled($pesanan->diselesaikan_pada)
                    ) {
                        return false;
                    }

                    $pesanan->status_pesanan = 'selesai';
                    $pesanan->diselesaikan_pada = now();
                    $pesanan->terbitkanTokenAkses();
                    $pesanan->save();

                    LogAktivitas::create([
                        'pengguna_id' => null,
                        'aksi' => 'penyelesaian_otomatis',
                        'tipe_objek' => 'pesanan',
                        'id_objek' => $pesanan->id,
                        'deskripsi' => "Pesanan {$pesanan->kode_pesanan} otomatis diselesaikan karena melewati jadwal pengambilan.",
                        'nilai_sebelum' => ['status_pesanan' => 'siap_diambil'],
                        'nilai_sesudah' => ['status_pesanan' => 'selesai'],
                    ]);

                    return true;
                });

                if ($diproses) {
                    $jumlah++;
                }
            });

        return $jumlah;
    }

    public function terbitkanTokenAkses(): string
    {
        do {
            $token = hash('sha256', Str::random(64));
        } while (static::withTrashed()->where('token_akses', $token)->exists());

        $this->token_akses = $token;

        return $token;
    }

    public function catatPenguranganStokProduksi(int $stafId): bool
    {
        return DB::transaction(function () use ($stafId): bool {
            $pesanan = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $stokProdukDicatat = $pesanan->riwayatStok()->where('jenis', 'keluar_pesanan')->exists();
            $stokBahanDicatat = DB::table('pergerakan_stok')
                ->where('rujukan_tipe', 'pesanan')
                ->where('rujukan_id', $pesanan->id)
                ->where('jenis', 'pemakaian_resep')
                ->exists();

            if ($stokProdukDicatat && $stokBahanDicatat) {
                return false;
            }

            $pesanan->loadMissing('itemPesanan');

            foreach ($pesanan->itemPesanan as $item) {
                if (! $stokProdukDicatat && $item->produk_id) {
                    $produk = Produk::whereKey($item->produk_id)->lockForUpdate()->first();

                    if (! $produk) {
                        continue;
                    }

                    if ($produk->stok < $item->jumlah) {
                        throw new RuntimeException("Stok {$produk->nama} tidak mencukupi untuk pesanan {$pesanan->kode_pesanan}.");
                    }

                    $stokSesudah = $produk->stok - $item->jumlah;
                    $produk->update(['stok' => $stokSesudah]);

                    RiwayatStok::create([
                        'produk_id' => $produk->id,
                        'pengguna_id' => $stafId,
                        'pesanan_id' => $pesanan->id,
                        'jenis' => 'keluar_pesanan',
                        'jumlah' => -$item->jumlah,
                        'stok_setelah' => $stokSesudah,
                        'catatan' => 'Produksi pesanan '.$pesanan->kode_pesanan,
                    ]);
                }

                if ($stokBahanDicatat) {
                    continue;
                }

                $hitunganResep = (new ResepItem)->hitung(
                    $item->resep_id ? (int) $item->resep_id : null,
                    $item->varian_id ? (int) $item->varian_id : null,
                    is_array($item->detail_mix) ? $item->detail_mix : null,
                );

                if ($hitunganResep['kebutuhan'] === []) {
                    continue;
                }

                $biayaDibutuhkan = [];

                foreach ($hitunganResep['kebutuhan'] as $bahanId => $takaranPerCup) {
                    $kebutuhan = $takaranPerCup * $item->jumlah;

                    if ($kebutuhan <= 0) {
                        continue;
                    }

                    $bahan = Bahan::whereKey($bahanId)->lockForUpdate()->first();

                    if (! $bahan) {
                        continue;
                    }

                    $biayaSatuan = (float) $bahan->biaya_rata_rata;
                    $biaya = $kebutuhan * $biayaSatuan;

                    if ((float) $bahan->stok < $kebutuhan) {
                        throw new RuntimeException("Stok bahan {$bahan->nama} tidak mencukupi untuk pesanan {$pesanan->kode_pesanan}.");
                    }

                    $stokSesudah = (float) $bahan->stok - $kebutuhan;
                    $bahan->update(['stok' => $stokSesudah]);

                    $biayaDibutuhkan[] = [
                        'bahan_id' => $bahan->id,
                        'jenis' => 'pemakaian_resep',
                        'jumlah' => -$kebutuhan,
                        'nilai' => $biaya,
                        'stok_setelah' => $stokSesudah,
                        'biaya_rata_rata_setelah' => $biayaSatuan,
                        'rujukan_tipe' => 'pesanan',
                        'rujukan_id' => $pesanan->id,
                        'pengguna_id' => $stafId,
                        'alasan' => 'Resep pesanan '.$pesanan->kode_pesanan,
                        'created_at' => now(),
                    ];
                }

                foreach ($biayaDibutuhkan as $catatan) {
                    DB::table('pergerakan_stok')->insert($catatan);
                }

                $item->update([
                    'resep_id' => $hitunganResep['resep_id'],
                    'hpp_bahan' => round($hitunganResep['hpp_bahan'], 2),
                    'hpp_kemasan' => round($hitunganResep['hpp_kemasan'], 2),
                ]);
            }

            return true;
        });
    }

    public function kembalikanStokPesanan(int $stafId, string $rujukanTipe = 'pembatalan_pesanan'): bool
    {
        return DB::transaction(function () use ($stafId, $rujukanTipe): bool {
            $pesanan = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $sudahDikembalikan = DB::table('pergerakan_stok')
                ->whereIn('rujukan_tipe', ['pembatalan_pesanan', 'pesanan_kedaluwarsa'])
                ->where('rujukan_id', $pesanan->id)
                ->exists();

            if ($sudahDikembalikan) {
                return false;
            }

            foreach ($pesanan->riwayatStok()->where('jenis', 'keluar_pesanan')->get() as $riwayat) {
                $produk = Produk::whereKey($riwayat->produk_id)->lockForUpdate()->first();

                if (! $produk) {
                    continue;
                }

                $stokSesudah = $produk->stok + abs($riwayat->jumlah);
                $produk->update(['stok' => $stokSesudah]);

                RiwayatStok::create([
                    'produk_id' => $produk->id,
                    'pengguna_id' => $stafId ?: null,
                    'pesanan_id' => $pesanan->id,
                    'jenis' => 'masuk',
                    'jumlah' => abs($riwayat->jumlah),
                    'stok_setelah' => $stokSesudah,
                    'catatan' => $rujukanTipe === 'pesanan_kedaluwarsa'
                        ? 'Pesanan kedaluwarsa '.$pesanan->kode_pesanan
                        : 'Pembatalan pesanan '.$pesanan->kode_pesanan,
                ]);
            }

            $bahanDipakai = DB::table('pergerakan_stok')
                ->where('rujukan_tipe', 'pesanan')
                ->where('rujukan_id', $pesanan->id)
                ->where('jenis', 'pemakaian_resep')
                ->get();

            foreach ($bahanDipakai as $catatan) {
                $bahan = Bahan::whereKey($catatan->bahan_id)->lockForUpdate()->first();

                if (! $bahan) {
                    continue;
                }

                $jumlah = abs((float) $catatan->jumlah);
                $stokSesudah = (float) $bahan->stok + $jumlah;
                $bahan->update(['stok' => $stokSesudah]);

                DB::table('pergerakan_stok')->insert([
                    'bahan_id' => $bahan->id,
                    'jenis' => 'penyesuaian',
                    'jumlah' => $jumlah,
                    'nilai' => abs((float) $catatan->nilai),
                    'stok_setelah' => $stokSesudah,
                    'biaya_rata_rata_setelah' => $catatan->biaya_rata_rata_setelah,
                    'rujukan_tipe' => $rujukanTipe,
                    'rujukan_id' => $pesanan->id,
                    'pengguna_id' => $stafId ?: null,
                    'alasan' => $rujukanTipe === 'pesanan_kedaluwarsa'
                        ? 'Pesanan kedaluwarsa '.$pesanan->kode_pesanan
                        : 'Pembatalan pesanan '.$pesanan->kode_pesanan,
                    'created_at' => now(),
                ]);
            }

            return true;
        });
    }

    /**
     * QR yang ditunjukkan pelanggan berisi kode pesanan; token akses tetap diterima
     * agar QR/token lama yang sudah tersimpan juga bisa dipakai.
     */
    public function validasiQrPickup(string $token): array
    {
        $token = trim($token);

        if ($token === '') {
            return ['valid' => false, 'alasan' => 'Token QR belum terbaca.'];
        }

        $pesanan = static::where('kode_pesanan', $token)
            ->orWhere('token_akses', $token)
            ->first();

        if (! $pesanan) {
            return ['valid' => false, 'alasan' => 'QR tidak ditemukan.'];
        }

        if ($pesanan->status_pembayaran !== 'lunas') {
            return ['valid' => false, 'alasan' => 'Pembayaran pesanan belum dikonfirmasi.'];
        }

        if (in_array($pesanan->status_pesanan, ['dibatalkan', 'kedaluwarsa'], true)) {
            return ['valid' => false, 'alasan' => 'Pesanan sudah dibatalkan atau kedaluwarsa.'];
        }

        if ($pesanan->status_pesanan === 'selesai' || filled($pesanan->diselesaikan_pada)) {
            return ['valid' => false, 'alasan' => 'Pesanan ini sudah diambil.'];
        }

        if ($pesanan->status_pesanan !== 'siap_diambil') {
            return ['valid' => false, 'alasan' => 'Pesanan belum siap diambil.'];
        }

        if ($pesanan->jadwal_ambil_selesai && $pesanan->jadwal_ambil_selesai->isPast()) {
            return ['valid' => false, 'alasan' => 'Jadwal pengambilan pesanan sudah berakhir.'];
        }

        return [
            'valid' => true,
            'pesanan' => $pesanan->loadMissing(['itemPesanan.produk', 'pembayaran']),
        ];
    }

    public function konfirmasiPengambilan(int $stafId, string $token): array
    {
        return DB::transaction(function () use ($stafId, $token) {
            $pesanan = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $validasi = $pesanan->validasiQrPickup($token);

            if (! $validasi['valid']) {
                return $validasi;
            }

            if ($validasi['pesanan']->getKey() !== $pesanan->getKey()) {
                return ['valid' => false, 'alasan' => 'Token QR bukan milik pesanan ini.'];
            }

            $pesanan->catatPenguranganStokProduksi($stafId);

            $pesanan->status_pesanan = 'selesai';
            $pesanan->diselesaikan_pada = now();
            $pesanan->ditangani_oleh = $stafId;
            $pesanan->terbitkanTokenAkses();
            $pesanan->save();

            return [
                'valid' => true,
                'pesanan' => $pesanan->loadMissing(['itemPesanan.produk', 'pembayaran']),
            ];
        });
    }
}
