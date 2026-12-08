<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pesanan - OMYU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700;800;900&family=Nunito:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/pelanggan.css') }}?v={{ filemtime(public_path('css/pelanggan.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pelanggan-anim.css') }}?v={{ filemtime(public_path('css/pelanggan-anim.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pelanggan-web3d.css') }}?v={{ filemtime(public_path('css/pelanggan-web3d.css')) }}">
    <style>
        /* Scoped styling khusus Data Pemesan & Catatan: netral, kontras tinggi, nyaman dibaca */
        .buyer-details-card .section-header {
            color: #F8FAFC !important;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.18);
        }
        .buyer-details-card .section-header .web-icon {
            color: #4ADE80;
            flex-shrink: 0;
        }
        .buyer-alert {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.5;
            margin-bottom: 16px;
        }
        .buyer-alert--logged {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(52, 211, 153, 0.30);
            color: #A7F3D0;
        }
        .buyer-alert--guest {
            background: rgba(30, 41, 59, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.28);
            color: #CBD5E1;
        }
        .buyer-alert--guest a {
            color: #60A5FA;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 3px;
        }
        .buyer-alert--guest a:hover {
            color: #93C5FD;
        }
        .buyer-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-bottom: 15px;
        }
        .buyer-field:last-child {
            margin-bottom: 0;
        }
        .buyer-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.03em;
            color: #E2E8F0;
        }
        .buyer-label .is-required {
            color: #4ADE80;
            margin-left: 3px;
        }
        .buyer-label .is-optional {
            font-size: 11px;
            font-weight: 500;
            color: #94A3B8;
            letter-spacing: 0;
        }
        .buyer-control {
            width: 100%;
            background: #0F172A !important;
            color: #F8FAFC !important;
            border: 1.5px solid #334155 !important;
            border-radius: 10px !important;
            padding: 11px 14px !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 1.5 !important;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
        }
        .buyer-control::placeholder {
            color: #64748B !important;
            opacity: 1;
        }
        .buyer-control:hover:not([readonly]) {
            border-color: #475569 !important;
        }
        .buyer-control:focus:not([readonly]) {
            background: #0B1220 !important;
            border-color: #22C55E !important;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.20) !important;
        }
        .buyer-control[readonly] {
            background: #1E293B !important;
            border-color: #334155 !important;
            color: #CBD5E1 !important;
            cursor: not-allowed;
        }
        textarea.buyer-control {
            min-height: 84px;
            resize: vertical;
        }
        .buyer-control:-webkit-autofill,
        .buyer-control:-webkit-autofill:hover,
        .buyer-control:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #0F172A inset !important;
            -webkit-text-fill-color: #F8FAFC !important;
            caret-color: #F8FAFC;
        }
        .buyer-field-hint {
            font-size: 11.5px;
            font-weight: 500;
            color: #94A3B8;
            margin-top: 1px;
        }

        /* Scoped styling khusus Jadwal Pengambilan di Outlet: netral, kontras tinggi, dropdown terbaca jelas */
        .schedule-card .section-header {
            color: #F8FAFC !important;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.18);
        }
        .schedule-card .section-header .web-icon {
            color: #4ADE80;
            flex-shrink: 0;
        }
        .schedule-card .schedule-box {
            background: #0F172A !important;
            border: 1.5px solid #334155 !important;
            border-radius: 10px !important;
            overflow: hidden;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .schedule-card .schedule-box:hover {
            border-color: #475569 !important;
        }
        .schedule-card .schedule-box:focus-within {
            border-color: #22C55E !important;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.20) !important;
        }
        .schedule-card .schedule-date {
            background: #0F172A !important;
            border-bottom: 1px solid #334155 !important;
            padding: 11px 14px !important;
            transition: background-color 0.2s ease;
        }
        .schedule-card .schedule-time {
            background: #0F172A !important;
            padding: 11px 14px !important;
            transition: background-color 0.2s ease;
        }
        .schedule-card .schedule-date:focus-within,
        .schedule-card .schedule-time:focus-within {
            background: #0B1220 !important;
        }
        .schedule-card .schedule-date input[type="date"] {
            color: #F8FAFC !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            color-scheme: dark;
            cursor: pointer;
        }
        .schedule-card .schedule-date input[type="date"]::-webkit-calendar-picker-indicator {
            cursor: pointer;
            opacity: 0.85;
            transition: opacity 0.15s ease;
        }
        .schedule-card .schedule-date input[type="date"]::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
        }
        .schedule-card .schedule-time select {
            color: #F8FAFC !important;
            background: transparent !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            color-scheme: dark;
            cursor: pointer;
        }
        .schedule-card .schedule-time select option,
        .schedule-card .schedule-time select optgroup {
            background-color: #0F172A !important;
            color: #F8FAFC !important;
            font-weight: 500;
        }
        .schedule-card .schedule-time select option:checked {
            background-color: #1E293B !important;
            color: #4ADE80 !important;
        }

        /* Editor item checkout (ubah varian / mix / jumlah) */
        .item-block {
            border-bottom: 1px solid rgba(148, 163, 184, 0.14);
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .item-block:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .item-preview-varian {
            display: inline-block;
            margin-right: 6px;
            padding: 1px 7px;
            border-radius: 999px;
            background: rgba(74, 222, 128, 0.16);
            color: #4ADE80;
            font-size: 10px;
            font-weight: 800;
        }
        .item-ubah {
            margin: 2px 0 0 46px;
        }
        .item-ubah summary {
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            color: #60A5FA;
            list-style: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .item-ubah summary::-webkit-details-marker {
            display: none;
        }
        .item-ubah summary:hover {
            color: #93C5FD;
        }
        .item-ubah-alert {
            background: rgba(245, 158, 11, 0.16);
            color: #FBBF24;
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 10px;
            font-weight: 800;
        }
        .item-ubah-body {
            margin-top: 10px;
            padding: 12px;
            border-radius: 12px;
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(148, 163, 184, 0.22);
            display: grid;
            gap: 10px;
        }
        .ubah-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #CBD5E1;
        }
        .ubah-field select,
        .ubah-field input[type="number"] {
            background: #0B1220;
            color: #F8FAFC;
            border: 1.5px solid #334155;
            border-radius: 8px;
            padding: 9px 11px;
            font-size: 13px;
            font-weight: 600;
            outline: none;
            max-width: 180px;
        }
        .ubah-field select:focus,
        .ubah-field input[type="number"]:focus {
            border-color: #22C55E;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.18);
        }
        .ubah-field select option {
            background: #0F172A;
            color: #F8FAFC;
        }
        .ubah-static {
            font-size: 12px;
            font-weight: 600;
            color: #CBD5E1;
        }
        .ubah-buah-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .ubah-buah {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid #334155;
            font-size: 11px;
            font-weight: 700;
            color: #E2E8F0;
            cursor: pointer;
        }
        .ubah-buah:has(input:checked) {
            background: rgba(34, 197, 94, 0.18);
            border-color: #22C55E;
            color: #BBF7D0;
        }
        .ubah-buah.is-habis {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .ubah-buah input {
            accent-color: #22C55E;
        }
        .ubah-simpan {
            justify-self: start;
            border: none;
            border-radius: 999px;
            padding: 10px 18px;
            background: linear-gradient(135deg, #22C55E, #15803D);
            color: #FFFFFF;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(22, 101, 52, 0.35);
        }
        .ubah-simpan:hover {
            filter: brightness(1.08);
        }
    </style>
</head>
<body>

    @include('pelanggan._web3d-shell')

    <div class="top-scroll-shield"></div>

    <!-- Floating Capsule Topbar -->
    <div class="topbar-wrapper">
        <header class="fixed-topbar">
            <!-- Logo OMYU -->
            <a href="/" class="brand-container">
                <img src="{{ asset('images/logo_omyu.png') }}" alt="OMYU" class="brand-logo-img">
                <span class="brand-text">MYU</span>
            </a>

            <nav class="nav-center">
                <a href="/" class="nav-item">
                    Beranda
                </a>
                <a href="{{ route('pelanggan.katalog') }}" class="nav-item">
                    Menu
                </a>
                <a href="{{ url('/#tentang-kami') }}" class="nav-item">
                    Tentang Kami
                </a>
                <a href="{{ url('/#kontak') }}" class="nav-item">
                    Kontak
                </a>
                <a href="{{ route('pelanggan.lacak') }}" class="nav-item {{ request()->routeIs('pelanggan.lacak') ? 'active' : '' }}">
                    Lacak Pesanan
                </a>
            </nav>

            <div class="nav-right">
                <a href="{{ route('pelanggan.keranjang') }}" class="icon-circle-btn" title="Keranjang Belanja">
                    <svg class="web-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="cart-red-badge">
                        {{ count(session('keranjang', [])) }}
                    </span>
                </a>
            </div>
        </header>
    </div>

    <main class="checkout-wrapper">
        <form method="POST" action="{{ route('pelanggan.checkout.proses') }}" class="checkout-grid">
            @csrf
            <input type="hidden" name="mode_checkout" value="{{ $modeCheckout ?? 'keranjang' }}">
            @if(($modeCheckout ?? 'keranjang') === 'keranjang')
                <input type="hidden" name="dari_keranjang" value="1">
                @foreach($keranjang as $kunci => $item)
                    <input type="hidden" name="pilih[]" value="{{ $kunci }}">
                @endforeach
            @endif

            <!-- Left: Items, Schedule & Buyer Data -->
            <div>
                <!-- Previews -->
                <div class="section-card">
                    <div class="section-header">
                        <svg class="web-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6l-2 14H8L6 6h12z"></path>
                            <line x1="4" y1="6" x2="20" y2="6"></line>
                            <line x1="10" y1="2" x2="14" y2="6"></line>
                        </svg>
                        Ringkasan Menu Dipesan
                    </div>
                    @foreach($keranjang as $kunci => $item)
                        @php
                            $imgUrl = $item['gambar_url'] ?? asset('images/logo_omyu.png');
                            $produkItem = $produkCheckout[$item['produk_id']] ?? null;
                            $daftarVarianItem = $produkItem?->varian ?? collect();
                            $idFormUbah = 'ubah-item-'.$loop->index;
                            $mixTerpilih = collect($item['detail_mix'] ?? [])
                                ->pluck('produk_id')
                                ->map(fn ($id) => (int) $id)
                                ->all();
                            $catatanTampil = $item['catatan'] ?? '';
                        @endphp
                        <div class="item-block"
                             data-mix="{{ $produkItem?->mix_dinamis ? '1' : '0' }}"
                             data-biaya-mix="{{ $biayaMix ?? 0 }}"
                             data-harga-base="{{ (int) ($produkItem?->harga ?? $item['harga']) }}">
                            <div class="item-preview-row">
                                <div class="item-thumb-sm">
                                    <img src="{{ $imgUrl }}" alt="{{ $item['nama_produk'] }}">
                                </div>
                                <div class="item-preview-info">
                                    <div class="item-preview-name">{{ $item['nama_produk'] }} (x{{ $item['qty'] }})</div>
                                    <div class="item-preview-sub">
                                        @if(!empty($item['nama_varian']))
                                            <span class="item-preview-varian">{{ $item['nama_varian'] }}</span>
                                        @endif
                                        {{ $catatanTampil ?: 'Tanpa catatan khusus' }}
                                    </div>
                                </div>
                                <div class="item-preview-price"
                                     data-harga-satuan="{{ (int) $item['harga'] }}"
                                     data-subtotal="{{ (int) $item['harga'] * (int) $item['qty'] }}">
                                    Rp {{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}
                                </div>
                            </div>

                            <details class="item-ubah"
                                     @if(!empty($item['perlu_mix']) || $daftarVarianItem->count() > 1) open @endif>
                                <summary>
                                    <span>Ubah varian / mix / jumlah</span>
                                    @if(!empty($item['perlu_mix']))
                                        <span class="item-ubah-alert">Pilih buah dulu</span>
                                    @endif
                                </summary>
                                <div class="item-ubah-body">
                                    @if($daftarVarianItem->count() > 1 && ! $produkItem?->mix_dinamis)
                                        <label class="ubah-field">
                                            <span>Varian</span>
                                            <select name="varian_id" form="{{ $idFormUbah }}">
                                                @foreach($daftarVarianItem as $varian)
                                                    <option value="{{ $varian->id }}"
                                                            data-harga="{{ $varian->harga > 0 ? (int) $varian->harga : (int) $produkItem->harga }}"
                                                            @selected((int) ($item['varian_id'] ?? 0) === (int) $varian->id)>
                                                        {{ $varian->nama }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </label>
                                    @elseif($daftarVarianItem->count() === 1 && ! $produkItem?->mix_dinamis)
                                        <div class="ubah-static">Varian: {{ $daftarVarianItem->first()->nama }}</div>
                                    @endif

                                    @if($produkItem?->mix_dinamis)
                                        <div class="ubah-field">
                                            <span>Pilih buah (2–3)</span>
                                            <div class="ubah-buah-list">
                                                @foreach($daftarBuahMix ?? collect() as $buah)
                                                    @php
                                                        $dipilih = in_array((int) $buah['id'], $mixTerpilih, true);
                                                        $habis = (int) $buah['stok'] <= 0 && ! $dipilih;
                                                    @endphp
                                                    <label class="ubah-buah {{ $habis ? 'is-habis' : '' }}">
                                                        <input type="checkbox"
                                                               name="buah_ids[]"
                                                               value="{{ $buah['id'] }}"
                                                               form="{{ $idFormUbah }}"
                                                               data-harga="{{ (int) $buah['harga'] }}"
                                                               @checked($dipilih)
                                                               @disabled($habis)>
                                                        <span>{{ $buah['nama'] }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <label class="ubah-field">
                                        <span>Jumlah</span>
                                        <input type="number" name="qty" value="{{ (int) $item['qty'] }}" min="1"
                                               max="{{ (int) ($produkItem?->stok ?? $item['qty']) }}"
                                               form="{{ $idFormUbah }}" inputmode="numeric">
                                    </label>

                                    <button type="submit" form="{{ $idFormUbah }}" class="ubah-simpan">
                                        Simpan perubahan
                                    </button>
                                </div>
                            </details>
                        </div>
                    @endforeach
                </div>

                <!-- Schedule -->
                <div class="section-card schedule-card">
                    <div class="section-header">
                        <svg class="web-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Jadwal Pengambilan di Outlet
                    </div>
                    <div class="schedule-box">
                        <div class="schedule-date">
                            <input type="date" name="tanggal_ambil" value="{{ old('tanggal_ambil', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required aria-label="Tanggal pengambilan">
                        </div>
                        <div class="schedule-time">
                            <select name="jam_ambil" required aria-label="Jam pengambilan">
                                @php $jamTerpilih = old('jam_ambil', '15.30-16.00 WIB'); @endphp
                                <option value="15.30-16.00 WIB" @selected($jamTerpilih === '15.30-16.00 WIB')>15.30 - 16.00 WIB</option>
                                <option value="10.00-11.00 WIB" @selected($jamTerpilih === '10.00-11.00 WIB')>10.00 - 11.00 WIB</option>
                                <option value="11.00-12.00 WIB" @selected($jamTerpilih === '11.00-12.00 WIB')>11.00 - 12.00 WIB</option>
                                <option value="13.00-14.00 WIB" @selected($jamTerpilih === '13.00-14.00 WIB')>13.00 - 14.00 WIB</option>
                                <option value="14.00-15.00 WIB" @selected($jamTerpilih === '14.00-15.00 WIB')>14.00 - 15.00 WIB</option>
                                <option value="16.00-17.00 WIB" @selected($jamTerpilih === '16.00-17.00 WIB')>16.00 - 17.00 WIB</option>
                                <option value="17.00-18.00 WIB" @selected($jamTerpilih === '17.00-18.00 WIB')>17.00 - 18.00 WIB</option>
                                <option value="18.30-19.30 WIB" @selected($jamTerpilih === '18.30-19.30 WIB')>18.30 - 19.30 WIB</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Buyer Details -->
                <div class="section-card buyer-details-card">
                    <div class="section-header">
                        <svg class="web-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                        </svg>
                        Data Pemesan &amp; Catatan
                    </div>
                    @if($pelanggan)
                        <div class="buyer-alert buyer-alert--logged">
                            Login sebagai <strong>{{ $pelanggan->nama }}</strong> ({{ $pelanggan->telepon }}). Pesanan akan tersimpan ke akunmu.
                        </div>
                        <div class="buyer-field">
                            <label class="buyer-label" for="checkoutNamaPelanggan">Nama Anda</label>
                            <input id="checkoutNamaPelanggan" class="buyer-control" type="text" value="{{ $pelanggan->nama }}" readonly>
                        </div>
                        <div class="buyer-field">
                            <label class="buyer-label" for="checkoutWaPelanggan">Nomor WhatsApp</label>
                            <input id="checkoutWaPelanggan" class="buyer-control" type="text" value="{{ $pelanggan->telepon }}" readonly>
                            <div class="buyer-field-hint">Nomor HP mengikuti akun login.</div>
                        </div>
                    @else
                        <div class="buyer-alert buyer-alert--guest">
                            Bisa pesan tanpa login. Pesanan akan tersimpan di perangkat ini. <a href="{{ route('pelanggan.login') }}">Login</a> jika ingin riwayat tersimpan ke akun.
                        </div>
                        <div class="buyer-field">
                            <label class="buyer-label" for="checkoutNamaPembeli">
                                <span>Nama Anda <span class="is-required" aria-hidden="true">*</span></span>
                            </label>
                            <input id="checkoutNamaPembeli" class="buyer-control" type="text" name="nama_pembeli" value="{{ old('nama_pembeli') }}" placeholder="Masukkan nama pemesan..." maxlength="100" autocomplete="name" required>
                        </div>
                        <div class="buyer-field">
                            <label class="buyer-label" for="checkoutWaPembeli">
                                <span>Nomor WhatsApp <span class="is-required" aria-hidden="true">*</span></span>
                            </label>
                            <input id="checkoutWaPembeli" class="buyer-control" type="text" name="telepon_pembeli" value="{{ old('telepon_pembeli') }}" placeholder="Contoh: 085888333445" maxlength="20" inputmode="numeric" autocomplete="tel" required>
                        </div>
                    @endif
                    <div class="buyer-field">
                        <label class="buyer-label" for="checkoutCatatan">
                            <span>Catatan</span>
                            <span class="is-optional">Opsional</span>
                        </label>
                        <textarea id="checkoutCatatan" class="buyer-control" name="catatan" rows="3" placeholder="Contoh: Es sedikit, jangan terlalu manis...">{{ old('catatan') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right: Payment & Summary -->
            <div>
                <div class="sidebar-box">
                    <div class="section-header" style="margin-bottom:14px;">
                        <svg class="web-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                            <line x1="1" y1="10" x2="23" y2="10"></line>
                        </svg>
                        Metode Pembayaran
                    </div>

                    @if($errors->any())
                        <div style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:10px 12px;border-radius:12px;font-size:12px;font-weight:700;margin-bottom:12px;">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <!-- QRIS -->
                    <label class="payment-option" style="cursor: pointer; display:block;">
                        <input type="radio" name="metode_bayar" value="qris" required style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;">
                        <div class="payment-card">
                            <div class="payment-left">
                                <div class="custom-radio"><div class="radio-dot"></div></div>
                                <div class="payment-info">
                                    <div class="name">QRIS Instan</div>
                                    <div class="sub">Dana, GoPay, OVO, ShopeePay</div>
                                </div>
                            </div>
                            <div style="color: #475569;">
                                <svg class="web-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                                    <line x1="12" y1="18" x2="12.01" y2="18"></line>
                                </svg>
                            </div>
                        </div>
                    </label>

                    <!-- Transfer Bank -->
                    <label class="payment-option" style="cursor: pointer; display:block;">
                        <input type="radio" name="metode_bayar" value="transfer" required style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;">
                        <div class="payment-card">
                            <div class="payment-left">
                                <div class="custom-radio"><div class="radio-dot"></div></div>
                                <div class="payment-info">
                                    <div class="name">Transfer Bank</div>
                                    <div class="sub">BCA / Mandiri</div>
                                </div>
                            </div>
                            <div style="color: #475569;">
                                <svg class="web-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                                    <line x1="1" y1="10" x2="23" y2="10"></line>
                                </svg>
                            </div>
                        </div>
                    </label>

                    <!-- Summary -->
                    <div style="margin-top: 24px; border-top: 1px solid #f1f5f9; padding-top: 16px;">
                        <div class="summary-row">
                            <span>Total Item:</span>
                            <span>{{ count($keranjang) }} macam</span>
                        </div>
                        @foreach($keranjang as $item)
                            <div class="summary-row" style="align-items:flex-start; gap:10px;">
                                <span>
                                    {{ $item['nama_produk'] }} (x{{ $item['qty'] }})
                                    @if(!empty($item['harga_berubah']))
                                        <span style="display:block; font-size:10px; color:#f59e0b; font-weight:800; margin-top:2px;">Harga diperbarui</span>
                                    @endif
                                    @if(!empty($item['masalah']))
                                        <span style="display:block; font-size:10px; color:#dc2626; font-weight:800; margin-top:2px;">{{ $item['masalah'] }}</span>
                                    @endif
                                </span>
                                <span>Rp {{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach

                        <div class="summary-total">
                            <span>TOTAL BAYAR:</span>
                            <span id="totalBayar">Rp {{ number_format($totalHarga, 0, ',', '.') }}</span>
                        </div>

                        <button type="submit" class="btn-bayar-glow">
                            BUAT PESANAN & BAYAR SEKARANG &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </form>

        @foreach($keranjang as $kunci => $item)
            <form method="POST" action="{{ route('pelanggan.checkout.item') }}" id="ubah-item-{{ $loop->index }}" style="display:none;">
                @csrf
                <input type="hidden" name="key" value="{{ $kunci }}">
                <input type="hidden" name="mode" value="{{ $modeCheckout ?? 'keranjang' }}">
            </form>
        @endforeach
    </main>

    <!-- Floating Bottom Navigation (Mobile Only) -->
    <nav class="mobile-bottom-nav">
        <a href="/" class="mobile-nav-item">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            <span class="mobile-nav-label">Beranda</span>
        </a>
        <a href="{{ route('pelanggan.katalog') }}" class="mobile-nav-item">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 6l-2 14H8L6 6h12z"></path>
                <line x1="4" y1="6" x2="20" y2="6"></line>
                <line x1="10" y1="2" x2="14" y2="6"></line>
            </svg>
            <span class="mobile-nav-label">Menu</span>
        </a>
        <a href="{{ url('/#tentang-kami') }}" class="mobile-nav-item">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <span class="mobile-nav-label">Tentang Kami</span>
        </a>
        <a href="{{ route('pelanggan.lacak') }}" class="mobile-nav-item {{ request()->routeIs('pelanggan.lacak') ? 'active' : '' }}">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="7"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                <path d="M8 11h6"></path>
            </svg>
            <span class="mobile-nav-label">Lacak</span>
        </a>
        <a href="https://wa.me/6285807106570?text=Halo%20OMYU,%20saya%20ingin%20tanya%20menu" target="_blank" class="mobile-nav-item">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
            </svg>
            <span class="mobile-nav-label">Kontak</span>
        </a>
    </nav>

    <script src="{{ asset('js/pelanggan-web3d.js') }}?v={{ filemtime(public_path('js/pelanggan-web3d.js')) }}"></script>
    <script src="{{ asset('js/pelanggan-anim.js') }}?v={{ filemtime(public_path('js/pelanggan-anim.js')) }}"></script>
    <script>
        (function () {
            function formatRupiah(nilai) {
                return 'Rp ' + Number(nilai).toLocaleString('id-ID');
            }

            function perbaruiTotal() {
                const totalEl = document.getElementById('totalBayar');
                if (!totalEl) return;

                let total = 0;
                document.querySelectorAll('.item-preview-price').forEach(function (el) {
                    total += Number(el.dataset.subtotal || 0);
                });
                totalEl.textContent = formatRupiah(total);
            }

            document.addEventListener('change', function (event) {
                const input = event.target;
                if (!input.matches || !input.matches('select[name="varian_id"], input[name="qty"], input[name="buah_ids[]"]')) return;
                if (!input.closest('.item-ubah')) return;

                const block = input.closest('.item-block');
                const hargaEl = block?.querySelector('.item-preview-price');
                if (!block || !hargaEl) return;

                // Maksimal 3 buah untuk menu mix.
                if (input.name === 'buah_ids[]' && input.checked) {
                    const terpilih = block.querySelectorAll('.ubah-buah input[name="buah_ids[]"]:checked');
                    if (terpilih.length > 3) {
                        input.checked = false;
                        window.alert('Maksimal 3 buah yang berbeda untuk menu mix.');
                    }
                }

                const qtyInput = block.querySelector('.item-ubah input[name="qty"]');
                const qty = Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1);
                const isMix = block.dataset.mix === '1';
                let satuan = Number(hargaEl.dataset.hargaSatuan || 0);

                if (isMix) {
                    let tertinggi = 0;
                    block.querySelectorAll('.ubah-buah input[name="buah_ids[]"]:checked').forEach(function (kotak) {
                        tertinggi = Math.max(tertinggi, Number(kotak.dataset.harga || 0));
                    });

                    satuan = tertinggi > 0
                        ? tertinggi + Number(block.dataset.biayaMix || 0)
                        : Number(block.dataset.hargaBase || satuan);
                } else {
                    const select = block.querySelector('.item-ubah select[name="varian_id"]');
                    const opsi = select?.selectedOptions?.[0];
                    if (opsi?.dataset.harga) {
                        satuan = Number(opsi.dataset.harga);
                    }
                }

                hargaEl.dataset.hargaSatuan = String(satuan);
                hargaEl.dataset.subtotal = String(satuan * qty);
                hargaEl.textContent = formatRupiah(satuan * qty);
                perbaruiTotal();
            });
        })();
    </script>
</body>
</html>
