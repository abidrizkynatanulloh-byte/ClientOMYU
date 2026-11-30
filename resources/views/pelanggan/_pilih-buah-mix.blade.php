@php
    $mode = $mode ?? 'mix';
    $modeTunggal = $mode === 'tunggal';
    $minBuah = $modeTunggal ? 1 : 2;
    $maxBuah = $modeTunggal ? 1 : 3;
    $labelBuah = $modeTunggal ? 'Pilih buah (1)' : 'Pilih buah (2–3)';
    $aturanHarga = $modeTunggal
        ? 'Harga = buah terpilih'
        : 'Harga = buah termahal + Rp '.number_format($biayaMix, 0, ',', '.');
    $aturanPorsi = $modeTunggal
        ? 'Takaran buah utuh (1 cup penuh)'
        : 'Porsi buah dibagi rata (2 buah = ½ + ½ dari 1 cup, 3 buah = ⅓ tiap buah)';
@endphp
<div class="mix-buah-picker"
     data-mode="{{ $mode }}"
     data-min-buah="{{ $minBuah }}"
     data-max-buah="{{ $maxBuah }}"
     data-biaya-mix="{{ $biayaMix }}"
     data-biaya-aktif="{{ $modeTunggal ? 0 : $biayaMix }}"
     data-harga-target="{{ $hargaTarget }}"
     onclick="event.stopPropagation();">
    <span class="mix-buah-title">{{ $labelBuah }}</span>

    @if($buahList->isEmpty())
        <p class="mix-buah-kosong">Buah untuk pilihan ini belum disiapkan di panel admin.</p>
    @else
        <div class="mix-buah-list">
            @foreach($buahList as $buah)
                <label class="mix-buah-option">
                    <input type="checkbox"
                           class="mix-buah-checkbox"
                           name="buah_ids[]"
                           value="{{ $buah['id'] }}"
                           data-harga="{{ $buah['harga'] }}"
                           data-nama="{{ $buah['nama'] }}">
                    <span>{{ $buah['nama'] }}</span>
                    <span class="mix-buah-harga">{{ $buah['harga_format'] }}</span>
                </label>
            @endforeach
        </div>
    @endif

    <span class="mix-buah-hint">
        <span class="mix-buah-aturan-harga">{{ $aturanHarga }}</span><br>
        <span class="mix-buah-aturan-porsi">{{ $aturanPorsi }}</span>
    </span>
</div>
