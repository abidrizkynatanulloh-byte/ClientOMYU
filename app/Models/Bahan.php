<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class Bahan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'bahan';

    protected $fillable = [
        'nama',
        'jenis',
        'satuan_dasar',
        'satuan_beli',
        'konversi',
        'rendemen_standar',
        'batas_minimum',
        'stok',
        'biaya_rata_rata',
        'aktif',
    ];

    protected $casts = [
        'konversi' => 'decimal:3',
        'rendemen_standar' => 'decimal:2',
        'batas_minimum' => 'decimal:3',
        'stok' => 'decimal:3',
        'biaya_rata_rata' => 'decimal:4',
        'aktif' => 'boolean',
    ];

    // Helper: stok siap pakai (tanpa sistem cadangan; stok langsung berkurang saat pesanan masuk)
    public function getStokTersediaAttribute(): float
    {
        return max(0, (float) $this->stok);
    }

    // Helper: mengecek apakah stok sudah di bawah batas minimum
    public function getIsKritisAttribute(): bool
    {
        return $this->stok_tersedia <= (float) $this->batas_minimum;
    }

    // Nilai modal yang tertanam pada persediaan aktif (stok × biaya rata-rata).
    public static function totalNilaiPersediaan(): float
    {
        return (float) static::where('aktif', 1)->get()->sum(function (Bahan $bahan) {
            return (float) $bahan->stok * (float) $bahan->biaya_rata_rata;
        });
    }

    /**
     * Konversi jumlah fisik (mis. berat buah utuh) menjadi stok siap pakai
     * setelah memperhitungkan rendemen standar bahan.
     */
    public static function konversiRendemen(float $jumlahFisik, float $rendemenPersen): float
    {
        $rendemen = $rendemenPersen > 0 ? max(1.0, min(100.0, $rendemenPersen)) : 100.0;

        return round($jumlahFisik * ($rendemen / 100), 3);
    }

    /**
     * Stok fisik utuh yang setara dengan stok siap pakai saat ini.
     * Dipakai untuk prefill audit agar input fisik hanya dikonversi sekali.
     */
    public function getStokFisikSetaraAttribute(): float
    {
        $rendemenPersen = (float) $this->rendemen_standar;
        $rendemen = ($rendemenPersen > 0 ? max(1.0, min(100.0, $rendemenPersen)) : 100.0) / 100;

        return round((float) $this->stok / $rendemen, 3);
    }

    // Harga beli per satuan beli (kg, pack, dll.) untuk ditampilkan kembali di form.
    public function getHargaBeliAttribute(): float
    {
        $konversi = max(1.0, (float) $this->konversi);
        $rendemenPersen = (float) $this->rendemen_standar;
        $rendemen = ($rendemenPersen > 0 ? max(1.0, min(100.0, $rendemenPersen)) : 100.0) / 100;

        return round((float) $this->biaya_rata_rata * $konversi * $rendemen, 4);
    }

    // Relasi ke riwayat pembelian bahan
    public function pembelian()
    {
        return $this->hasMany(PembelianBahan::class, 'bahan_id');
    }

    public function konversiKeDasar(string $satuan, float $jumlah): float
    {
        $satuan = strtolower(trim($satuan));
        $dasar = strtolower((string) $this->satuan_dasar);
        $satuanBeli = strtolower(trim((string) $this->satuan_beli));

        if ($satuan === $dasar) {
            return $jumlah;
        }

        if ($satuanBeli !== '' && $satuan === $satuanBeli) {
            return $jumlah * (float) $this->konversi;
        }

        $faktor = match (true) {
            $satuan === 'kg' && $dasar === 'g' => 1000,
            in_array($satuan, ['gram', 'gr', 'g'], true) && $dasar === 'g' => 1,
            in_array($satuan, ['liter', 'l'], true) && $dasar === 'ml' => 1000,
            $satuan === 'ml' && $dasar === 'ml' => 1,
            $satuan === 'pack' && $dasar === 'pcs' => (float) ($this->konversi ?: 50),
            default => null,
        };

        if ($faktor === null) {
            throw new InvalidArgumentException("Satuan {$satuan} tidak kompatibel dengan satuan dasar {$dasar} untuk bahan {$this->nama}.");
        }

        return $jumlah * $faktor;
    }

    /**
     * @return array<int, string>
     */
    public function daftarSatuanInput(): array
    {
        $dasar = strtolower(trim((string) $this->satuan_dasar));
        $satuanBeli = strtolower(trim((string) $this->satuan_beli));
        $daftar = [$dasar];

        if ($satuanBeli !== '' && $satuanBeli !== $dasar) {
            $daftar[] = $satuanBeli;
        }

        $daftar = array_merge($daftar, match ($dasar) {
            'g' => ['kg', 'gram', 'gr'],
            'ml' => ['liter', 'l'],
            'pcs' => ['pack'],
            default => [],
        });

        return array_values(array_unique(array_filter($daftar)));
    }

    public function catatPergerakan(
        string $jenis,
        float $jumlah,
        float $stokSesudah,
        ?string $rujukanTipe = null,
        ?int $rujukanId = null,
        ?int $stafId = null,
        ?string $alasan = null,
        float $nilai = 0
    ): void {
        DB::table('pergerakan_stok')->insert([
            'bahan_id' => $this->id,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'nilai' => $nilai,
            'stok_setelah' => $stokSesudah,
            'biaya_rata_rata_setelah' => (float) $this->biaya_rata_rata,
            'rujukan_tipe' => $rujukanTipe,
            'rujukan_id' => $rujukanId,
            'pengguna_id' => $stafId ?? auth()->id(),
            'alasan' => $alasan,
            'created_at' => now(),
        ]);
    }
}
