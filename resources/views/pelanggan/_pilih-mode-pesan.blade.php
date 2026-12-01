@php
    $modeTerpilih = in_array($modeAwal ?? 'reguler', ['reguler', 'mix'], true) ? $modeAwal : 'reguler';
@endphp
<div class="mode-pesan-container" onclick="event.stopPropagation();">
    <span class="mode-pesan-title">Cara pesan</span>
    <div class="mode-pesan-pilihan">
        <label class="mode-pesan-option {{ $modeTerpilih === 'reguler' ? 'is-selected' : '' }}">
            <input type="radio"
                   name="mode_pesan"
                   value="reguler"
                   @checked($modeTerpilih === 'reguler')
                   onchange="window.terapkanModePesan(this)">
            <span class="mode-pesan-text">
                <strong>Reguler</strong>
                <small>Sesuai resep menu ini</small>
            </span>
        </label>
        <label class="mode-pesan-option {{ $modeTerpilih === 'mix' ? 'is-selected' : '' }}">
            <input type="radio"
                   name="mode_pesan"
                   value="mix"
                   @checked($modeTerpilih === 'mix')
                   onchange="window.terapkanModePesan(this)">
            <span class="mode-pesan-text">
                <strong>Mix 2–3 buah</strong>
                <small>Campur 2–3 buah pilihan</small>
            </span>
        </label>
    </div>
</div>
