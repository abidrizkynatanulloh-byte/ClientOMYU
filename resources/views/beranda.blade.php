<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMYU - Healthy Drink, Happy Life</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_omyu.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700;800;900&family=Nunito:wght@700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; }
        
        html {
            background: #eef7e5;
        }

        body {
            background: transparent;
            color: #1e293b;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* BACKGROUND BLUR (sedikit) - ubah angka blur(5px) di bawah ini sesuai selera.
           0 = tanpa blur | 1-2px = sangat halus | 4px+ = makin blur.
           Gambar background dipindah ke ::before supaya konten tetap tajam. */
        body::before {
            content: "";
            position: fixed;
            inset: -15px;
            z-index: -1;
            background: #eef7e5 url("{{ asset('images/background.png') }}") no-repeat center top;
            background-size: cover;
            filter: blur(5px);
            -webkit-filter: blur(5px);
            pointer-events: none;
        }
        @media (min-width: 992px) {
            body {
                min-height: 100vh;
                overflow-x: hidden;
                overflow-y: auto;
            }
        }

        /* Top Scroll Shield (tinggi terlihat 12px, tapi diperbesar 15px ke atas/samping
           supaya blur tidak memudar di pinggir) */
        .top-scroll-shield {
            position: fixed;
            top: -15px;
            left: -15px;
            right: -15px;
            height: 27px;
            z-index: 999;
            background: #eef7e5 url("{{ asset('images/background.png') }}") no-repeat center top fixed;
            background-size: cover;
            filter: blur(5px);
            -webkit-filter: blur(5px);
            pointer-events: none;
        }

        /* Floating Capsule Topbar (Lebih Compact & Elegan) */
        .topbar-wrapper {
            position: fixed;
            top: 5px;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            z-index: 1000;
            padding: 0 24px;
        }

        .fixed-topbar {
            width: 98%;
            max-width: 1180px;
            height: 52px;
            background: #d1d1d1f2;
            border-radius: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 18px 0 16px;
            box-shadow: 0 8px 25px rgba(25, 56, 8, 0.1), 0 2px 8px rgba(0, 0, 0, 0.04);
            border: 1px solid #ffffff00;
        }

        .brand-container {
            display: flex;
            align-items: center;
            gap: 0;
            text-decoration: none;
            color: #183d12;
        }
        .brand-logo-img {
            height: 38px;
            width: auto;
            object-fit: contain;
            transition: transform 0.25s ease;
            filter: drop-shadow(0 2px 5px rgba(0, 0, 0, 0.06));
            flex-shrink: 0;
        }
        .brand-container:hover .brand-logo-img {
            transform: rotate(8deg) scale(1.08);
        }
        .brand-infinity-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #ffffff;
            border: 1.5px solid #a2db67;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #38761d;
            box-shadow: 0 2px 8px rgba(56, 118, 29, 0.12);
            transition: all 0.25s ease;
            flex-shrink: 0;
        }
        .brand-container:hover .brand-infinity-icon {
            transform: rotate(15deg) scale(1.06);
            color: #193808;
            border-color: #4d8822;
        }
        .brand-text {
            font-family: 'Fredoka', 'Nunito', 'Segoe UI', sans-serif;
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 0.5px;
            color: #183d12;
            line-height: 1;
            margin-left: -20px; /* ← ATUR JARAK DI SINI (minus = tumpuk ke logo, 0 = rapet, positif = jauh) */
            margin-top: 6px;
        }
        .brand-logo {
            height: 48px;
            object-fit: contain;
        }

        /* Center Nav Menu */
        .nav-center {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .nav-item {
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            color: #1e3f16;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 30px;
            transition: all 0.2s ease;
        }
        .nav-item:hover {
            color: #2f620e;
            background: rgba(223, 242, 200, 0.45);
        }
        .nav-item.active {
            background: #dff2c8;
            color: #183d12;
            font-weight: 800;
            box-shadow: 0 2px 8px rgba(70, 126, 26, 0.16);
        }
        .mobile-bottom-nav {
            display: none !important;
        }

        .web-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            vertical-align: middle;
            flex-shrink: 0;
        }

        /* Right Actions */
        .nav-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .search-pill {
            background: #f1f5f9a9;
            border: 1px solid #000000;
            border-radius: 30px;
            padding: 5px 14px;
            display: flex;
            align-items: center;
            width: 175px;
            transition: all 0.2s;
        }
        .search-pill:focus-within {
            border-color: #4d8822;
            background: #ffffff;
            box-shadow: 0 0 0 2px rgba(77, 136, 34, 0.15);
            width: 205px;
        }
        .search-pill input {
            border: none;
            outline: none;
            background: transparent;
            font-size: 11.5px;
            color: #334155;
            width: 100%;
        }
        .search-pill .search-icon {
            font-size: 12px;
            color: #64748b;
            cursor: pointer;
            border: none;
            background: none;
        }

        .icon-circle-btn {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #ffffffc4;
            border: 1px solid #0000009d;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #1e293b;
            font-size: 14px;
            position: relative;
            box-shadow: 0 2px 5px rgba(0,0,0,0.04);
            transition: all 0.2s;
        }
        .icon-circle-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            border-color: #cbd5e1;
        }
        .cart-red-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            background: #ef4444;
            color: #ffffff;
            font-size: 9px;
            font-weight: 800;
            border-radius: 50%;
            width: 15px;
            height: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1.5px solid #ffffff;
        }

        /* Main Container (Pas 1 Layar Penuh di Desktop) */
        .main-wrapper {
            max-width: 1180px;
            margin: 0 auto;
            padding: 72px 24px 16px;
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            gap: 12px;
        }
        @media (min-width: 992px) {
            .main-wrapper {
                min-height: 100vh;
                padding-bottom: 20px;
            }
        }

        /* Hero Section */
        .hero-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            align-items: center;
            position: relative;
            margin-bottom: 12px;
        }
        @media (max-width: 992px) {
            .hero-grid {
                grid-template-columns: 1fr;
                text-align: center;
                margin-bottom: 20px;
            }
            .hero-left {
                align-items: center;
                padding-right: 0;
            }
            .hero-headline {
                align-items: center;
            }
        }

        .hero-left {
            padding-right: 16px;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .pure-fruit-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: linear-gradient(180deg, #cbeaa0 0%, #b8e285 100%);
            color: #173f11;
            font-size: 11px;
            font-weight: 900;
            padding: 5px 14px;
            border-radius: 30px;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
            border: 1.5px solid #a2db67;
            box-shadow: 0 3px 8px rgba(77, 136, 34, 0.15);
            transform: rotate(-3deg);
            transform-origin: left center;
        }
        .pure-fruit-pill svg {
            flex-shrink: 0;
        }

        .hero-headline {
            font-family: 'Fredoka', 'Nunito', 'Segoe UI', sans-serif;
            font-size: 44px;
            font-weight: 900;
            line-height: 1.08;
            letter-spacing: -0.5px;
            margin-bottom: 14px;
            transform: rotate(-2.5deg);
            transform-origin: left center;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            width: 100%;
        }
        @media (max-width: 768px) {
            .hero-headline { font-size: 30px; }
        }

        .hl-line {
            display: inline-flex;
            align-items: center;
            position: relative;
        }
        .hl-dark {
            color: #183d12;
            text-shadow: 0 1px 2px rgba(24, 61, 18, 0.1);
        }
        .hl-light {
            color: #318500;
            display: inline-flex;
            align-items: center;
            text-shadow: 0 1px 2px rgba(91, 181, 38, 0.15);
            margin-left: 24px;
        }

        /* 3 Splash rays on right of Rendah Gula, */
        .splash-rays {
            display: inline-flex;
            align-items: center;
            margin-left: 8px;
            transform: translateY(-8px);
        }

        .hero-subtitle {
            font-size: 13.5px;
            color: #1a3812;
            line-height: 1.52;
            margin-bottom: 16px;
            max-width: 460px;
            font-weight: 600;
            position: relative;
        }
        @media (max-width: 992px) {
            .hero-subtitle { margin: 0 auto 18px; }
        }

        .brush-swoosh-wrap {
            display: inline-block;
            position: relative;
        }
        .brush-swoosh-svg {
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 100%;
            height: 8px;
            pointer-events: none;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        @media (max-width: 992px) {
            .hero-actions { justify-content: center; }
        }

        .btn-order-glow {
            background: linear-gradient(135deg, #4d8822 0%, #2f620e 100%);
            color: #ffffff;
            font-size: 13px;
            font-weight: 800;
            padding: 10px 24px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 6px 18px rgba(47, 98, 14, 0.35);
            transition: all 0.2s ease;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .btn-order-glow:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(47, 98, 14, 0.45);
        }

        .btn-video-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: #193808;
            font-size: 12px;
            font-weight: 800;
            transition: 0.2s;
        }
        .play-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            color: #2f620e;
            font-size: 11px;
            padding-left: 2px;
        }
        .btn-video-pill:hover .play-circle {
            background: #4d8822;
            color: #ffffff;
        }

        /* Hero Right Visual (es.png) */
        .hero-right {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .es-img {
            max-height: 250px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
            filter: drop-shadow(0 12px 24px rgba(25, 56, 8, 0.22));
            animation: floatJuice 4s ease-in-out infinite;
        }
        @keyframes floatJuice {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-6px); }
        }

        .doodle-tag {
            position: absolute;
            top: 5px;
            right: 0px;
            color: #ffffff;
            text-shadow: 0 2px 6px rgba(0,0,0,0.3);
            font-weight: 900;
            font-size: 12px;
            line-height: 1.2;
            text-align: right;
            transform: rotate(4deg);
        }

        /* 3-Pills Keunggulan */
        .features-capsule {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border-radius: 40px;
            padding: 10px 28px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            align-items: center;
            box-shadow: 0 6px 22px rgba(0, 0, 0, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.9);
            margin-bottom: 12px;
        }
        @media (max-width: 768px) {
            .features-capsule {
                grid-template-columns: 1fr;
                border-radius: 20px;
                gap: 12px;
                padding: 14px 18px;
            }
        }
        .feat-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 2px 14px;
        }
        .feat-item:not(:last-child) {
            border-right: 1px solid #e2e8f0;
        }
        @media (max-width: 768px) {
            .feat-item:not(:last-child) { border-right: none; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px; }
        }
        .feat-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .bg-red-pill { background: #fee2e2; }
        .bg-orange-pill { background: #fef3c7; }
        .bg-yellow-pill { background: #fef08a; }
        .feat-text h4 {
            font-size: 13px;
            font-weight: 850;
            color: #0f172a;
            margin-bottom: 1px;
        }
        .feat-text p {
            font-size: 10.5px;
            color: #64748b;
            font-weight: 600;
        }

        /* Promo Banner Slider */
        .promo-slider {
            position: relative;
            overflow: hidden;
            border-radius: 26px;
            margin-bottom: 4px;
            background: transparent;
            border: none;
            box-shadow: none;
            padding: 0;
        }
        .promo-track {
            display: flex;
            transition: transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }
        .promo-slide {
            min-width: 100%;
            width: 100%;
            flex-shrink: 0;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            align-items: center;
            gap: 16px;
            padding: 10px 8px 28px;
            background: transparent;
        }
        .promo-content {
            padding: 8px 6px;
        }
        .promo-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: 0.4px;
            margin-bottom: 8px;
            background: rgba(255,255,255,0.72);
            color: #166534;
            border: 1px solid rgba(255,255,255,0.75);
        }
        .promo-title {
            font-family: 'Fredoka', 'Nunito', sans-serif;
            font-size: 30px;
            line-height: 1.1;
            font-weight: 900;
            color: #000000;
            margin-bottom: 8px;
        }
        .promo-desc {
            font-size: 13px;
            color: #475569;
            font-weight: 700;
            line-height: 1.55;
            margin-bottom: 14px;
            max-width: 520px;
        }
        .promo-cta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 999px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 900;
            color: #fff;
            background: linear-gradient(135deg, #4d8822 0%, #2f620e 100%);
            box-shadow: 0 6px 16px rgba(47, 98, 14, 0.25);
        }
        .promo-visual {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 180px;
        }
        .promo-image {
            width: 100%;
            max-width: 360px;
            max-height: 220px;
            height: auto;
            object-fit: contain;
            display: block;
            filter: drop-shadow(0 10px 22px rgba(25,56,8,0.18));
        }
        
        .promo-dots {
            position: absolute;
            left: 50%;
            bottom: 6px;
            transform: translateX(-50%);
            display: flex;
            gap: 6px;
            z-index: 2;
        }
        .promo-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            border: none;
            background: rgba(255,255,255,0.65);
            cursor: pointer;
            padding: 0;
            transition: all .25s ease;
        }
        .promo-dot.active {
            width: 22px;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        }
        @media (max-width: 768px) {
            .promo-slide {
                grid-template-columns: 1fr;
                gap: 8px;
                padding: 8px 4px 30px;
                text-align: center;
            }
            .promo-content { padding: 0; }
            .promo-title { font-size: 22px; }
            .promo-desc { font-size: 12px; margin: 0 auto 12px; }
            .promo-visual { min-height: 140px; }
            .promo-image { max-height: 170px; max-width: 280px; }
        }

        /* Menu Favorit (Paling Banyak Dipesan) */
        .favorit-section {
            margin-top: 22px;
            padding: 18px 20px 22px;
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.75);
            box-shadow: 0 8px 30px rgba(25, 56, 8, 0.06);
        }
        .favorit-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .favorit-badge {
            display: inline-block;
            padding: 4px 11px;
            border-radius: 999px;
            background: rgba(223, 242, 200, 0.9);
            color: #166534;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: 0.4px;
            margin-bottom: 6px;
        }
        .favorit-title {
            font-family: 'Fredoka', 'Nunito', sans-serif;
            font-size: 24px;
            font-weight: 900;
            color: #183d12;
            line-height: 1.15;
        }
        .favorit-subtitle {
            margin-top: 3px;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
        }
        .favorit-lihat {
            flex-shrink: 0;
            font-size: 12px;
            font-weight: 900;
            color: #4d8822;
            text-decoration: none;
            white-space: nowrap;
        }
        .favorit-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }
        .favorit-card {
            position: relative;
            display: flex;
            flex-direction: column;
            padding: 12px;
            border-radius: 18px;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(223, 242, 200, 0.9);
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .favorit-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 26px rgba(25, 56, 8, 0.12);
        }
        .favorit-img-box {
            height: 110px;
            border-radius: 14px;
            overflow: hidden;
            background: #eef7e5;
        }
        .favorit-img-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .favorit-rank {
            position: absolute;
            top: 18px;
            left: 18px;
            padding: 4px 9px;
            border-radius: 999px;
            background: linear-gradient(135deg, #4d8822 0%, #2f620e 100%);
            color: #ffffff;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 0.3px;
        }
        .favorit-nama {
            margin-top: 10px;
            min-height: 34px;
            font-size: 13px;
            font-weight: 900;
            line-height: 1.3;
            color: #0f172a;
        }
        .favorit-harga {
            margin-top: 3px;
            font-size: 13px;
            font-weight: 900;
            color: #4d8822;
        }
        .favorit-rating {
            margin-top: 8px;
            font-size: 10px;
            font-weight: 800;
            color: #f59e0b;
        }
        .favorit-meta {
            margin-top: 9px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            font-size: 10px;
            font-weight: 800;
            color: #64748b;
        }
        .favorit-pesan {
            padding: 4px 9px;
            border-radius: 999px;
            background: #dff2c8;
            color: #183d12;
            white-space: nowrap;
        }
        .favorit-order-form {
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .favorit-order-form .favorit-pesan {
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 10px;
            font-weight: 800;
        }
        .favorit-order-form .favorit-pesan:hover { background: #c9e9a6; }
        .favorit-order-form .favorit-pesan:disabled { opacity: 0.5; cursor: not-allowed; }
        .qty-control {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 800;
            color: #64748b;
            white-space: nowrap;
        }
        .qty-control input {
            width: 62px;
            height: 30px;
            padding: 4px 6px;
            border: 1px solid #d7e8c4;
            border-radius: 10px;
            background: #ffffff;
            color: #183d12;
            font-family: inherit;
            font-size: 12px;
            font-weight: 900;
            text-align: center;
        }
        .favorit-stok {
            color: #4d8822;
        }
        .favorit-habis {
            margin-top: 10px;
            font-size: 11px;
            font-weight: 800;
            color: #dc2626;
        }
        .favorit-kosong {
            grid-column: 1 / -1;
            padding: 28px 16px;
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            color: #64748b;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 16px;
        }
        @media (max-width: 900px) {
            .favorit-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 520px) {
            .favorit-section { padding: 16px 12px 18px; }
            .favorit-grid { gap: 10px; }
            .favorit-img-box { height: 90px; }
            .favorit-title { font-size: 20px; }
        }

        /* Bottom 2-Cards Grid */
        .bottom-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1.35fr;
            gap: 16px;
        }
        @media (max-width: 900px) {
            .bottom-cards-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Card 1: Booth & Info */
        .booth-card {
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.8);
            display: grid;
            grid-template-columns: 100px 1fr;
            position: relative;
        }
        @media (max-width: 600px) {
            .booth-card { grid-template-columns: 1fr; }
        }
        .booth-photo-side {
            background: #0f172a;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: flex-start;
            padding: 12px 10px;
        }
        .booth-photo-side img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.65;
        }
        .booth-chalk-text {
            position: relative;
            z-index: 2;
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 800;
            line-height: 1.25;
            font-style: italic;
        }
        .booth-info-side {
            padding: 14px 18px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .booth-info-side h3 {
            font-size: 13.5px;
            font-weight: 850;
            color: #193808;
            margin-bottom: 4px;
        }
        .booth-info-side p {
            font-size: 11px;
            color: #475569;
            line-height: 1.45;
            margin-bottom: 10px;
        }
        .btn-hubungi-wa {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            padding: 5px 14px;
            border-radius: 20px;
            text-decoration: none;
            color: #0f172a;
            font-size: 11px;
            font-weight: 800;
            width: fit-content;
            box-shadow: 0 2px 4px rgba(0,0,0,0.03);
            transition: 0.2s;
        }
        .btn-hubungi-wa:hover {
            border-color: #22c55e;
            background: #f0fdf4;
        }

        /* Card 2: Standar Mutu OMYU */
        .mutu-card-box {
            background: #eef7de;
            border: 1px solid #d4ebba;
            border-radius: 18px;
            padding: 14px 20px;
            position: relative;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .mutu-content {
            max-width: 440px;
        }
        .mutu-header-title {
            font-size: 13px;
            font-weight: 900;
            color: #193808;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
        }
        .mutu-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .mutu-item-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 11px;
            line-height: 1.4;
            color: #2f4f16;
        }
        .mutu-item-row .mutu-check {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #2e7d17;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            font-weight: 900;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .mutu-item-row strong {
            color: #143507;
        }
        .mutu-sosmed {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 12px;
        }
        .mutu-sosmed-label {
            width: 100%;
            font-size: 11px;
            font-weight: 900;
            letter-spacing: 0.3px;
            color: #193808;
        }
        .sosmed-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.75);
            border: 1px solid #d4ebba;
            color: #2f4f16;
            font-size: 10px;
            font-weight: 800;
            text-decoration: none;
            transition: transform .18s ease, background .18s ease;
        }
        .sosmed-link:hover {
            background: #ffffff;
            transform: translateY(-2px);
        }
        .sosmed-link svg {
            flex-shrink: 0;
        }

        /* Lokasi (beranda pelanggan) */
        .location-grid {
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            gap: 18px;
        }
        .location-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .location-address {
            font-size: 14px;
            line-height: 1.7;
            color: var(--wd-cream) !important;
            margin: 0 !important;
        }
        .btn-lokasi {
            align-self: flex-start;
            margin-top: 4px;
        }
        .location-map-card {
            padding: 18px !important;
        }
        .location-map-card h3 {
            margin-bottom: 14px;
        }
        .location-map {
            position: relative;
            width: 100%;
            min-height: 260px;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--wd-line);
            background: rgba(199, 242, 108, 0.04);
        }
        .location-map iframe {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        .location-map-placeholder {
            min-height: 260px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-align: center;
            color: var(--wd-muted);
            font-size: 12px;
            line-height: 1.6;
        }
        .location-map-placeholder svg {
            width: 30px;
            height: 30px;
            color: var(--wd-kiwi);
        }

        .seal-badge-box {
            margin-left: 14px;
            flex-shrink: 0;
            text-align: center;
        }
        .seal-circle-svg {
            width: 78px;
            height: 78px;
            background: #205c0d;
            border: 3px dashed #f59e0b;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(32, 92, 13, 0.3);
        }
        .seal-circle-svg .seal-100 {
            font-size: 15px;
            font-weight: 950;
            color: #ffffff;
            line-height: 1;
        }
        .seal-circle-svg .seal-sub {
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #fef08a;
            margin-top: 1px;
        }

        /* Mobile Adjustments */
        @media (max-width: 768px) {
            html {
                scroll-behavior: smooth;
                scroll-padding-top: 76px;
                scroll-padding-bottom: 90px;
            }
            section[id] {
                scroll-margin-top: 76px;
                scroll-margin-bottom: 90px;
            }
            .topbar-wrapper {
                padding: 0 12px;
                top: 8px;
            }
            .fixed-topbar {
                height: 48px;
                padding: 0 12px;
                border-radius: 30px;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border: 1px solid rgba(255, 255, 255, 0.6);
            }
            .brand-logo-img {
                height: 32px;
            }
            .brand-text {
                font-size: 17px;
                margin-left: -16px;
                margin-top: 4px;
            }
            .search-pill {
                width: 140px;
                padding: 4px 10px;
            }
            .search-pill input {
                font-size: 11px;
            }
            .icon-circle-btn {
                width: 32px;
                height: 32px;
            }

            /* Sembunyikan Nav Tengah di Topbar pada Mobile */
            .nav-center {
                display: none !important;
            }

            /* NAV BOTTOM (Floating Dock Melayang di Bagian Bawah Layar HP) */
            .mobile-bottom-nav {
                display: flex !important;
                position: fixed !important;
                bottom: 14px !important;
                bottom: calc(14px + env(safe-area-inset-bottom, 0px)) !important;
                left: 14px !important;
                right: 14px !important;
                width: auto !important;
                max-width: 420px !important;
                margin: 0 auto !important;
                height: 58px !important;
                background: rgba(255, 255, 255, 0.95) !important;
                backdrop-filter: blur(20px) !important;
                -webkit-backdrop-filter: blur(20px) !important;
                border-radius: 35px !important;
                padding: 4px 8px !important;
                justify-content: space-around !important;
                align-items: center !important;
                box-shadow: 0 10px 30px rgba(25, 56, 8, 0.22), 0 2px 10px rgba(0, 0, 0, 0.08) !important;
                border: 1.5px solid rgba(255, 255, 255, 0.95) !important;
                z-index: 99999 !important;
                gap: 4px !important;
                transform: none !important;
            }

            .mobile-nav-item {
                flex: 1;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 3px !important;
                padding: 5px 3px !important;
                border-radius: 18px !important;
                text-decoration: none !important;
                color: #4b6343 !important;
                min-width: 0 !important;
                transition: all 0.2s ease !important;
            }

            .mobile-nav-item .mobile-nav-icon {
                width: 20px !important;
                height: 20px !important;
                display: block !important;
                transition: transform 0.2s !important;
            }

            .mobile-nav-item .mobile-nav-label {
                font-size: 10px !important;
                font-weight: 700 !important;
                line-height: 1 !important;
                white-space: nowrap !important;
                letter-spacing: -0.2px !important;
            }

            .mobile-nav-item.active {
                background: #dff2c8 !important;
                color: #183d12 !important;
                font-weight: 800 !important;
                box-shadow: 0 2px 8px rgba(70, 126, 26, 0.18) !important;
            }

            .mobile-nav-item.active .mobile-nav-icon {
                transform: translateY(-1px) !important;
                stroke-width: 2.6 !important;
            }

            /* Ruang bawah untuk konten utama agar tidak tertutup nav bottom */
            .main-wrapper {
                padding: 76px 14px calc(100px + env(safe-area-inset-bottom, 0px));
                min-height: auto;
                height: auto;
            }

            /* HERO SECTION: Tulisan & Gambar Mengecil Menyesuaikan */
            .hero-grid {
                grid-template-columns: 1fr;
                text-align: center;
                margin-bottom: 14px;
                gap: 8px;
            }
            .hero-left {
                align-items: center;
                padding-right: 0;
            }
            .pure-fruit-pill {
                font-size: 10px;
                padding: 4px 12px;
                margin-bottom: 8px;
            }
            .hero-headline {
                font-size: 25px;
                line-height: 1.15;
                align-items: center;
                transform: none;
                margin-bottom: 8px;
            }
            .hl-line {
                justify-content: center;
            }
            .hl-light {
                margin-left: 0;
            }
            .splash-rays {
                margin-left: 6px;
                transform: translateY(-3px);
            }
            .splash-rays svg {
                width: 22px;
                height: 18px;
            }
            .hero-subtitle {
                font-size: 12px;
                line-height: 1.45;
                margin: 0 auto 12px;
                max-width: 92%;
            }
            .hero-actions {
                justify-content: center;
            }
            .btn-order-glow {
                font-size: 12px;
                padding: 8px 20px;
            }

            /* GAMBAR ES MENYESUAIKAN / MENGECIL */
            .hero-right {
                margin-top: 2px;
            }
            .es-img {
                max-height: 170px;
            }
            .doodle-tag {
                font-size: 10px;
                top: -4px;
                right: 15px;
            }

            /* 3-PILLS KEUNGGULAN MENYESUAIKAN */
            .features-capsule {
                grid-template-columns: 1fr;
                border-radius: 18px;
                gap: 8px;
                padding: 10px 14px;
                margin-bottom: 12px;
            }
            .feat-item {
                gap: 10px;
                padding: 4px 6px;
            }
            .feat-item:not(:last-child) {
                border-right: none;
                border-bottom: 1px solid #f1f5f9;
                padding-bottom: 6px;
            }
            .feat-circle {
                width: 30px;
                height: 30px;
            }
            .feat-circle svg {
                width: 15px;
                height: 15px;
            }
            .feat-text h4 {
                font-size: 12px;
            }
            .feat-text p {
                font-size: 10px;
            }

            /* BOTTOM CARDS GRID: MENYESUAIKAN HP */
            .bottom-cards-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .booth-card {
                grid-template-columns: 85px 1fr;
                border-radius: 16px;
            }
            .booth-photo-side {
                padding: 10px 8px;
            }
            .booth-chalk-text {
                font-size: 10px;
            }
            .booth-info-side {
                padding: 10px 14px;
            }
            .booth-info-side h3 {
                font-size: 12px;
                margin-bottom: 3px;
            }
            .booth-info-side p {
                font-size: 10.5px;
                line-height: 1.35;
                margin-bottom: 8px;
            }
            .btn-hubungi-wa {
                font-size: 10.5px;
                padding: 4px 12px;
            }

            .mutu-card-box {
                flex-direction: row;
                gap: 10px;
                padding: 12px 14px;
                text-align: left;
                border-radius: 16px;
            }
            .mutu-header-title {
                font-size: 11.5px;
                margin-bottom: 6px;
            }
            .mutu-item-row {
                font-size: 10px;
                gap: 6px;
            }
            .mutu-item-row .mutu-check {
                width: 13px;
                height: 13px;
            }
            .mutu-sosmed {
                gap: 6px;
                margin-top: 10px;
            }
            .sosmed-link {
                padding: 5px 8px;
                font-size: 9px;
            }
            .location-grid {
                grid-template-columns: 1fr;
            }
            .location-address {
                font-size: 13px;
            }
            .location-map,
            .location-map-placeholder {
                min-height: 220px;
            }
            .seal-badge-box {
                margin-left: 0;
            }
            .seal-circle-svg {
                width: 60px;
                height: 60px;
            }
            .seal-circle-svg .seal-100 {
                font-size: 12.5px;
            }
            .seal-circle-svg .seal-sub {
                font-size: 6.5px;
            }
        }

        /* Extra Small Screens (<= 380px) */
        @media (max-width: 380px) {
            .mobile-bottom-nav {
                height: 52px !important;
                padding: 3px 4px !important;
            }
            .mobile-nav-item {
                padding: 3px 2px !important;
            }
            .mobile-nav-item .mobile-nav-icon {
                width: 17px !important;
                height: 17px !important;
            }
            .mobile-nav-item .mobile-nav-label {
                font-size: 9px !important;
            }
            .hero-headline {
                font-size: 21px;
            }
            .es-img {
                max-height: 140px;
            }
            .search-pill {
                width: 115px;
            }
            .brand-logo-img {
                height: 28px;
            }
            .brand-text {
                font-size: 15px;
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/pelanggan-anim.css') }}?v={{ filemtime(public_path('css/pelanggan-anim.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pelanggan-web3d.css') }}?v={{ filemtime(public_path('css/pelanggan-web3d.css')) }}">
</head>
<body>

    @include('pelanggan._web3d-shell')

    <!-- Floating Capsule Topbar -->
    <div class="topbar-wrapper">
        <header id="mainNav" class="fixed-topbar">
            <a href="/" class="brand-container" data-menu-aktif="beranda">
                <img src="{{ asset('images/logo_omyu.png') }}" alt="OMYU" class="brand-logo-img">
                <span class="brand-text">MYU</span>
                <span class="brand-dot" aria-hidden="true"></span>
            </a>

            <nav class="nav-center" aria-label="Navigasi utama">
                <a href="/" class="nav-item active" data-menu-aktif="beranda">Beranda</a>
                <a href="{{ route('pelanggan.katalog') }}" class="nav-item">Menu</a>
                <a href="#tentang-kami" class="nav-item" data-menu-aktif="tentang-kami">Tentang Kami</a>
                <a href="#kontak" class="nav-item">Kontak</a>
                <a href="{{ route('pelanggan.lacak') }}" class="nav-item {{ request()->routeIs('pelanggan.lacak') ? 'active' : '' }}">Lacak Pesanan</a>
            </nav>

            <div class="nav-right">
                <form method="GET" action="{{ route('pelanggan.katalog') }}" class="search-pill">
                    <input type="text" name="cari" placeholder="Cari menu favorit...">
                    <button type="submit" class="search-icon" aria-label="Cari">
                        <svg class="web-icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </button>
                </form>

                <a href="{{ route('pelanggan.keranjang') }}" class="icon-circle-btn" title="Keranjang Belanja">
                    <svg class="web-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="cart-red-badge">{{ count(session('keranjang', [])) }}</span>
                </a>
            </div>
        </header>
    </div>

    <main class="wd-main">

        <!-- ===== 1. CINEMATIC HERO SCROLLYTELLING ===== -->
        <section class="hero-scroll-container" id="hero">
            <div class="hero-sticky-stage">
                <div class="hero-stage-bg" aria-hidden="true"></div>
                <canvas id="heroCanvas" class="hero-canvas" data-frame-base="{{ asset('images/web3d/sequence') }}" aria-hidden="true"></canvas>
                <div class="hero-vignette" aria-hidden="true"></div>

                <div id="overlayOpening" class="story-overlay overlay-opening" style="opacity:1;transform:none;">
                    <div class="story-content">
                        <span class="eyebrow"><span class="dot"></span>100% Buah Murni</span>
                        <h1 class="hero-heading">Segar<br><span class="accent accent-stroke">Setiap Saat.</span></h1>
                        <p class="hero-subline">Perasan buah asli pilihan tanpa pemanis buatan. Pesan online, ambil di outlet OMYU tanpa antre.</p>
                        <div class="hero-actions">
                            <a href="#menu-favorit" class="btn-primary-wd magnetic-btn" style="padding:13px 26px;text-decoration:none;">Jelajahi Menu &darr;</a>
                            <a href="{{ route('pelanggan.katalog') }}" class="btn-ghost-wd magnetic-btn">Lihat Katalog</a>
                        </div>
                        <div class="scroll-cue"><span>Scroll untuk menikmati</span><span>&darr;</span></div>
                    </div>
                </div>

                <div id="overlayStory" class="story-overlay overlay-story">
                    <div class="glass-panel story-panel">
                        <span class="eyebrow"><span class="dot"></span>01 / Cerita Kami</span>
                        <h2 class="story-panel-title">Buah Baik,<br>Suana Baik.</h2>
                        <p class="hero-subline">Kami percaya momen terbaik itu sederhana: buah segar, warna cerah, dan rasa alami yang membuat hari terasa lebih hidup.</p>
                        <div class="story-pills">
                            <span>0% Sirup Buatan</span>
                            <span>100% Buah Utuh</span>
                            <span>Dibuat Saat Dipesan</span>
                        </div>
                    </div>
                </div>

                <div id="overlayExperience" class="story-overlay overlay-experience">
                    <div class="glass-panel story-panel">
                        <span class="eyebrow"><span class="dot"></span>02 / Spektrum Rasa</span>
                        <h2 class="story-panel-title">Seteguk<br>Warna Tropis.</h2>
                        <p class="hero-subline">Pilih manismu, tentukan porsinya, dan biarkan kesegaran buah bicara.</p>
                        <div class="flavor-dots" aria-hidden="true">
                            <span style="--flavor:var(--wd-kiwi)">Kiwi</span>
                            <span style="--flavor:var(--wd-strawberry)">Stroberi</span>
                            <span style="--flavor:var(--wd-mango)">Mango</span>
                        </div>
                    </div>
                </div>

                <div id="overlayReveal" class="story-overlay overlay-reveal">
                    <div class="story-content">
                        <span class="eyebrow"><span class="dot"></span>Pengalaman Lengkap</span>
                        <h2 class="hero-heading" style="font-size:clamp(2.8rem,7vw,6rem);">Rasakan<br><span class="accent accent-white">OMYU.</span></h2>
                        <p class="hero-subline" style="margin-left:auto;margin-right:auto;">Temukan favoritmu dari pilihan menu yang dibuat segar setiap hari.</p>
                        <div class="hero-actions" style="justify-content:center;">
                            <a href="#menu-favorit" class="btn-primary-wd magnetic-btn" style="padding:14px 28px;text-decoration:none;">Lihat Rekomendasi &darr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== 2. TICKER MARQUEE ===== -->
        <section class="ticker-section" aria-hidden="true">
            <div class="marquee-track">
                <span>100% Buah Asli</span><span class="star">&#9733;</span>
                <span>Tanpa Pemanis Buatan</span><span class="star">&#9733;</span>
                <span>Dibuat Saat Dipesan</span><span class="star">&#9733;</span>
                <span>Ambil Tanpa Antre</span><span class="star">&#9733;</span>
                <span>Kesegaran Tropis</span><span class="star">&#9733;</span>
                <span>100% Buah Asli</span><span class="star">&#9733;</span>
                <span>Tanpa Pemanis Buatan</span><span class="star">&#9733;</span>
                <span>Dibuat Saat Dipesan</span><span class="star">&#9733;</span>
                <span>Ambil Tanpa Antre</span><span class="star">&#9733;</span>
                <span>Kesegaran Tropis</span><span class="star">&#9733;</span>
            </div>
        </section>

        <!-- ===== 3. CERITA OMYU — WORD REVEAL ===== -->
        <section class="story-section" id="tentang-kami">
            <div class="ambient-blob" style="width:420px;height:420px;background:rgba(36,91,61,.5);top:12%;left:-180px;"></div>
            <div class="ambient-blob" style="width:380px;height:380px;background:rgba(169,217,91,.22);bottom:8%;right:-150px;"></div>
            <div class="section-inner story-grid">
                <div class="wd-reveal">
                    <span class="eyebrow"><span class="dot"></span>Tentang OMYU</span>
                    <h2 class="section-title" style="margin:22px 0 26px;">Good Fruit.<br><span class="gradient-text gradient-text-stroke">Good Mood.</span></h2>
                    <p id="textRevealContainer" class="reveal-text" data-reveal-text="Kami percaya momen terbaik sering kali paling sederhana. Buah segar, warna cerah, dan perpaduan rasa alami membuat setiap hari terasa lebih segar. Selamat menikmati OMYU.">
                        Kami percaya momen terbaik sering kali paling sederhana. Buah segar, warna cerah, dan perpaduan rasa alami membuat setiap hari terasa lebih segar. Selamat menikmati OMYU.
                    </p>
                    <div class="trust-grid">
                        <div><strong>Dibuat Segar</strong><span>Dipers setiap hari dari buah pilihan.</span></div>
                        <div><strong>Manis Alami</strong><span>Tanpa sirup pemanis buatan.</span></div>
                        <div><strong>Higienis</strong><span>Buah dibersihkan &amp; peralatan steril.</span></div>
                    </div>
                </div>
                <div class="story-visual wd-reveal">
                    <img src="{{ asset('images/es.png') }}" alt="Kesegaran buah OMYU" loading="lazy">
                    <div class="story-visual-caption">
                        <strong>Raw Tropical Energy</strong>
                        <p>Kesegaran alami yang dibuat khusus untuk hari-harimu.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== 4. PROMO HIGHLIGHT ===== -->
        <section class="wd-promo" aria-label="Promo OMYU">
            <div class="promo-slider" id="promoSlider">
                <div class="promo-track" id="promoTrack">
                    <div class="promo-slide">
                        <div class="promo-content">
                            <span class="promo-badge">&#127856; PROMO SEGAR</span>
                            <h2 class="promo-title">Segar Setiap Hari, 100% Buah Asli</h2>
                            <p class="promo-desc">Pilih menu favoritmu dan rasakan jus segar tanpa pemanis buatan. Dibuat saat dipesan, langsung fresh!</p>
                            <a href="{{ route('pelanggan.katalog') }}" class="promo-cta magnetic-btn">Lihat Menu <span>&rarr;</span></a>
                        </div>
                        <div class="promo-visual"><img class="promo-image" src="{{ asset('images/banner/banner1.png') }}" alt="Banner Promo 1"></div>
                    </div>
                    <div class="promo-slide">
                        <div class="promo-content">
                            <span class="promo-badge">&#128293; FAVORIT PELANGGAN</span>
                            <h2 class="promo-title">Pesan Langsung, Lebih Cepat!</h2>
                            <p class="promo-desc">Klik menu, lihat detailnya, lalu pilih <strong>Tambah Keranjang</strong> atau <strong>Pesan Langsung</strong>.</p>
                            <a href="{{ route('pelanggan.katalog') }}" class="promo-cta magnetic-btn">Pesan Sekarang <span>&rarr;</span></a>
                        </div>
                        <div class="promo-visual"><img class="promo-image" src="{{ asset('images/banner/banner2.png') }}" alt="Banner Promo 2"></div>
                    </div>
                    <div class="promo-slide">
                        <div class="promo-content">
                            <span class="promo-badge">&#128154; SEHAT &amp; PRAKTIS</span>
                            <h2 class="promo-title">Ambil di Outlet, Tanpa Ribet</h2>
                            <p class="promo-desc">Pesan online, bayar, lalu ambil pesananmu di outlet OMYU. Cocok buat yang aktif dan butuh minuman sehat.</p>
                            <a href="{{ route('pelanggan.lacak') }}" class="promo-cta magnetic-btn">Lacak Pesanan <span>&rarr;</span></a>
                        </div>
                        <div class="promo-visual"><img class="promo-image" src="{{ asset('images/banner/banner3.png') }}" alt="Banner Promo 3"></div>
                    </div>
                </div>
            </div>
            <div class="promo-dots" id="promoDots" aria-label="Navigasi banner">
                <button type="button" class="promo-dot active" data-slide="0" aria-label="Banner 1"></button>
                <button type="button" class="promo-dot" data-slide="1" aria-label="Banner 2"></button>
                <button type="button" class="promo-dot" data-slide="2" aria-label="Banner 3"></button>
            </div>
        </section>

        <!-- ===== 5. REKOMENDASI — 6 MENU, GRID, FADE-UP ===== -->
        <section class="collection-section" id="menu-favorit">
            <div class="ambient-blob" style="width:360px;height:360px;background:rgba(255,163,77,.14);top:-120px;right:-80px;"></div>
            <div class="section-inner">
                <div class="section-head wd-reveal">
                    <div>
                        <span class="eyebrow"><span class="dot"></span>Paling Banyak Dipesan</span>
                        <h2 class="section-title" style="margin-top:18px;">Pilihan <span class="gradient-text gradient-text-stroke">Favoritmu.</span></h2>
                    </div>
                    <div>
                        <p class="section-intro">Enam menu terlaris dari pesanan yang sudah selesai. Langsung pesan favoritmu!</p>
                        <a href="{{ route('pelanggan.katalog') }}" class="btn-ghost-wd magnetic-btn" style="margin-top:14px;">Lihat semua menu &rarr;</a>
                    </div>
                </div>

                <div class="rekomendasi-grid">
                    @forelse($menuFavorit as $menu)
                        @php
                            $gambarUrl = $menu->gambarUrl(600);
                            $terjual = (int) ($menu->jumlah_terjual ?? 0);
                            $pilihanPotongan = [2000, 3000, 4000, 5000];
                            $potongan = $pilihanPotongan[$menu->id % count($pilihanPotongan)];
                            if ($menu->harga <= 12000 && $potongan > 3000) {
                                $potongan = 2000;
                            }
                            $strikethroughPrice = $menu->harga + $potongan;
                            $hematRibuan = round($potongan / 1000);

                            $ratingScore = $menu->bintangRataRata();
                            $bintangPenuh = (int) round($ratingScore);
                            $bintangTampil = str_repeat('★', $bintangPenuh).str_repeat('☆', 5 - $bintangPenuh);
                        @endphp
                        <article class="favorit-card">
                            @if($loop->first && $terjual > 0)
                                <span class="favorit-rank">#1 Terlaris</span>
                            @endif
                            <div class="favorit-img-box">
                                <img src="{{ $gambarUrl }}" alt="{{ $menu->nama }}" loading="lazy">
                                @if($menu->stok > 0)
                                    <div class="product-img-overlay-btn" onclick="event.stopPropagation();">
                                        @if($menu->mix_dinamis)
                                            <a href="{{ route('pelanggan.katalog', ['produk' => $menu->id, 'intent' => 'keranjang']) }}"
                                               class="btn-add-cart-enhanced btn-img-add-cart" style="text-decoration:none;">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="9" cy="21" r="1"></circle>
                                                    <circle cx="20" cy="21" r="1"></circle>
                                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                                </svg>
                                                <span>+ Keranjang</span>
                                            </a>
                                        @else
                                            <button type="button" class="btn-add-cart-enhanced btn-img-add-cart" onclick="window.tambahKeranjangAnimasi(this, event)">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="9" cy="21" r="1"></circle>
                                                    <circle cx="20" cy="21" r="1"></circle>
                                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                                </svg>
                                                <span>+ Keranjang</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <h3 class="favorit-nama">{{ $menu->nama }}</h3>
                            <div class="product-price-row" style="margin-bottom:4px;">
                                <span class="product-price-main">Rp {{ number_format($menu->harga, 0, ',', '.') }}</span>
                                <span class="product-price-strike">Rp {{ number_format($strikethroughPrice, 0, ',', '.') }}</span>
                                <span class="product-discount-tag">Hemat {{ $hematRibuan }}rb</span>
                            </div>
                            <div class="favorit-rating">{{ $bintangTampil }} {{ number_format($ratingScore, 1, ',', '.') }} ({{ $menu->jumlahUlasan() }} ulasan)</div>
                            <div class="favorit-meta">
                                <span>{{ $terjual > 0 ? $terjual.'x dipesan' : 'Menu pilihan' }}</span>
                                <span class="favorit-stok">Stok: {{ $menu->stok }} cup</span>
                            </div>
                            @if($menu->stok > 0)
                                @if($menu->mix_dinamis)
                                    <div class="favorit-order-form">
                                        <span style="font-size:10px; font-weight:700; color:#64748b;">Pilih buah dulu</span>
                                        <a href="{{ route('pelanggan.katalog', ['produk' => $menu->id, 'intent' => 'langsung']) }}"
                                           class="favorit-pesan magnetic-btn" style="text-decoration:none;">Pesan Langsung</a>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('pelanggan.keranjang.tambah') }}" class="favorit-order-form">
                                        @csrf
                                        <input type="hidden" name="produk_id" value="{{ $menu->id }}">
                                        <input type="hidden" name="langsung" value="1">
                                        <label class="qty-control">
                                            <span>Jumlah</span>
                                            <input type="number" name="qty" value="1" min="1" max="{{ $menu->stok }}" inputmode="numeric" aria-label="Jumlah {{ $menu->nama }}">
                                        </label>
                                        <button type="submit" class="favorit-pesan magnetic-btn">Pesan Langsung</button>
                                    </form>
                                @endif
                            @else
                                <div class="favorit-habis">Stok Habis</div>
                            @endif
                        </article>
                    @empty
                        <div class="favorit-kosong">Belum ada menu favorit untuk ditampilkan.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- ===== 6. STATISTIK ===== -->
        <section class="stats-section" id="statsSection">
            <div class="section-inner stats-grid">
                <div class="stat-item wd-reveal"><div class="stat-number"><span class="stat-counter" data-target="100">100</span><small>%</small></div><p>Buah Asli</p><span>Tanpa konsentrat buatan.</span></div>
                <div class="stat-item wd-reveal"><div class="stat-number"><span class="stat-counter" data-target="3">3</span></div><p>Tingkat Manis</p><span>Atur sesuai seleramu.</span></div>
                <div class="stat-item wd-reveal"><div class="stat-number"><span class="stat-counter" data-target="6">6</span></div><p>Menu Rekomendasi</p><span>Pilihan terlaris pelanggan.</span></div>
                <div class="stat-item wd-reveal"><div class="stat-number"><span class="stat-counter" data-target="15">15</span><small>menit</small></div><p>Ambil Kilat</p><span>Pesan, bayar, lalu ambil.</span></div>
            </div>
        </section>

        <!-- ===== 7. PENGALAMAN — TESTIMONIAL ===== -->
        <section class="experience-section">
            <div class="section-inner">
                <div class="section-head wd-reveal">
                    <div>
                        <span class="eyebrow"><span class="dot"></span>Our Experience</span>
                        <h2 class="section-title" style="margin-top:18px;">Kata <span class="gradient-text gradient-text-stroke">Mereka.</span></h2>
                    </div>
                    <p class="section-intro">Cerita singkat dari pelanggan yang sudah merasakan kesegaran OMYU.</p>
                </div>
                <div class="testimonial-viewport wd-reveal">
                    <div class="testimonial-track" id="testimonialTrack">
                        <div class="testimonial-slide">
                            <p class="testimonial-quote">"Rasanya benar-benar segar, manisnya pas banget. Pesan online lalu ambil di booth, nggak perlu antre."</p>
                        </div>
                        <div class="testimonial-slide">
                            <p class="testimonial-quote">"Pilihan menu favoritnya banyak, semua enak. Anak-anak suka banget sama yang warna-warni."</p>
                        </div>
                        <div class="testimonial-slide">
                            <p class="testimonial-quote">"Proses pesan sampai ambil cepat. Jusnya dibuat saat dipesan, jadi rasanya tetap fresh."</p>
                        </div>
                    </div>
                </div>
                <div class="slider-controls">
                    <div class="slider-dots" id="testimonialDots"></div>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <span id="testCounterDisplay" style="font-size:11px;letter-spacing:.18em;color:var(--wd-kiwi);font-weight:800;">01</span>
                        <div class="slider-arrows">
                            <button type="button" id="testPrevBtn" class="slider-arrow" aria-label="Sebelumnya">&larr;</button>
                            <button type="button" id="testNextBtn" class="slider-arrow" aria-label="Berikutnya">&rarr;</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== 8. KONTAK & MUTU ===== -->
        <section class="contact-section" id="kontak">
            <div class="section-inner">
                <div class="section-head wd-reveal">
                    <div>
                        <span class="eyebrow"><span class="dot"></span>Hubungi Kami</span>
                        <h2 class="section-title" style="margin-top:18px;">Kunjungi <span class="gradient-text" style="background:linear-gradient(90deg,#FFFFFF 0%,#E6F3CF 50%,#FFFFFF 100%);-webkit-background-clip:text;background-clip:text;color:transparent;">OMYU.</span></h2>
                    </div>
                    <p class="section-intro">Temukan segelas kesegaran alami di booth kami, atau hubungi tim untuk pesanan katering dan acara spesial.</p>
                </div>

                <div class="contact-grid">
                    <div class="contact-card">
                        <h3>Booth &amp; Informasi</h3>
                        <p>Pesan online, bayar, lalu ambil pesananmu di outlet OMYU. Kami siap membantu kebutuhan acaramu.</p>
                        <div class="trust-grid" style="margin-top:20px;padding-top:18px;">
                            <div><strong>Pemesanan</strong><span>Langsung dari aplikasi.</span></div>
                            <div><strong>Katering</strong><span>Hubungi tim OMYU.</span></div>
                            <div><strong>Lacak</strong><span>Pantau pesananmu.</span></div>
                        </div>
                        <a href="https://wa.me/6285807106570?text=Halo%20OMYU,%20saya%20ingin%20tanya%20menu" target="_blank" rel="noopener noreferrer" class="btn-ghost-wd magnetic-btn" style="margin-top:22px;">Hubungi via WhatsApp &rarr;</a>
                    </div>

                    <div class="contact-card">
                        <h3>Standar Mutu OMYU</h3>
                        <div class="mutu-list">
                            <div class="mutu-item-row"><span class="mutu-check">&#10003;</span><div><strong>Tanpa Sirup Pemanis Buatan:</strong> Rasa manis alami dari kematangan buah atau madu alami.</div></div>
                            <div class="mutu-item-row"><span class="mutu-check">&#10003;</span><div><strong>Higienis Booth Terjaga:</strong> Buah dicuci bersih dengan ozone water dan peralatan steril.</div></div>
                            <div class="mutu-item-row"><span class="mutu-check">&#10003;</span><div><strong>Kesegaran Terjamin:</strong> Disajikan langsung dengan bahan berkualitas terbaik.</div></div>
                        </div>
                        <div class="mutu-sosmed" style="margin-top:20px;">
                            <span class="mutu-sosmed-label">IKUTI KAMI:</span>
                            <a href="https://www.instagram.com/omyu.official/" target="_blank" rel="noopener noreferrer" class="sosmed-link"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 0C8.74 0 8.333.015 7.053.072 5.775.132 4.905.333 4.14.63c-.789.306-1.459.717-2.126 1.384S.935 3.35.63 4.14C.333 4.905.131 5.775.072 7.053.012 8.333 0 8.74 0 12s.015 3.667.072 4.947c.06 1.277.261 2.148.558 2.913.306.788.717 1.459 1.384 2.126.667.666 1.336 1.079 2.126 1.384.766.296 1.636.499 2.913.558C8.333 23.988 8.74 24 12 24s3.667-.015 4.947-.072c1.277-.06 2.148-.262 2.913-.558.788-.306 1.459-.718 2.126-1.384.666-.667 1.079-1.335 1.384-2.126.296-.765.499-1.636.558-2.913.06-1.28.072-1.687.072-4.947s-.015-3.667-.072-4.947c-.06-1.277-.262-2.149-.558-2.913-.306-.789-.718-1.459-1.384-2.126C21.319 1.347 20.651.935 19.86.63c-.765-.297-1.636-.499-2.913-.558C15.667.012 15.26 0 12 0zm0 2.16c3.203 0 3.585.016 4.85.071 1.17.055 1.805.249 2.227.415.562.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.057 1.266.07 1.646.07 4.85s-.015 3.585-.074 4.85c-.061 1.17-.256 1.805-.421 2.227-.224.562-.479.96-.899 1.382-.419.419-.824.679-1.38.896-.42.164-1.065.36-2.235.413-1.274.057-1.649.07-4.859.07-3.211 0-3.586-.015-4.859-.074-1.171-.061-1.816-.256-2.236-.421-.569-.224-.96-.479-1.379-.899-.421-.419-.69-.824-.9-1.38-.165-.42-.359-1.065-.42-2.235-.045-1.26-.061-1.649-.061-4.844 0-3.196.016-3.586.061-4.861.061-1.17.255-1.814.42-2.234.21-.57.479-.96.9-1.381.419-.419.81-.689 1.379-.898.42-.166 1.051-.361 2.221-.421 1.275-.045 1.65-.06 4.859-.06l.045.03zm0 3.678a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm7.846-10.405a1.441 1.441 0 01-2.882 0 1.441 1.441 0 012.882 0z"/></svg>&#64;omyu.official</a>
                            <a href="https://www.tiktok.com/@omyu.official" target="_blank" rel="noopener noreferrer" class="sosmed-link"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.07-12.07z"/></svg>&#64;omyu.official</a>
                            <a href="https://www.facebook.com/omyu.official/" target="_blank" rel="noopener noreferrer" class="sosmed-link"><svg class="social-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>OMYU Official</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== 9. LOKASI ===== -->
        <section class="contact-section location-section" id="lokasi">
            <div class="section-inner">
                <div class="section-head wd-reveal">
                    <div>
                        <span class="eyebrow"><span class="dot"></span>Lokasi Kami</span>
                        <h2 class="section-title" style="margin-top:18px;">Temukan <span class="gradient-text" style="background:linear-gradient(90deg,#FFFFFF 0%,#E6F3CF 50%,#FFFFFF 100%);-webkit-background-clip:text;background-clip:text;color:transparent;">OMYU.</span></h2>
                    </div>
                    <p class="section-intro">Mampir ke booth kami untuk segelas kesegaran alami, atau cari lokasi OMYU terdekat dari kamu.</p>
                </div>

                <div class="contact-card location-map-card wd-reveal">
                    <h3>Peta Lokasi</h3>
                    <div class="location-map">
                        <iframe src="https://maps.google.com/maps?q=-8.1196411,111.8944331&amp;hl=id&amp;z=17&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi OMYU" allowfullscreen></iframe>
                    </div>
                    <a href="https://www.google.com/maps/place/OMYU+JUICE/@-8.1196411,111.8944331,17z/data=!3m1!4b1!4m6!3m5!1s0x2e78e3f3508e3485:0xc1a63db6c0e495!8m2!3d-8.1196411!4d111.8944331!16s%2Fg%2F11nqsg9dmy?entry=ttu&amp;g_ep=EgoyMDI2MTEyMy4wIKXMDSoASAFQAw%3D%3D" class="btn-ghost-wd magnetic-btn btn-lokasi" target="_blank" rel="noopener noreferrer">Buka di Google Maps &rarr;</a>
                </div>
            </div>
        </section>

        <footer class="site-footer">
            <div class="footer-inner">
                <div><strong><img src="{{ asset('images/logo_icon.png') }}" alt="O" class="footer-brand-o">MYU</strong><span>Good Fruit. Good Mood.</span></div>
                <div><span>100% buah murni &middot; dibuat segar setiap hari.</span></div>
                <div><a href="{{ route('pelanggan.katalog') }}">Menu</a> &middot; <a href="{{ route('pelanggan.lacak') }}">Lacak Pesanan</a></div>
            </div>
        </footer>
    </main>

    <!-- Floating Bottom Navigation (Mobile Only) -->
    <nav class="mobile-bottom-nav" aria-label="Navigasi mobile">
        <a href="/" class="mobile-nav-item active" data-menu-aktif="beranda">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
            <span class="mobile-nav-label">Beranda</span>
        </a>
        <a href="{{ route('pelanggan.katalog') }}" class="mobile-nav-item">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6l-2 14H8L6 6h12z"></path><line x1="4" y1="6" x2="20" y2="6"></line><line x1="10" y1="2" x2="14" y2="6"></line></svg>
            <span class="mobile-nav-label">Menu</span>
        </a>
        <a href="#tentang-kami" class="mobile-nav-item" data-menu-aktif="tentang-kami">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            <span class="mobile-nav-label">Tentang Kami</span>
        </a>
        <a href="{{ route('pelanggan.lacak') }}" class="mobile-nav-item {{ request()->routeIs('pelanggan.lacak') ? 'active' : '' }}">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><path d="M8 11h6"></path></svg>
            <span class="mobile-nav-label">Lacak</span>
        </a>
        <a href="#kontak" class="mobile-nav-item">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
            <span class="mobile-nav-label">Kontak</span>
        </a>
    </nav>
    <script src="{{ asset('js/pelanggan-web3d.js') }}?v={{ filemtime(public_path('js/pelanggan-web3d.js')) }}"></script>
    <script src="{{ asset('js/pelanggan-anim.js') }}?v={{ filemtime(public_path('js/pelanggan-anim.js')) }}"></script>
    <script>
        (function () {
            const track = document.getElementById('promoTrack');
            const slider = document.getElementById('promoSlider');
            if (!track || !slider) return;
            const slides = Array.from(track.children).filter((child) => child.classList.contains('promo-slide'));
            const dots = Array.from(document.querySelectorAll('.promo-dot'));
            let index = 0;
            let timer = null;

            function render() {
                track.style.transform = 'translateX(-' + (index * 100) + '%)';
                dots.forEach((d, i) => d.classList.toggle('active', i === index));
            }
            function goTo(i) {
                index = (i + slides.length) % slides.length;
                render();
            }
            function start() {
                stop();
                timer = setInterval(() => goTo(index + 1), 4000);
            }
            function stop() {
                if (timer) clearInterval(timer);
                timer = null;
            }

            dots.forEach((dot) => dot.addEventListener('click', () => { goTo(parseInt(dot.dataset.slide, 10) || 0); start(); }));
            slider.addEventListener('mouseenter', stop);
            slider.addEventListener('mouseleave', start);
            slider.addEventListener('touchstart', stop, { passive: true });
            slider.addEventListener('touchend', start, { passive: true });

            render();
            start();
        })();

        (function () {
            const menuKontekstual = document.querySelectorAll('[data-menu-aktif]');
            const tautanTentangKami = document.querySelectorAll('a[href="#tentang-kami"]');
            const bagianTentangKami = document.getElementById('tentang-kami');
            let penggunaSudahScroll = konteksSaatIni() === 'tentang-kami';

            function terapkanMenuAktif(konteks) {
                menuKontekstual.forEach((menu) => {
                    const aktif = menu.dataset.menuAktif === konteks;
                    menu.classList.toggle('active', aktif);

                    if (aktif) {
                        menu.setAttribute('aria-current', 'location');
                    } else {
                        menu.removeAttribute('aria-current');
                    }
                });
            }

            function konteksSaatIni() {
                return window.location.hash === '#tentang-kami' ? 'tentang-kami' : 'beranda';
            }

            function konteksDariPosisiScroll() {
                const batas = bagianTentangKami.getBoundingClientRect();
                const terlihat = batas.top < window.innerHeight - 100 && batas.bottom > 80;

                return terlihat ? 'tentang-kami' : 'beranda';
            }

            terapkanMenuAktif(konteksSaatIni());

            window.addEventListener('scroll', () => {
                if (window.scrollY > 0) {
                    penggunaSudahScroll = true;
                }
            }, { passive: true });

            window.addEventListener('hashchange', () => {
                penggunaSudahScroll = true;
                terapkanMenuAktif(konteksSaatIni());
            });

            tautanTentangKami.forEach((tautan) => {
                tautan.addEventListener('click', () => {
                    penggunaSudahScroll = true;
                    terapkanMenuAktif('tentang-kami');
                });
            });

            if (!bagianTentangKami) {
                return;
            }

            if (!('IntersectionObserver' in window)) {
                window.addEventListener('scroll', () => {
                    if (penggunaSudahScroll) {
                        terapkanMenuAktif(konteksDariPosisiScroll());
                    }
                }, { passive: true });
                return;
            }

            const pengamatBagian = new IntersectionObserver((entries) => {
                if (!penggunaSudahScroll) {
                    return;
                }

                terapkanMenuAktif(entries[0].isIntersecting ? 'tentang-kami' : 'beranda');
            }, { rootMargin: '-80px 0px -100px 0px', threshold: 0.2 });

            pengamatBagian.observe(bagianTentangKami);
        })();
    </script>
</body>
</html>
