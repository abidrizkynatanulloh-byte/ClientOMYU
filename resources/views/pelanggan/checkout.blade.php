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
                    @foreach($keranjang as $item)
                        @php
                            $imgUrl = $item['gambar_url'] ?? asset('images/logo_omyu.png');
                        @endphp
                        <div class="item-preview-row">
                            <div class="item-thumb-sm">
                                <img src="{{ $imgUrl }}" alt="{{ $item['nama_produk'] }}">
                            </div>
                            <div class="item-preview-info">
                                <div class="item-preview-name">{{ $item['nama_produk'] }} (x{{ $item['qty'] }})</div>
                                <div class="item-preview-sub">{{ $item['catatan'] ?: 'Tanpa catatan khusus' }}</div>
                            </div>
                            <div class="item-preview-price">Rp {{ number_format($item['harga'] * $item['qty'], 0, ',', '.') }}</div>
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
                            <span>Rp {{ number_format($totalHarga, 0, ',', '.') }}</span>
                        </div>

                        <button type="submit" class="btn-bayar-glow">
                            BUAT PESANAN & BAYAR SEKARANG &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </form>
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
    <script src="{{ asset('js/soft-refresh.js') }}?v={{ filemtime(public_path('js/soft-refresh.js')) }}"></script>
</body>
</html>
