@pushOnce('styles')
<style>
    .rincian-bahan { display: grid; gap: 4px; margin-top: 6px; font-size: 11px; color: #475569; line-height: 1.45; }
    .rincian-bahan strong { color: #334155; font-weight: 900; }
    .rincian-mix { background: #f0fdf4; border: 1px solid #dcfce7; border-radius: 8px; padding: 5px 7px; color: #166534; }
    .rincian-bahan-list { padding: 0 2px; }
</style>
@endpushOnce

@php
    $formatTakaran = function (float $angka): string {
        return rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
    };
    $dasar = $rincian['dasar'] ?? [];
    $mix = $rincian['mix'] ?? [];
    $semua = array_merge($dasar, $mix);
    $jumlah = max(1, (int) ($jumlah ?? 1));
    $teksBahan = collect($semua)
        ->map(fn (array $baris): string => $formatTakaran($baris['takaran'] * $jumlah).' '.$baris['satuan'].' '.$baris['nama'])
        ->implode(' · ');
    $teksMix = collect($mix)
        ->map(fn (array $baris): string => $baris['nama'].' '.$formatTakaran($baris['takaran'] * $jumlah).' '.$baris['satuan'])
        ->implode(' + ');
@endphp

@if($semua !== [])
    <div class="rincian-bahan">
        @if($mix !== [])
            <div class="rincian-mix"><strong>Mix buah:</strong> {{ $teksMix }}</div>
        @endif
        <div class="rincian-bahan-list">
            <strong>Bahan{{ $jumlah > 1 ? ' '.$jumlah.' cup' : '' }}:</strong> {{ $teksBahan }}
        </div>
    </div>
@endif
