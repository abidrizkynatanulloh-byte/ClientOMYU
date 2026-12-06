<?php

namespace App\Support;

use App\Models\Produk;
use App\Models\Resep;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MixBuah
{
    public const BIAYA_TAMBAHAN = 3000;

    public const MIN_BUAH = 2;

    private const MAX_BUAH = 3;

    /**
     * Menu aktif (bukan Menu Mix) yang resepnya memakai bahan berjenis buah
     * menjadi pilihan buah saat pelanggan memesan dari Menu Mix.
     *
     * @return Collection<int, array{id: int, nama: string, harga: int, harga_format: string, stok: int, resep_id: int}>
     */
    public function daftarBuah(): Collection
    {
        return $this->menuBuah()
            ->map(fn (array $buah): array => [
                'id' => $buah['id'],
                'nama' => $buah['nama'],
                'harga' => $buah['harga'],
                'harga_format' => 'Rp '.number_format($buah['harga'], 0, ',', '.'),
                'stok' => $this->kapasitasBuah($buah['resep'], self::MIN_BUAH),
                'resep_id' => (int) $buah['resep']->id,
            ])
            ->values();
    }

    /**
     * Kombinasi 2–3 buah dengan kapasitas cup terbanyak. Dipakai untuk
     * memperkirakan stok menu mix dari ketersediaan buah, bukan hanya
     * dari kemasan dasarnya.
     *
     * @return array{kapasitas: int, kebutuhan: array<int, float>}|null
     */
    public function kombinasiTerbaik(): ?array
    {
        $pilihan = $this->menuBuah();

        if ($pilihan->count() < self::MIN_BUAH) {
            return null;
        }

        $terbaik = null;

        foreach ($this->kombinasiBuah($pilihan->all()) as $kombinasi) {
            $pembagi = count($kombinasi);
            $kapasitas = null;
            $kebutuhan = [];

            foreach ($kombinasi as $buah) {
                $kapasitasBuah = null;

                foreach ($buah['resep']->bahanList as $bahan) {
                    if ($bahan->jenis !== 'buah') {
                        continue;
                    }

                    $takaran = (float) $bahan->pivot->takaran;

                    if ($takaran <= 0) {
                        continue;
                    }

                    $takaranPerCup = $takaran / $pembagi;
                    $kapasitasBahan = (int) floor($bahan->stok_tersedia / $takaranPerCup);
                    $kapasitasBuah = min($kapasitasBuah ?? $kapasitasBahan, $kapasitasBahan);

                    $bahanId = (int) $bahan->id;
                    $kebutuhan[$bahanId] = ($kebutuhan[$bahanId] ?? 0) + $takaranPerCup;
                }

                if ($kapasitasBuah === null) {
                    continue 2;
                }

                $kapasitas = min($kapasitas ?? $kapasitasBuah, $kapasitasBuah);
            }

            if ($kapasitas === null) {
                continue;
            }

            if ($terbaik === null || $kapasitas > $terbaik['kapasitas']) {
                $terbaik = [
                    'kapasitas' => $kapasitas,
                    'kebutuhan' => $kebutuhan,
                ];
            }
        }

        return $terbaik;
    }

    /**
     * @return Collection<int, array{id: int, nama: string, harga: int, resep: Resep}>
     */
    private function menuBuah(): Collection
    {
        return Produk::with([
            'varian' => fn ($query) => $query->where('aktif', 1)->orderBy('id'),
            'varian.resepAktif.bahanList',
        ])
            ->where('aktif', 1)
            ->where('mix_dinamis', false)
            ->whereHas(
                'varian.resepAktif.bahanList',
                fn ($query) => $query->where('bahan.jenis', 'buah')
            )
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

                return [
                    'id' => (int) $produk->id,
                    'nama' => (string) $produk->nama,
                    'harga' => $varian->harga > 0 ? (int) $varian->harga : (int) $produk->harga,
                    'resep' => $resep,
                ];
            })
            ->filter(fn (?array $buah): bool => $buah !== null)
            ->values();
    }

    /**
     * @param  array<int, array{id: int, nama: string, harga: int, resep: Resep}>  $pilihan
     * @return \Generator<int, array<int, array{id: int, nama: string, harga: int, resep: Resep}>>
     */
    private function kombinasiBuah(array $pilihan): \Generator
    {
        $jumlah = count($pilihan);

        for ($pertama = 0; $pertama < $jumlah - 1; $pertama++) {
            for ($kedua = $pertama + 1; $kedua < $jumlah; $kedua++) {
                yield [$pilihan[$pertama], $pilihan[$kedua]];

                for ($ketiga = $kedua + 1; $ketiga < $jumlah; $ketiga++) {
                    yield [$pilihan[$pertama], $pilihan[$kedua], $pilihan[$ketiga]];
                }
            }
        }
    }

    /**
     * Susun pilihan 2–3 buah dan hitung harganya.
     *
     * @return array{ids: array<int, int>, detail: array<int, array{produk_id: int, nama: string, harga: int, resep_id: int, stok: int}>, harga: int, nama_varian: string, catatan: string}
     */
    public function susun(Produk $menuMix, mixed $buahIds): array
    {
        if (! $menuMix->mix_dinamis) {
            throw ValidationException::withMessages([
                'buah_ids' => 'Menu ini tidak bisa dipesan versi mix. Gunakan menu Mix Buah untuk campuran buah.',
            ]);
        }

        $ids = collect(is_array($buahIds) ? $buahIds : [])
            ->map(fn ($id): ?int => is_numeric($id) ? (int) $id : null)
            ->filter(fn (?int $id): bool => $id !== null && $id > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $jumlah = count($ids);

        if ($jumlah < self::MIN_BUAH || $jumlah > self::MAX_BUAH) {
            throw ValidationException::withMessages([
                'buah_ids' => 'Pilih 2 sampai 3 buah yang berbeda untuk menu mix.',
            ]);
        }

        $daftarBuah = $this->daftarBuah()->keyBy('id');
        $detail = [];

        foreach ($ids as $id) {
            if (! $daftarBuah->has($id)) {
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
                'stok' => $buah['stok'],
            ];
        }

        return [
            'ids' => $ids,
            'detail' => $detail,
            'harga' => max(array_column($detail, 'harga')) + self::BIAYA_TAMBAHAN,
            'nama_varian' => 'Mix',
            'catatan' => 'Mix: '.collect($detail)->pluck('nama')->implode(' + '),
        ];
    }

    /**
     * Kapasitas buah untuk satu cup dengan takaran dibagi dua.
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
