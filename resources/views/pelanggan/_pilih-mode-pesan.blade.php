@php
    $modeTerpilih = in_array($modeAwal ?? 'reguler', ['reguler', 'mix'], true) ? $modeAwal : 'reguler';
@endphp
<div class="mode-pesan-container" onclick="event.stopPropagation();">
    <span class="mode-pesan-title">Cara pesan</span>
    <div class="mode-pesan-pilihan">
        <label class="mode-pesan-option">
            <input type="radio"
                   name="mode_pesan"
                   value="reguler"
                   @checked($modeTerpilih === 'reguler')
                   onchange="window.terapkanModePesan(this)">
            <span>Reguler</span>
        </label>
        <label class="mode-pesan-option">
            <input type="radio"
                   name="mode_pesan"
                   value="mix"
                   @checked($modeTerpilih === 'mix')
                   onchange="window.terapkanModePesan(this)">
            <span>Mix 2–3 buah</span>
        </label>
    </div>
</div>
