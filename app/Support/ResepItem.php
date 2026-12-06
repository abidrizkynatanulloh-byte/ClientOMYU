<?php

namespace App\Support;

use App\Models\Bahan;
use App\Models\Resep;

class ResepItem
{
    private const JENIS_BUAH = 'buah';

    private const MODE_SEMUA = 'semua';

    private const MODE_TANPA_BUAH = 'tanpa_buah';

    private const MODE_HANYA_BUAH = 'hanya_buah';

    /**
     * Kebutuhan bahan per cup dan HPP untuk satu item pesanan.
     *
     * Menu mix memakai resep dasar tanpa buah. Takaran buah terpilih dibagi
     * rata: 1 cup 90 gr berisi 45 gr + 45 gr untuk dua buah, atau 30 gr per
     * buah untuk tiga.
     *
     * @param  array<int, array{resep_id?: int|string|null}>|null  $detailMix
     * @return array{resep_id: int|null, kebutuhan: array<int, float>, hpp_bahan: float, hpp_kemasan: float}
     */
    public function hitung(?int $resepId, ?int $varianId, ?array $detailMix = null): array
    {
        $adaMix = is_array($detailMix) && $detailMix !== [];
        $resepDasar = $this->resepDasar($resepId, $varianId);
        $kebutuhan = [];

        if ($resepDasar instanceof Resep) {
            $this->tambahKebutuhan(
                $kebutuhan,
                $resepDasar,
                $adaMix ? self::MODE_TANPA_BUAH : self::MODE_SEMUA
            );
        }

        if ($adaMix) {
            $daftarResepBuah = $this->resepBuahTerpilih($detailMix);
            $pembagi = max(1, count($daftarResepBuah));

            foreach ($daftarResepBuah as $resepBuah) {
                $this->tambahKebutuhan($kebutuhan, $resepBuah, self::MODE_HANYA_BUAH, $pembagi);
            }
        }

        $hpp = $this->hpp($kebutuhan);

        return [
            'resep_id' => $resepDasar instanceof Resep ? (int) $resepDasar->id : null,
            'kebutuhan' => $kebutuhan,
            'hpp_bahan' => $hpp['hpp_bahan'],
            'hpp_kemasan' => $hpp['hpp_kemasan'],
        ];
    }

    /**
     * Rincian bahan per cup untuk ditampilkan ke staf, dipisah antara resep
     * dasar dan buah mix agar pembagian buah terlihat jelas.
     *
     * @param  array<int, array{resep_id?: int|string|null, nama?: string|null}>|null  $detailMix
     * @return array{dasar: array<int, array{bahan_id: int, nama: string, satuan: string, takaran: float}>, mix: array<int, array{bahan_id: int, nama: string, satuan: string, takaran: float, produk: string}>}
     */
    public function rincian(?int $resepId, ?int $varianId, ?array $detailMix = null): array
    {
        $adaMix = is_array($detailMix) && $detailMix !== [];
        $resepDasar = $this->resepDasar($resepId, $varianId);

        $dasar = $resepDasar instanceof Resep
            ? $this->rincianResep($resepDasar, $adaMix ? self::MODE_TANPA_BUAH : self::MODE_SEMUA)
            : [];

        $mix = [];

        if ($adaMix) {
            $daftarResepBuah = $this->resepBuahTerpilih($detailMix);
            $pembagi = max(1, count($daftarResepBuah));
            $namaProduk = collect($detailMix)->pluck('nama', 'resep_id');

            foreach ($daftarResepBuah as $resepBuah) {
                foreach ($this->rincianResep($resepBuah, self::MODE_HANYA_BUAH, $pembagi) as $baris) {
                    $baris['produk'] = (string) ($namaProduk->get($resepBuah->id) ?? $baris['nama']);
                    $mix[] = $baris;
                }
            }
        }

        return ['dasar' => $dasar, 'mix' => $mix];
    }

    private function resepDasar(?int $resepId, ?int $varianId): ?Resep
    {
        if ($resepId) {
            $resep = Resep::with('bahanList')->find($resepId);

            if ($resep instanceof Resep) {
                return $resep;
            }
        }

        if (! $varianId) {
            return null;
        }

        return Resep::with('bahanList')
            ->where('varian_id', $varianId)
            ->where('aktif', 1)
            ->orderByDesc('versi')
            ->first();
    }

    /**
     * @param  array<int, array{resep_id?: int|string|null}>  $detailMix
     * @return array<int, Resep>
     */
    private function resepBuahTerpilih(array $detailMix): array
    {
        $resepIds = collect($detailMix)
            ->pluck('resep_id')
            ->filter(fn ($id): bool => is_numeric($id))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($resepIds === []) {
            return [];
        }

        return Resep::with('bahanList')->findMany($resepIds)->all();
    }

    /**
     * @param  array<int, float>  $kebutuhan
     * @return array{hpp_bahan: float, hpp_kemasan: float}
     */
    private function hpp(array $kebutuhan): array
    {
        $hppBahan = 0.0;
        $hppKemasan = 0.0;

        if ($kebutuhan !== []) {
            $daftarBahan = Bahan::whereIn('id', array_keys($kebutuhan))->get()->keyBy('id');

            foreach ($kebutuhan as $bahanId => $takaran) {
                $bahan = $daftarBahan->get($bahanId);

                if (! $bahan instanceof Bahan) {
                    continue;
                }

                $biaya = $takaran * (float) $bahan->biaya_rata_rata;

                if ($bahan->jenis === 'kemasan') {
                    $hppKemasan += $biaya;
                } else {
                    $hppBahan += $biaya;
                }
            }
        }

        return [
            'hpp_bahan' => $hppBahan,
            'hpp_kemasan' => $hppKemasan,
        ];
    }

    /**
     * @param  array<int, float>  $kebutuhan
     */
    private function tambahKebutuhan(
        array &$kebutuhan,
        Resep $resep,
        string $mode = self::MODE_SEMUA,
        float $pembagi = 1
    ): void {
        foreach ($this->rincianResep($resep, $mode, $pembagi) as $baris) {
            $bahanId = $baris['bahan_id'];
            $kebutuhan[$bahanId] = ($kebutuhan[$bahanId] ?? 0) + $baris['takaran'];
        }
    }

    /**
     * @return array<int, array{bahan_id: int, nama: string, satuan: string, takaran: float}>
     */
    private function rincianResep(Resep $resep, string $mode = self::MODE_SEMUA, float $pembagi = 1): array
    {
        $baris = [];

        foreach ($resep->bahanList as $bahan) {
            $jenisBuah = $bahan->jenis === self::JENIS_BUAH;

            if ($mode === self::MODE_TANPA_BUAH && $jenisBuah) {
                continue;
            }

            if ($mode === self::MODE_HANYA_BUAH && ! $jenisBuah) {
                continue;
            }

            $takaran = ((float) $bahan->pivot->takaran) / max(1.0, $pembagi);

            if ($takaran <= 0) {
                continue;
            }

            $baris[] = [
                'bahan_id' => (int) $bahan->id,
                'nama' => (string) $bahan->nama,
                'satuan' => (string) $bahan->satuan_dasar,
                'takaran' => $takaran,
            ];
        }

        return $baris;
    }
}
