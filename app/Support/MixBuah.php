<?php

namespace App\Support;

use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MixBuah
{
    public const BIAYA_TAMBAHAN = 3000;

    public const MIN_BUAH = 2;

    private const MAX_BUAH = 3;

    private const MODE_TUNGGAL = 'tunggal';

    private const MODE_MIX = 'mix';

    /**
     * Buah yang boleh dipilih pelanggan untuk menu dengan pemilih buah dinamis.
     *
     * @return Collection<int, array{id: int, nama: string, harga: int, harga_format: string, stok: int, stok_mix: int, resep_id: int}>
     */
    public function daftarBuah(): Collection
    {
        return Produk::with([
            'varian' => fn ($query) => $query->where('aktif', 1)->orderBy('id'),
            'varian.resepAktif.bahanList',
        ])
            ->where('aktif', 1)
            ->where('bisa_dicampur', 1)
            ->orderBy('nama')
            ->get()
            ->map(function (Produk $produk): ?array {
                $varian = $produk->varian->first(
                    fn ($item): bool => $item->resepAktif instanceof Resep
                        && $this->memilikiBuah($item->resepAktif)
                );
                $resep = $varian?->resepAktif;

                if (! $varian || ! $resep instanceof Resep) {
                    return null;
                }

                $harga = $varian->harga > 0 ? (int) $varian->harga : (int) $produk->harga;

                return [
                    'id' => (int) $produk->id,
                    'nama' => (string) $produk->nama,
                    'harga' => $harga,
                    'harga_format' => 'Rp '.number_format($harga, 0, ',', '.'),
                    'stok' => $this->kapasitasBuah($resep, 1),
                    'stok_mix' => $this->kapasitasBuah($resep, self::MIN_BUAH),
                    'resep_id' => (int) $resep->id,
                ];
            })
            ->filter(fn (?array $buah): bool => $buah !== null)
            ->values();
    }

    /**
     * Susun pilihan buah sesuai mode varian dan hitung harganya.
     *
     * Reguler memakai satu buah dengan harga buah tersebut. Mix memakai 2–3
     * buah dengan harga buah termahal ditambah biaya mix.
     *
     * @return array{ids: array<int, int>, detail: array<int, array{produk_id: int, nama: string, harga: int, resep_id: int, stok: int, mode: string}>, harga: int, nama_varian: string, catatan: string, mode: string}
     */
    public function susun(Produk $menuMix, mixed $buahIds, ?VarianProduk $varian = null): array
    {
        $mode = $varian?->mode_buah === self::MODE_TUNGGAL
            ? self::MODE_TUNGGAL
            : self::MODE_MIX;
        $minimum = $mode === self::MODE_TUNGGAL ? 1 : self::MIN_BUAH;
        $maksimum = $mode === self::MODE_TUNGGAL ? 1 : self::MAX_BUAH;

        $ids = collect(is_array($buahIds) ? $buahIds : [])
            ->map(fn ($id): ?int => is_numeric($id) ? (int) $id : null)
            ->filter(fn (?int $id): bool => $id !== null && $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $jumlah = count($ids);

        if ($jumlah < $minimum || $jumlah > $maksimum) {
            $pesan = $mode === self::MODE_TUNGGAL
                ? 'Pilih 1 buah untuk varian ini.'
                : 'Pilih 2 sampai 3 buah yang berbeda untuk menu mix.';

            throw ValidationException::withMessages(['buah_ids' => $pesan]);
        }

        $daftarBuah = $this->daftarBuah()->keyBy('id');
        $detail = [];

        foreach ($ids as $id) {
            if (! $daftarBuah->has($id) || $id === (int) $menuMix->id) {
                throw ValidationException::withMessages([
                    'buah_ids' => 'Salah satu buah yang dipilih tidak tersedia untuk mix.',
                ]);
            }

            $buah = $daftarBuah->get($id);

            $detail[] = [
                'produk_id' => $buah['id'],
                'nama' => $buah['nama'],
                'harga' => $buah['harga'],
                'resep_id' => $buah['resep_id'],
                'stok' => $mode === self::MODE_TUNGGAL ? $buah['stok'] : $buah['stok_mix'],
                'mode' => $mode,
            ];
        }

        $namaBuah = collect($detail)->pluck('nama')->implode(' + ');
        $harga = $mode === self::MODE_TUNGGAL
            ? (int) $detail[0]['harga']
            : max(array_column($detail, 'harga')) + self::BIAYA_TAMBAHAN;

        return [
            'ids' => $ids,
            'detail' => $detail,
            'harga' => $harga,
            'nama_varian' => $varian?->nama ?: ($mode === self::MODE_TUNGGAL ? 'Reguler' : 'Mix'),
            'catatan' => ($mode === self::MODE_TUNGGAL ? 'Buah: ' : 'Mix: ').$namaBuah,
            'mode' => $mode,
        ];
    }

    /**
     * Kapasitas buah untuk satu cup, dengan takaran dibagi sesuai mode.
     */
    private function kapasitasBuah(Resep $resep, int $pembagi): int
    {
        $kapasitas = null;

        foreach ($resep->bahanList as $bahan) {
            if ($bahan->jenis !== 'buah') {
                continue;
            }

            $takaranPerCup = (float) $bahan->pivot->takaran / max(1, $pembagi);

            if ($takaranPerCup <= 0) {
                continue;
            }

            $kapasitasBahan = (int) floor($bahan->stok_tersedia / $takaranPerCup);
            $kapasitas = min($kapasitas ?? $kapasitasBahan, $kapasitasBahan);
        }

        return max(0, $kapasitas ?? 0);
    }

    private function memilikiBuah(Resep $resep): bool
    {
        return $resep->bahanList->contains(fn ($bahan): bool => $bahan->jenis === 'buah');
    }
}
