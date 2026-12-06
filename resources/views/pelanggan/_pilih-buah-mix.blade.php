@php
    $aturanHarga = 'Harga = buah termahal + Rp '.number_format($biayaMix, 0, ',', '.');
    $aturanPorsi = 'Porsi buah dibagi rata (2 buah = ½ + ½ dari 1 cup, 3 buah = ⅓ tiap buah)';
@endphp
<div class="mix-buah-picker"
     data-min-buah="2"
     data-max-buah="3"
     data-biaya-mix="{{ $biayaMix }}"
     data-harga-target="{{ $hargaTarget }}"
     onclick="event.stopPropagation();">
    <div class="mix-buah-header">
        <span class="mix-buah-title">Pilih buah (2–3)</span>
        <span class="mix-buah-status" aria-live="polite">Dipilih: 0/3</span>
    </div>

    @if($buahList->isEmpty())
        <p class="mix-buah-kosong">Buah untuk pilihan ini belum disiapkan di panel admin.</p>
    @else
        <div class="mix-buah-list">
            @foreach($buahList as $buah)
                @php
                    $habis = (int) $buah['stok'] <= 0;
                @endphp
                <label class="mix-buah-option {{ $habis ? 'is-habis' : '' }}">
                    <input type="checkbox"
                           class="mix-buah-checkbox"
                           name="buah_ids[]"
                           value="{{ $buah['id'] }}"
                           data-harga="{{ $buah['harga'] }}"
                           data-nama="{{ $buah['nama'] }}"
                           data-stok="{{ $buah['stok'] }}"
                           @disabled($habis)>
                    <span>{{ $buah['nama'] }}</span>
                    @if($habis)
                        <span class="mix-buah-habis">Buah ini sedang habis</span>
                    @else
                        <span class="mix-buah-harga">{{ $buah['harga_format'] }}</span>
                    @endif
                </label>
            @endforeach
        </div>
    @endif

    <div class="mix-buah-error" role="alert" hidden></div>

    <span class="mix-buah-hint">
        <span class="mix-buah-aturan-harga">{{ $aturanHarga }}</span><br>
        <span class="mix-buah-aturan-porsi">{{ $aturanPorsi }}</span>
    </span>
</div>
