<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BahanController extends Controller
{
    public function index(Request $request)
    {
        $query = Bahan::query();

        // Filter pencarian nama bahan
        if ($request->filled('cari')) {
            $query->where('nama', 'like', "%{$request->cari}%");
        }

        // Filter jenis bahan (buah, bahan_lain, kemasan)
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->jenis);
        }

        // Filter status stok (kritis / aman)
        if ($request->status === 'kritis') {
            $query->whereRaw('stok <= batas_minimum');
        } elseif ($request->status === 'aman') {
            $query->whereRaw('stok > batas_minimum');
        }

        // Hitung Ringkasan Aset Persediaan (Bab 6 Buku Panduan)
        $semuaBahan = Bahan::where('aktif', 1)->get();
        $totalJenisBahan = $semuaBahan->count();
        $totalNilaiPersediaan = Bahan::totalNilaiPersediaan();
        $jumlahBahanKritis = $semuaBahan->filter(fn ($b) => $b->is_kritis)->count();

        $daftarBahan = $query->orderBy('nama')->paginate(15)->withQueryString();

        return view('panel.admin.bahan.index', compact(
            'daftarBahan',
            'totalJenisBahan',
            'totalNilaiPersediaan',
            'jumlahBahanKritis'
        ));
    }

    public function create()
    {
        return view('panel.admin.bahan.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                // Abaikan bahan yang sudah dihapus (soft delete) supaya nama
                // bisa dipakai lagi, tetapi riwayat transaksi lama tetap utuh.
                Rule::unique('bahan', 'nama')->whereNull('deleted_at'),
            ],
            'jenis' => ['required', 'in:buah,bahan_lain,kemasan'],
            'satuan_dasar' => ['required', 'in:g,ml,pcs'],
            'satuan_beli' => ['required', 'string', 'max:20'],
            'konversi' => ['required', 'numeric', 'min:1'],
            'rendemen_standar' => ['required', 'numeric', 'min:1', 'max:100'],
            'batas_minimum' => ['required', 'numeric', 'min:0'],
            'stok_awal' => ['nullable', 'numeric', 'min:0'],
            'harga_beli' => ['nullable', 'numeric', 'min:0'],
        ], [
            'nama.unique' => 'Nama bahan sudah terdaftar. Gunakan nama lain.',
            'harga_beli.numeric' => 'Biaya beli harus berupa angka.',
            'harga_beli.min' => 'Biaya beli tidak boleh negatif.',
        ]);

        $konversi = max(1.0, (float) $data['konversi']);
        $rendemen = max(1.0, min(100.0, (float) $data['rendemen_standar'])) / 100;
        $stokFisik = (float) ($data['stok_awal'] ?? 0);
        $hargaBeli = (float) ($data['harga_beli'] ?? 0);

        Bahan::create([
            'nama' => $data['nama'],
            'jenis' => $data['jenis'],
            'satuan_dasar' => $data['satuan_dasar'],
            'satuan_beli' => $data['satuan_beli'],
            'konversi' => $data['konversi'],
            'rendemen_standar' => $data['rendemen_standar'],
            'batas_minimum' => $data['batas_minimum'],
            'stok' => Bahan::konversiRendemen($stokFisik, (float) $data['rendemen_standar']),
            'biaya_rata_rata' => $hargaBeli / ($konversi * $rendemen),
            'aktif' => 1,
        ]);

        return redirect()->route('panel.admin.bahan.index')
            ->with('sukses', "Bahan {$data['nama']} berhasil didaftarkan ke sistem!");
    }

    public function edit($id)
    {
        $bahan = Bahan::findOrFail($id);

        return view('panel.admin.bahan.edit', compact('bahan'));
    }

    public function update(Request $request, $id)
    {
        $bahan = Bahan::findOrFail($id);

        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bahan', 'nama')->ignore($bahan->id)->whereNull('deleted_at'),
            ],
            'jenis' => ['required', 'in:buah,bahan_lain,kemasan'],
            'satuan_dasar' => ['required', 'in:g,ml,pcs'],
            'satuan_beli' => ['required', 'string', 'max:20'],
            'konversi' => ['required', 'numeric', 'min:1'],
            'rendemen_standar' => ['required', 'numeric', 'min:1', 'max:100'],
            'batas_minimum' => ['required', 'numeric', 'min:0'],
            'aktif' => ['required', 'boolean'],
            'harga_beli' => ['nullable', 'numeric', 'min:0'],
        ], [
            'nama.unique' => 'Nama bahan sudah terdaftar. Gunakan nama lain.',
            'harga_beli.numeric' => 'Biaya beli harus berupa angka.',
            'harga_beli.min' => 'Biaya beli tidak boleh negatif.',
        ]);

        if (array_key_exists('harga_beli', $data)) {
            $konversi = max(1.0, (float) $data['konversi']);
            $rendemen = max(1.0, min(100.0, (float) $data['rendemen_standar'])) / 100;
            $data['biaya_rata_rata'] = ((float) ($data['harga_beli'] ?? 0)) / ($konversi * $rendemen);
        }

        unset($data['harga_beli']);

        $bahan->update($data);

        return redirect()->route('panel.admin.bahan.index')
            ->with('sukses', "Data bahan {$bahan->nama} berhasil diperbarui!");
    }

    public function toggleStatus(int $id)
    {
        $bahan = Bahan::findOrFail($id);
        $bahan->aktif = ! $bahan->aktif;
        $bahan->save();

        $statusTeks = $bahan->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('sukses', "Bahan {$bahan->nama} berhasil {$statusTeks}.");
    }

    public function destroy($id)
    {
        $bahan = Bahan::findOrFail($id);
        $bahan->delete(); // Soft delete agar riwayat transaksi masa lalu tidak rusak

        return redirect()->route('panel.admin.bahan.index')
            ->with('sukses', "Bahan {$bahan->nama} berhasil dihapus dari daftar. Riwayat transaksinya tetap disimpan.");
    }
}
