<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const FORMAT_PERIODE_SQL = [
        'harian' => '%Y-%m-%d',
        'mingguan' => '%x-%v',
        'bulanan' => '%Y-%m',
        'tahunan' => '%Y',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'periode' => ['sometimes', 'in:harian,mingguan,bulanan,tahunan'],
            'bulan' => ['sometimes', 'integer', 'min:1', 'max:12'],
            'tahun' => ['sometimes', 'integer', 'min:2020', 'max:'.(now()->year + 1)],
        ]);
        $periode = $validated['periode'] ?? 'harian';
        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);
        $grafikPenjualan = $this->grafikPenjualan($periode, $bulan, $tahun);

        $hariIni = Carbon::today();
        $awalBulan = Carbon::now()->startOfMonth();

        // 1. Hitung Ringkasan Penjualan Hari Ini & Bulan Ini (hanya pesanan yang statusnya 'selesai')
        $pesananSelesaiBulanIni = Pesanan::where('status_pesanan', 'selesai')
            ->where('created_at', '>=', $awalBulan);

        $omzetBulanIni = (clone $pesananSelesaiBulanIni)->sum('total');
        $jumlahPesananBulanIni = (clone $pesananSelesaiBulanIni)->count();

        $pesananSelesaiHariIni = Pesanan::where('status_pesanan', 'selesai')
            ->whereDate('created_at', $hariIni);

        $omzetHariIni = (clone $pesananSelesaiHariIni)->sum('total');
        $jumlahPesananHariIni = (clone $pesananSelesaiHariIni)->count();

        // 2. Hitung Total Cup Terjual Bulan Ini (dari item_pesanan)
        $totalCupBulanIni = ItemPesanan::whereHas('pesanan', function ($q) use ($awalBulan) {
            $q->where('status_pesanan', 'selesai')
                ->where('created_at', '>=', $awalBulan);
        })->sum('jumlah');

        // 3. Hitung Estimasi Total HPP Bahan & Laba Kotor Bulan Ini
        // Formula: Laba Kotor = Omzet - HPP (Sesuai Bab 2 & 6 Buku Panduan)
        $totalHppBulanIni = ItemPesanan::whereHas('pesanan', function ($q) use ($awalBulan) {
            $q->where('status_pesanan', 'selesai')
                ->where('created_at', '>=', $awalBulan);
        })->sum(DB::raw('COALESCE(hpp_bahan, 0) * jumlah'));

        $labaKotorBulanIni = $omzetBulanIni - $totalHppBulanIni;
        $marginLabaKotor = $omzetBulanIni > 0
            ? round(($labaKotorBulanIni / $omzetBulanIni) * 100, 1)
            : 0;

        // 4. Bahan yang Stoknya Kritis (stok tersedia <= batas_minimum)
        // Fitur O-01: Owner langsung melihat bahan apa yang perlu dibeli
        $bahanKritis = Bahan::where('aktif', 1)
            ->whereRaw('(stok - stok_dicadangkan) <= batas_minimum')
            ->orderByRaw('(stok - stok_dicadangkan) ASC')
            ->take(5)
            ->get();

        // 5. 5 Menu Terlaris Bulan Ini (Top Products)
        $menuTerlaris = ItemPesanan::select(
            'nama_produk',
            DB::raw('SUM(jumlah) as total_terjual'),
            DB::raw('SUM(subtotal) as total_omzet')
        )
            ->whereHas('pesanan', function ($q) use ($awalBulan) {
                $q->where('status_pesanan', 'selesai')
                    ->where('created_at', '>=', $awalBulan);
            })
            ->groupBy('nama_produk')
            ->orderByDesc('total_terjual')
            ->take(5)
            ->get();

        // 6. 5 Pesanan Terbaru (untuk monitoring aktivitas kasir & online)
        $pesananTerbaru = Pesanan::latest()
            ->take(5)
            ->get();

        // Kirim semua variabel hitungan ini ke view owner
        return view('panel.admin.beranda', compact(
            'omzetHariIni',
            'jumlahPesananHariIni',
            'omzetBulanIni',
            'jumlahPesananBulanIni',
            'totalCupBulanIni',
            'totalHppBulanIni',
            'labaKotorBulanIni',
            'marginLabaKotor',
            'bahanKritis',
            'menuTerlaris',
            'pesananTerbaru',
            'periode',
            'bulan',
            'tahun',
            'grafikPenjualan'
        ));
    }

    private function grafikPenjualan(string $periode, int $bulan, int $tahun): Collection
    {
        [$awal, $akhir] = $this->rentangPeriode($periode, $bulan, $tahun);

        $penjualanPerPeriode = Pesanan::query()
            ->where('status_pesanan', 'selesai')
            ->whereBetween('created_at', [$awal, $akhir])
            ->selectRaw("DATE_FORMAT(created_at, '".self::FORMAT_PERIODE_SQL[$periode]."') as kunci")
            ->selectRaw('SUM(total) as total')
            ->groupBy('kunci')
            ->pluck('total', 'kunci');

        return $this->daftarPeriode($periode, $awal, $akhir)->map(function (Carbon $tanggal) use ($periode, $penjualanPerPeriode): array {
            $kunci = $this->kunciPeriode($tanggal, $periode);

            return [
                'kunci' => $kunci,
                'label' => $this->labelPeriode($tanggal, $periode),
                'detail' => $this->detailPeriode($tanggal, $periode),
                'total' => (int) $penjualanPerPeriode->get($kunci, 0),
            ];
        });
    }

    /** @return array{Carbon, Carbon} */
    private function rentangPeriode(string $periode, int $bulan, int $tahun): array
    {
        $awal = match ($periode) {
            'harian' => Carbon::create($tahun, $bulan, 1)->startOfDay(),
            'mingguan' => Carbon::create($tahun, $bulan, 1)->startOfWeek(Carbon::MONDAY),
            'bulanan' => Carbon::create($tahun, 1, 1)->startOfYear(),
            'tahunan' => Carbon::create($tahun - 4, 1, 1)->startOfYear(),
        };

        $akhir = match ($periode) {
            'harian', 'mingguan' => Carbon::create($tahun, $bulan, 1)->endOfMonth(),
            'bulanan' => Carbon::create($tahun, 12, 1)->endOfMonth(),
            'tahunan' => Carbon::create($tahun, 12, 1)->endOfYear(),
        };

        return [$awal, $akhir];
    }

    private function daftarPeriode(string $periode, Carbon $awal, Carbon $akhir): Collection
    {
        $daftar = collect();
        $titik = $awal->copy();

        while ($titik->lte($akhir)) {
            $daftar->push($titik->copy());

            $titik = match ($periode) {
                'harian' => $titik->addDay(),
                'mingguan' => $titik->addWeek(),
                'bulanan' => $titik->addMonth(),
                'tahunan' => $titik->addYear(),
            };
        }

        return $daftar;
    }

    private function kunciPeriode(Carbon $tanggal, string $periode): string
    {
        return match ($periode) {
            'harian' => $tanggal->format('Y-m-d'),
            'mingguan' => $tanggal->isoWeekYear().'-'.str_pad((string) $tanggal->isoWeek(), 2, '0', STR_PAD_LEFT),
            'bulanan' => $tanggal->format('Y-m'),
            'tahunan' => $tanggal->format('Y'),
        };
    }

    private function labelPeriode(Carbon $tanggal, string $periode): string
    {
        return match ($periode) {
            'harian', 'mingguan' => $tanggal->translatedFormat('d M'),
            'bulanan' => $tanggal->translatedFormat('M Y'),
            'tahunan' => $tanggal->format('Y'),
        };
    }

    private function detailPeriode(Carbon $tanggal, string $periode): string
    {
        return match ($periode) {
            'harian' => $tanggal->translatedFormat('l, d F Y'),
            'mingguan' => 'Minggu '.$tanggal->isoWeek().' · '.$tanggal->translatedFormat('d M').' - '.$tanggal->copy()->endOfWeek(Carbon::MONDAY)->translatedFormat('d M Y'),
            'bulanan' => $tanggal->translatedFormat('F Y'),
            'tahunan' => $tanggal->format('Y'),
        };
    }
}
