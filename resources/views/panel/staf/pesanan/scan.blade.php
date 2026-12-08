@extends('layouts.staf')

@section('title', 'Scan QR Pengambilan')

@section('styles')
<style>
    .scan-wrap { display: grid; gap: 16px; }
    .scan-hero { background: linear-gradient(135deg,#0f5132,#198754); color: #fff; border-radius: 18px; padding: 20px; }
    .scan-hero h1 { font-size: 20px; font-weight: 900; }
    .scan-hero p { font-size: 13px; opacity: .85; margin-top: 4px; }
    .scan-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px; }
    .scan-card h2 { font-size: 15px; font-weight: 800; color: #153e2b; margin-bottom: 12px; }
    .btn-scan, .btn-confirm { border: 0; border-radius: 11px; padding: 12px 16px; font-weight: 800; cursor: pointer; font-size: 14px; }
    .btn-scan { background: #198754; color: #fff; width: 100%; }
    .btn-confirm { background: #0f5132; color: #fff; width: 100%; margin-top: 12px; }
    .scan-manual { display: flex; gap: 8px; margin-top: 12px; }
    .scan-manual input { flex: 1; min-width: 0; border: 1px solid #d7e4dc; border-radius: 10px; padding: 11px 12px; font-size: 13px; outline: none; }
    .scan-manual button { border: 1px solid #198754; background: #eaf8ef; color: #0f5132; border-radius: 10px; padding: 0 14px; font-weight: 800; cursor: pointer; }
    .scan-result { margin-top: 14px; border-radius: 14px; padding: 14px; font-size: 13px; display: none; }
    .scan-result.show { display: block; }
    .scan-result.valid { background: #eaf8ef; border: 1px solid #bbf7d0; color: #14532d; }
    .scan-result.invalid { background: #fff1f1; border: 1px solid #fecaca; color: #991b1b; }
    .scan-result h3 { font-size: 15px; font-weight: 900; margin-bottom: 8px; }
    .scan-row { display: flex; justify-content: space-between; gap: 12px; padding: 5px 0; border-bottom: 1px dashed rgba(0,0,0,.08); }
    .scan-row:last-child { border-bottom: 0; }
    .scan-list { display: grid; gap: 8px; }
    .scan-list-item { display: flex; justify-content: space-between; gap: 10px; border: 1px solid #e2e8f0; border-radius: 12px; padding: 11px 12px; font-size: 12px; color: #334155; }
    .scan-list-item strong { color: #0f172a; }
    .scan-empty { font-size: 13px; color: #64748b; text-align: center; padding: 18px 0; }
    @media (min-width: 768px) { .scan-wrap { grid-template-columns: 1.2fr 1fr; align-items: start; } }
</style>
@endsection

@section('content')
<div class="scan-wrap">
    <section class="scan-hero">
        <h1>Scan QR Pengambilan</h1>
        <p>Validasi barcode / QR pesanan pelanggan sebelum menyerahkan minuman. Mendukung alat scan USB maupun kamera.</p>
    </section>

    <section class="scan-card">
        <h2>Pemindai Barcode / QR</h2>
        <button type="button" class="btn-scan" id="bukaQr">Buka Scanner Kamera / USB</button>
        <form class="scan-manual" id="formToken">
            <input type="text" id="tokenManual" placeholder="Scan dengan alat scan atau ketik kode pesanan" autocomplete="off" autofocus>
            <button type="submit">Validasi</button>
        </form>

        <div class="scan-result" id="hasilScan"></div>
        <button type="button" class="btn-confirm" id="konfirmasiAmb" style="display:none">Konfirmasi Pengambilan</button>
    </section>

    <section class="scan-card">
        <h2>Pesanan Siap Diambil ({{ $siapDiambil->count() }})</h2>
        <div class="scan-list">
            @forelse($siapDiambil as $item)
                <div class="scan-list-item">
                    <div>
                        <strong>#{{ $item->kode_pesanan }}</strong><br>
                        {{ $item->nama_pembeli }}
                    </div>
                    <span>{{ $item->itemPesanan->sum('jumlah') }} cup</span>
                </div>
            @empty
                <div class="scan-empty">Belum ada pesanan siap diambil.</div>
            @endforelse
        </div>
    </section>
</div>
@endsection

@section('scripts')
<script>
    // Halaman scan QR sengaja tidak memakai auto-refresh.
    window.OMYU_SOFT_REFRESH = false;
</script>
<script>
(function () {
    const hasil = document.getElementById('hasilScan');
    const tombolKonfirmasi = document.getElementById('konfirmasiAmb');
    const inputToken = document.getElementById('tokenManual');
    let tokenAktif = '';

    function teks(nilai) {
        return nilai === null || nilai === undefined || nilai === '' ? '-' : String(nilai);
    }

    function tampilkanPesan(judul, baris) {
        hasil.replaceChildren();
        const heading = document.createElement('h3');
        heading.textContent = judul;
        hasil.appendChild(heading);

        (Array.isArray(baris) ? baris : [baris]).forEach(function (isi) {
            const div = document.createElement('div');
            div.textContent = teks(isi);
            hasil.appendChild(div);
        });
    }

    function buatBaris(label, nilai) {
        const baris = document.createElement('div');
        baris.className = 'scan-row';
        const kiri = document.createElement('span');
        kiri.textContent = label;
        const kanan = document.createElement('strong');
        kanan.textContent = teks(nilai);
        baris.append(kiri, kanan);

        return baris;
    }

    function tampilkanHasil(data) {
        hasil.className = 'scan-result show ' + (data.valid ? 'valid' : 'invalid');

        if (!data.valid) {
            tokenAktif = '';
            tombolKonfirmasi.style.display = 'none';
            tampilkanPesan('QR tidak valid', data.alasan || 'QR tidak dapat diverifikasi.');
            return;
        }

        const p = data.pesanan;
        tokenAktif = inputToken.value.trim();
        const items = (p.items || []).map(function (item) {
            return teks(item.nama) + ' × ' + teks(item.jumlah);
        }).join(', ');

        hasil.replaceChildren();
        const heading = document.createElement('h3');
        heading.textContent = '# ' + teks(p.kode_pesanan);
        hasil.appendChild(heading);
        hasil.append(
            buatBaris('Pelanggan', p.nama_pembeli),
            buatBaris('Produk', items),
            buatBaris('Total', 'Rp ' + Number(p.total).toLocaleString('id-ID')),
            buatBaris('Pembayaran', p.status_pembayaran),
            buatBaris('Status pesanan', p.status_pesanan),
            buatBaris('Produksi', p.status_produksi),
            buatBaris('Pengambilan', p.status_pengambilan)
        );
        tombolKonfirmasi.style.display = 'block';
    }

    async function validasi(token) {
        inputToken.value = token;
        hasil.className = 'scan-result show';
        tampilkanPesan('Memvalidasi QR...', 'Mohon tunggu sebentar.');

        let data = { valid: false, alasan: 'Gagal memvalidasi QR. Silakan coba lagi.' };

        try {
            const response = await fetch('{{ route('panel.staf.pesanan.scan.validasi') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ token: token }),
            });

            try {
                const hasilServer = await response.json();

                if (response.ok || hasilServer.valid === false) {
                    data = hasilServer;
                }
            } catch (error) {
                data = { valid: false, alasan: 'Respons server tidak valid. Silakan coba lagi.' };
            }
        } catch (error) {
            data = { valid: false, alasan: 'Gagal menghubungi server. Periksa koneksi lalu coba lagi.' };
        }

        window.scanPesananId = data.valid ? data.pesanan.id : null;
        window.scanKodePesanan = data.valid ? data.pesanan.kode_pesanan : '';
        tampilkanHasil(data);
    }

    document.getElementById('bukaQr').addEventListener('click', function () {
        if (!window.StafScanner || typeof window.StafScanner.bukaQr !== 'function') {
            inputToken.focus();
            return;
        }

        window.StafScanner.bukaQr({
            onResult: function (token) { validasi(token); },
        });
    });

    document.getElementById('formToken').addEventListener('submit', function (event) {
        event.preventDefault();
        if (inputToken.value.trim()) {
            validasi(inputToken.value.trim());
        }
    });

    tombolKonfirmasi.addEventListener('click', function () {
        if (!tokenAktif || !window.scanPesananId) {
            return;
        }

        window.bukaKonfirmasiModal({
            judul: 'Konfirmasi Pengambilan?',
            pesan: 'Apakah Anda yakin ingin menutup pesanan ' + (window.scanKodePesanan || '') + ' dan menyerahkannya ke pembeli?',
            kodePesanan: window.scanKodePesanan || '',
            teksKonfirmasi: 'Ya, Serahkan',
            tipe: 'success',
            onConfirm: async function () {
                tombolKonfirmasi.disabled = true;

                try {
                    const response = await fetch('{{ route('panel.staf.pesanan.terima-qr', '__ID__') }}'.replace('__ID__', window.scanPesananId), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ token: tokenAktif }),
                    });

                    const data = await response.json();
                    window.tutupKonfirmasiModal();

                    if (data.valid) {
                        hasil.className = 'scan-result show valid';
                        tampilkanPesan('Pengambilan berhasil', [
                            'Pesanan ' + teks(data.pesanan.kode_pesanan) + ' selesai pada ' + teks(data.pesanan.diselesaikan_pada) + '.',
                            'Membuka struk penyerahan...',
                        ]);
                        tombolKonfirmasi.style.display = 'none';
                        setTimeout(function () { window.location.href = data.struk_url; }, 1200);
                        return;
                    }

                    tampilkanHasil(data);
                } catch (error) {
                    window.tutupKonfirmasiModal();
                    tampilkanHasil({ valid: false, alasan: 'Gagal menghubungi server. Silakan coba lagi.' });
                }

                tombolKonfirmasi.disabled = false;
            }
        });
    });

    window.scanPesananId = null;
    window.scanKodePesanan = '';

    const tokenAwal = new URLSearchParams(window.location.search).get('token');
    if (tokenAwal) {
        validasi(tokenAwal);
    }
})();
</script>
@endsection
