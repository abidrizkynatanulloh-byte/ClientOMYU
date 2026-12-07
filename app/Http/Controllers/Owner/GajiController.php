<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\GajiKaryawan;
use App\Models\LogAktivitas;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GajiController extends Controller
{
    public function index(Request $request): View
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        $daftarGaji = GajiKaryawan::with('pencatat')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $gajiTerpilih = $daftarGaji->first(fn (GajiKaryawan $gaji): bool => $gaji->bulan === $bulan && $gaji->tahun === $tahun);

        return view('panel.admin.keuangan.gaji', compact(
            'daftarGaji',
            'gajiTerpilih',
            'bulan',
            'tahun'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2024', 'max:'.(now()->year + 1)],
            'jumlah' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $namaPeriode = Carbon::create($data['tahun'], $data['bulan'], 1)->translatedFormat('F Y');
        $gaji = GajiKaryawan::withTrashed()->firstOrNew([
            'bulan' => $data['bulan'],
            'tahun' => $data['tahun'],
        ]);

        $gaji->fill([
            'jumlah' => $data['jumlah'],
            'keterangan' => $data['keterangan'] ?: 'Gaji karyawan '.$namaPeriode,
            'dicatat_oleh' => auth()->id(),
        ]);

        if ($gaji->trashed()) {
            $gaji->restore();
        } else {
            $gaji->save();
        }

        LogAktivitas::create([
            'pengguna_id' => auth()->id(),
            'aksi' => 'gaji_karyawan_input',
            'tipe_objek' => 'gaji_karyawan',
            'id_objek' => $gaji->id,
            'deskripsi' => 'Admin '.auth()->user()->nama.' mencatat gaji karyawan '.$namaPeriode.' sebesar Rp '.number_format($gaji->jumlah, 0, ',', '.'),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('panel.admin.keuangan.gaji', [
            'bulan' => $gaji->bulan,
            'tahun' => $gaji->tahun,
        ])->with('sukses', "Gaji karyawan {$namaPeriode} sebesar Rp ".number_format($gaji->jumlah, 0, ',', '.').' berhasil dicatat.');
    }

    public function destroy(GajiKaryawan $gajiKaryawan): RedirectResponse
    {
        $namaPeriode = Carbon::create($gajiKaryawan->tahun, $gajiKaryawan->bulan, 1)->translatedFormat('F Y');
        $gajiKaryawan->delete(); // Soft delete agar riwayat gaji tetap tersimpan di database.

        return back()->with('sukses', "Catatan gaji karyawan {$namaPeriode} berhasil dihapus dari daftar. Data tetap tersimpan di database.");
    }
}
