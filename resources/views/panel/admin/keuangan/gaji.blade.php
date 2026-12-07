@extends('layouts.admin')

@section('title', 'Input Gaji Karyawan')
@section('page_title', 'Gaji Karyawan')
@section('badge', 'O-05')
@section('page_subtitle', 'Catat total gaji karyawan per bulan. Nominalnya menjadi beban usaha dan kas keluar pada periode yang dipilih.')

@section('header_actions')
    <a href="{{ route('panel.admin.keuangan.laba_rugi') }}" class="btn-press inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
        <i class="fa-solid fa-file-invoice-dollar text-xs"></i>
        <span>Laporan Laba Rugi</span>
    </a>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Form Input Gaji -->
    <div class="glass-card rounded-3xl p-5 anim-fade-up delay-1">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-2xl bg-brand-50 text-brand-800 flex items-center justify-center font-bold text-base shrink-0">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-slate-900">{{ $gajiTerpilih ? 'Ubah Gaji' : 'Catat Gaji' }} Per Bulan</h3>
                <p class="text-xs text-slate-400">Hanya admin yang bisa menginput, mengubah, dan menghapus catatan gaji.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('panel.admin.keuangan.gaji.store') }}" class="space-y-4"
              data-confirm="{{ $gajiTerpilih ? 'Perbarui catatan gaji ini?' : 'Simpan catatan gaji ini?' }}"
              data-confirm-title="Simpan Gaji?"
              data-confirm-btn="Ya, Simpan"
              data-confirm-type="success">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="gajiBulan" class="block text-xs font-bold text-slate-700 mb-1.5">Bulan <span class="text-rose-500">*</span></label>
                    <select id="gajiBulan" name="bulan" class="w-full px-3 py-2.5 rounded-xl border @error('bulan') border-rose-300 bg-rose-50/30 @else border-slate-200 bg-slate-50/40 @enderror text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-400 transition-all">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" {{ (int) old('bulan', $bulan) === $m ? 'selected' : '' }}>{{ Carbon\Carbon::create($tahun, $m, 1)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                    @error('bulan')
                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="gajiTahun" class="block text-xs font-bold text-slate-700 mb-1.5">Tahun <span class="text-rose-500">*</span></label>
                    <select id="gajiTahun" name="tahun" class="w-full px-3 py-2.5 rounded-xl border @error('tahun') border-rose-300 bg-rose-50/30 @else border-slate-200 bg-slate-50/40 @enderror text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-400 transition-all">
                        @for($y = Carbon\Carbon::now()->year + 1; $y >= 2024; $y--)
                            <option value="{{ $y }}" {{ (int) old('tahun', $tahun) === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    @error('tahun')
                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="gajiJumlah" class="block text-xs font-bold text-slate-700 mb-1.5">Total Gaji (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" id="gajiJumlah" name="jumlah" min="0" step="1"
                           value="{{ old('jumlah', $gajiTerpilih?->jumlah) }}"
                           placeholder="Contoh: 3500000"
                           class="w-full px-3 py-2.5 rounded-xl border @error('jumlah') border-rose-300 bg-rose-50/30 @else border-slate-200 bg-slate-50/40 @enderror text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-400 transition-all"
                           required>
                    @error('jumlah')
                        <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="gajiKeterangan" class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan <span class="text-slate-400 font-normal">(opsional)</span></label>
                <input type="text" id="gajiKeterangan" name="keterangan" maxlength="255"
                       value="{{ old('keterangan', $gajiTerpilih?->keterangan) }}"
                       placeholder="Contoh: Gaji 3 karyawan periode Januari"
                       class="w-full px-3 py-2.5 rounded-xl border @error('keterangan') border-rose-300 bg-rose-50/30 @else border-slate-200 bg-slate-50/40 @enderror text-xs sm:text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-400 transition-all">
                @error('keterangan')
                    <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn-press px-5 py-2.5 rounded-xl bg-brand-400 hover:bg-brand-500 text-brand-950 font-extrabold text-xs shadow-xs flex items-center gap-1.5">
                <i class="fa-solid fa-floppy-disk text-xs"></i>
                <span>Simpan Gaji</span>
            </button>
        </form>
    </div>

    <!-- Riwayat Gaji -->
    <div class="glass-card rounded-3xl p-5 anim-fade-up delay-3">
        <div class="flex items-center justify-between gap-3 mb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Riwayat Gaji Karyawan</h3>
                <p class="text-xs text-slate-400">Satu catatan untuk setiap bulan; menginput bulan yang sama akan memperbarui nominal.</p>
            </div>
            <span class="text-xs font-extrabold text-brand-800">Total tercatat: {{ $daftarGaji->count() }} periode</span>
        </div>

        @if($daftarGaji->isEmpty())
            <p class="text-xs text-slate-400 italic py-4">Belum ada gaji yang dicatat.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm admin-table">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-slate-400 border-b border-slate-100">
                            <th class="py-2.5 px-2">Periode</th>
                            <th class="py-2.5 px-2">Keterangan</th>
                            <th class="py-2.5 px-2 text-right">Nominal</th>
                            <th class="py-2.5 px-2">Dicatat Oleh</th>
                            <th class="py-2.5 px-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daftarGaji as $gaji)
                            <tr class="border-b border-slate-50">
                                <td class="py-2.5 px-2 font-bold text-slate-800">
                                    {{ Carbon\Carbon::create($gaji->tahun, $gaji->bulan, 1)->translatedFormat('F Y') }}
                                </td>
                                <td class="py-2.5 px-2 text-slate-600">{{ $gaji->keterangan }}</td>
                                <td class="py-2.5 px-2 text-right font-extrabold text-rose-600">Rp {{ number_format($gaji->jumlah, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-2 text-slate-600">{{ $gaji->pencatat?->nama ?? 'Sistem' }}</td>
                                <td class="py-2.5 px-2 text-right">
                                    <form method="POST" action="{{ route('panel.admin.keuangan.gaji.destroy', $gaji) }}"
                                          data-confirm="Hapus catatan gaji periode ini dari daftar? Data tetap tersimpan di database, tetapi beban/kas keluar periode ini tidak dihitung."
                                          data-confirm-title="Hapus Gaji?"
                                          data-confirm-btn="Ya, Hapus"
                                          data-confirm-type="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px]">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection
