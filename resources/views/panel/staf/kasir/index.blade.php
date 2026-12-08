@extends('layouts.staf')

@section('title', 'Kasir POS - Penjualan Langsung')

@section('styles')
<style>
    .kasir-head { display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; align-items: flex-start; margin-bottom: 14px; }
    .kasir-head h1 { font-size: 20px; font-weight: 900; color: #0f172a; }
    .kasir-head p { font-size: 12px; color: #64748b; margin-top: 3px; }
    .head-link { font-size: 12px; font-weight: 800; color: #15803d; text-decoration: none; background: #eaf8ef; border-radius: 10px; padding: 8px 12px; }

    .pos-layout { display: grid; gap: 16px; align-items: start; }
    .menu-panel, .cart-panel { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 14px; }

    .status-pesan { min-height: 18px; margin-top: 8px; font-size: 12px; font-weight: 700; color: #64748b; }
    .status-pesan.sukses { color: #15803d; }
    .status-pesan.error { color: #b91c1c; }

    .kategori-tabs { display: flex; gap: 7px; overflow-x: auto; padding-bottom: 6px; margin: 12px 0; scrollbar-width: none; }
    .kategori-tabs::-webkit-scrollbar { display: none; }
    .kategori-tab { flex-shrink: 0; text-decoration: none; font-size: 11px; font-weight: 800; color: #475569; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 999px; padding: 6px 12px; }
    .kategori-tab.active { background: #198754; color: #ffffff; border-color: #198754; }

    .cari-form { display: flex; gap: 8px; margin-bottom: 12px; }
    .cari-form input { flex: 1; min-width: 0; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 12px; font-size: 13px; outline: none; font-family: inherit; }
    .cari-form input:focus { border-color: #198754; }
    .cari-form button { border: 0; border-radius: 10px; background: #eaf8ef; color: #166534; padding: 0 14px; font-size: 12px; font-weight: 800; cursor: pointer; }

    .menu-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .menu-card { text-align: left; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 13px; padding: 10px; cursor: pointer; font-family: inherit; transition: .15s; }
    .menu-card:hover:not(.menu-card-habis) { border-color: #198754; box-shadow: 0 4px 12px rgba(15, 81, 50, .08); }
    .menu-card-habis { opacity: .55; cursor: not-allowed; }
    .menu-img { width: 100%; height: 88px; object-fit: cover; border-radius: 9px; margin-bottom: 8px; background: #f1f5f9; }
    .menu-nama { font-size: 13px; font-weight: 800; color: #0f172a; line-height: 1.3; }
    .menu-harga { font-size: 14px; font-weight: 900; color: #15803d; margin-top: 6px; }
    .varian-select { width: 100%; margin-top: 7px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 5px 7px; font-size: 11px; font-weight: 700; color: #334155; background: #f8fafc; font-family: inherit; outline: none; }
    .varian-select:focus { border-color: #198754; }
    .menu-stok { font-size: 10px; font-weight: 800; margin-top: 4px; }
    .stok-tersedia { color: #16a34a; }
    .stok-menipis { color: #d97706; }
    .stok-habis { color: #dc2626; }
    .menu-badge-mix { display: inline-block; margin-top: 5px; border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-size: 10px; font-weight: 900; padding: 2px 7px; }

    #posMixModal { position: fixed; inset: 0; z-index: 99990; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .58); overflow-y: auto; }
    #posMixModal.show { display: flex; }
    #posMixModal .pos-mix-dialog { position: relative; width: min(100%, 540px); max-height: calc(100vh - 32px); overflow-y: auto; background: #ffffff; border-radius: 18px; padding: 20px; box-shadow: 0 24px 70px rgba(15, 23, 42, .28); }
    #posMixModal .pos-mix-close { position: absolute; top: 10px; right: 12px; width: 30px; height: 30px; border: 0; border-radius: 999px; background: #f1f5f9; color: #475569; font-size: 20px; line-height: 1; font-weight: 900; cursor: pointer; }
    #posMixModal .pos-mix-head { padding-right: 34px; margin-bottom: 14px; }
    #posMixModal .pos-mix-chip { display: inline-block; border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-size: 10px; font-weight: 900; padding: 3px 8px; margin-bottom: 7px; }
    #posMixModal .pos-mix-head h3 { font-size: 18px; font-weight: 900; color: #0f172a; }
    #posMixModal .pos-mix-head p { font-size: 12px; color: #64748b; margin-top: 3px; }
    #posMixModal .pos-mix-field { margin-bottom: 12px; }
    #posMixModal .pos-mix-field > label { display: block; font-size: 11px; font-weight: 800; color: #475569; margin-bottom: 5px; }
    #posMixModal .pos-mix-field select,
    #posMixModal .pos-mix-field input { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 11px; font-size: 13px; font-family: inherit; font-weight: 700; color: #0f172a; outline: none; background: #f8fafc; }
    #posMixModal .pos-mix-field select:focus,
    #posMixModal .pos-mix-field input:focus { border-color: #198754; }
    #posMixModal .pos-mix-picker-wrap { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; margin-bottom: 12px; }
    #posMixModal .mix-buah-picker { margin: 0; }
    #posMixModal .mix-buah-header { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
    #posMixModal .mix-buah-title { font-size: 12px; font-weight: 900; color: #0f172a; }
    #posMixModal .mix-buah-status { border-radius: 999px; background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1; padding: 3px 8px; font-size: 10px; font-weight: 800; }
    #posMixModal .mix-buah-status.is-valid { background: #dcfce7; color: #166534; border-color: #86efac; }
    #posMixModal .mix-buah-list { display: flex; flex-wrap: wrap; gap: 8px; }
    #posMixModal .mix-buah-option { display: inline-flex; align-items: center; gap: 6px; padding: 7px 11px; border-radius: 999px; background: #ffffff; border: 1.5px solid #cbd5e1; color: #0f172a; font-size: 12px; font-weight: 800; cursor: pointer; transition: .15s; }
    #posMixModal .mix-buah-option:has(input:checked) { background: #dcfce7; border-color: #22c55e; color: #14532d; }
    #posMixModal .mix-buah-option input { width: 14px; height: 14px; accent-color: #198754; }
    #posMixModal .mix-buah-option.is-habis { background: #f1f5f9; border-color: #e2e8f0; color: #94a3b8; cursor: not-allowed; opacity: .8; }
    #posMixModal .mix-buah-harga { color: #15803d; font-weight: 900; }
    #posMixModal .mix-buah-habis { color: #dc2626; font-weight: 800; }
    #posMixModal .mix-buah-kosong { font-size: 12px; color: #64748b; }
    #posMixModal .mix-buah-error { margin-top: 8px; padding: 8px 10px; border-radius: 8px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px; font-weight: 700; }
    #posMixModal .mix-buah-hint { display: block; margin-top: 8px; color: #64748b; font-size: 10px; line-height: 1.5; }
    #posMixModal .pos-mix-row { display: grid; grid-template-columns: 110px 1fr; gap: 10px; align-items: end; }
    #posMixModal .pos-mix-summary { border: 1px dashed #86efac; background: #f0fdf4; border-radius: 11px; padding: 10px 12px; }
    #posMixModal .pos-mix-summary span { display: block; font-size: 10px; font-weight: 800; color: #64748b; }
    #posMixModal .pos-mix-summary strong { display: block; margin-top: 2px; font-size: 18px; font-weight: 900; color: #166534; }
    #posMixModal .pos-mix-error { margin-top: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 9px; padding: 9px 11px; font-size: 12px; font-weight: 700; }
    #posMixModal .pos-mix-actions { display: grid; grid-template-columns: 1fr 1.4fr; gap: 9px; margin-top: 14px; }
    #posMixModal .pos-mix-actions button { border: 0; border-radius: 11px; padding: 11px 12px; font-family: inherit; font-size: 12px; font-weight: 900; cursor: pointer; }
    #posMixModal .pos-mix-btn-cancel { background: #f1f5f9; color: #475569; }
    #posMixModal .pos-mix-btn-add { background: #198754; color: #ffffff; }
    #posMixModal .pos-mix-btn-add:disabled { background: #cbd5e1; color: #f8fafc; cursor: not-allowed; }
    @media (max-width: 520px) {
        #posMixModal .pos-mix-row { grid-template-columns: 1fr; }
        #posMixModal .pos-mix-actions { grid-template-columns: 1fr; }
    }

    .cart-head { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 10px; }
    .cart-head h2 { font-size: 15px; font-weight: 900; color: #0f172a; }
    .btn-kosongkan { border: 0; background: none; color: #dc2626; font-size: 11px; font-weight: 800; cursor: pointer; }
    #cartItemsList { min-height: 70px; max-height: 280px; overflow-y: auto; }
    .cart-empty { text-align: center; color: #94a3b8; font-size: 12px; padding: 28px 0; }
    .cart-item { display: flex; justify-content: space-between; gap: 8px; padding: 9px 0; border-bottom: 1px solid #f1f5f9; }
    .cart-item-name { font-size: 12px; font-weight: 800; color: #0f172a; }
    .cart-item-price { font-size: 11px; color: #64748b; margin-top: 2px; }
    .cart-qty { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .btn-qty { width: 25px; height: 25px; border: 0; border-radius: 7px; background: #e8f5e9; color: #166534; font-weight: 900; cursor: pointer; }
    .cart-qty span { min-width: 18px; text-align: center; font-size: 12px; font-weight: 800; }
    .btn-hapus-item { height: 25px; border: 0; border-radius: 7px; background: #fef2f2; color: #dc2626; padding: 0 7px; font-family: inherit; font-size: 10px; font-weight: 800; cursor: pointer; }

    .ringkasan { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 11px; padding: 11px; margin: 12px 0; }
    .ringkasan-row { display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; color: #475569; padding: 3px 0; }
    .ringkasan-row.final { font-size: 16px; font-weight: 900; color: #0f5132; border-top: 1px dashed #cbd5e1; margin-top: 6px; padding-top: 8px; }

    .field { margin-bottom: 10px; }
    .field label { display: block; font-size: 11px; font-weight: 800; color: #475569; margin-bottom: 4px; }
    .field input, .field select, .field textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 9px; padding: 9px 10px; font-size: 13px; font-family: inherit; outline: none; }
    .field input:focus, .field select:focus, .field textarea:focus { border-color: #198754; }
    .field-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .wajib { color: #dc2626; }
    .quick-cash { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 7px; }
    .btn-cash { border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 8px; padding: 5px 9px; font-size: 11px; font-weight: 800; cursor: pointer; }
    .kembalian-row { display: flex; justify-content: space-between; margin-top: 9px; font-size: 13px; font-weight: 900; color: #166534; }
    .form-error { display: none; background: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 9px; padding: 9px 11px; font-size: 12px; font-weight: 700; margin-bottom: 10px; }
    .form-error.show { display: block; }
    .btn-simpan { width: 100%; border: 0; border-radius: 11px; background: #198754; color: #ffffff; padding: 12px; font-size: 14px; font-weight: 900; cursor: pointer; }
    .btn-simpan:disabled { background: #cbd5e1; cursor: not-allowed; }

    @media (min-width: 768px) {
        .pos-layout { grid-template-columns: 1.35fr 1fr; gap: 20px; }
        .menu-panel, .cart-panel { padding: 18px; }
        .cart-panel { position: sticky; top: 20px; }
    }
</style>
@endsection

@section('content')
<div class="kasir-head">
    <div>
        <h1>Kasir POS - Penjualan Langsung</h1>
        <p>Catat penjualan di outlet, hitung kembalian, dan potong stok secara otomatis.</p>
    </div>
    <a href="{{ route('panel.staf.pesanan.index') }}" class="head-link">Pesanan Masuk</a>
</div>

<div class="pos-layout">
    <section class="menu-panel">
        <div class="status-pesan" id="statusPesan" role="status"></div>

        <div class="kategori-tabs">
            <a href="{{ route('panel.staf.kasir.index') }}" class="kategori-tab {{ ! request('kategori_id') ? 'active' : '' }}">Semua Kategori</a>
            @foreach($kategoriList as $kategori)
                <a href="{{ route('panel.staf.kasir.index', ['kategori_id' => $kategori->id]) }}" class="kategori-tab {{ request('kategori_id') == $kategori->id ? 'active' : '' }}">{{ $kategori->nama }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('panel.staf.kasir.index') }}" class="cari-form">
            @if(request('kategori_id'))
                <input type="hidden" name="kategori_id" value="{{ request('kategori_id') }}">
            @endif
            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama menu...">
            <button type="submit">Cari</button>
        </form>

        <div class="menu-grid" id="menuGrid">
            @forelse($daftarProduk as $produk)
                @php
                    $stokHabis = $produk->stok <= 0;
                    $kelasStok = $stokHabis ? 'stok-habis' : ($produk->stok <= 5 ? 'stok-menipis' : 'stok-tersedia');
                @endphp
                <div class="menu-card {{ $stokHabis ? 'menu-card-habis' : '' }}" role="button"
                     tabindex="{{ $stokHabis ? -1 : 0 }}" aria-disabled="{{ $stokHabis ? 'true' : 'false' }}"
                     data-id="{{ $produk->id }}" data-nama="{{ $produk->nama }}" data-harga="{{ $produk->harga }}" data-stok="{{ $produk->stok }}"
                     data-mix="{{ $produk->mix_dinamis ? '1' : '0' }}">
                    @if($produk->gambar)
                        <img class="menu-img" src="{{ $produk->gambarUrl(400) }}" alt="{{ $produk->nama }}">
                    @endif
                    <div class="menu-nama">{{ $produk->nama }}</div>
                    @if($produk->mix_dinamis)
                        <div class="menu-badge-mix">Mix 2–3 buah</div>
                    @endif
                    @if($produk->varian->isNotEmpty())
                        <select class="varian-select" aria-label="Varian {{ $produk->nama }}" {{ $stokHabis ? 'disabled' : '' }}>
                            @foreach($produk->varian as $varian)
                                <option value="{{ $varian->id }}" data-nama="{{ $varian->nama }}" data-harga="{{ $varian->harga }}">
                                    {{ $varian->nama }} — Rp {{ number_format($varian->harga, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                    <div class="menu-harga">Rp {{ number_format($produk->varian->first()?->harga ?: $produk->harga, 0, ',', '.') }}</div>
                    <div class="menu-stok {{ $kelasStok }}">
                        @if($stokHabis)
                            Stok habis
                        @else
                            Sisa {{ $produk->stok }} cup
                        @endif
                    </div>
                </div>
            @empty
                <div class="cart-empty" style="grid-column: 1 / -1;">Tidak ada menu yang sesuai dengan pencarian atau kategori ini.</div>
            @endforelse
        </div>
    </section>

    <section class="cart-panel">
        <form method="POST" action="{{ route('panel.staf.kasir.simpan') }}" id="formKasir" enctype="multipart/form-data">
            @csrf
            <div class="cart-head">
                <h2>Pesanan Aktif</h2>
                <button type="button" class="btn-kosongkan" id="kosongkanKeranjang">Kosongkan</button>
            </div>

            <div id="cartItemsList">
                <div class="cart-empty" id="cartEmptyText">Pilih menu untuk mulai transaksi.</div>
            </div>
            <div id="hiddenInputs"></div>

            <div class="ringkasan">
                <div class="ringkasan-row"><span>Subtotal</span><span id="labelSubtotal">Rp 0</span></div>
                <div class="ringkasan-row final"><span>Total bayar</span><span id="labelTotal">Rp 0</span></div>
            </div>

            <div class="field-2">
                <div class="field">
                    <label for="namaPembeli">Nama pelanggan</label>
                    <input type="text" id="namaPembeli" name="nama_pembeli" maxlength="100" placeholder="Opsional">
                </div>
                <div class="field">
                    <label for="teleponPembeli">No. WhatsApp</label>
                    <input type="text" id="teleponPembeli" name="telepon_pembeli" maxlength="20" placeholder="Opsional">
                </div>
            </div>

            <div class="field">
                <label for="catatanPembeli">Catatan</label>
                <textarea id="catatanPembeli" name="catatan" rows="2" maxlength="255" placeholder="Contoh: Less ice, tambah granat"></textarea>
            </div>

            <div class="field">
                <label for="metodeBayar">Metode pembayaran</label>
                <select id="metodeBayar" name="metode_bayar">
                    <option value="tunai">Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer bank</option>
                </select>
            </div>

            <div id="boxTunai">
                <div class="field">
                    <label for="uangDiterima">Uang diterima (Rp)</label>
                    <input type="number" id="uangDiterima" name="uang_diterima" min="0" step="1" inputmode="numeric" placeholder="0">
                </div>
                <div class="quick-cash">
                    <button type="button" class="btn-cash" data-nominal="pas">Uang pas</button>
                    <button type="button" class="btn-cash" data-nominal="10000">+10.000</button>
                    <button type="button" class="btn-cash" data-nominal="20000">+20.000</button>
                    <button type="button" class="btn-cash" data-nominal="50000">+50.000</button>
                    <button type="button" class="btn-cash" data-nominal="100000">+100.000</button>
                </div>
                <div class="kembalian-row"><span>Kembalian</span><span id="labelKembalian">Rp 0</span></div>
            </div>

            <div id="boxReferensi" style="display: none;">
                <div class="field">
                    <label for="referensiBayar">Referensi pembayaran <span class="wajib">*wajib</span></label>
                    <input type="text" id="referensiBayar" name="referensi_bayar" maxlength="100" placeholder="ID transaksi QRIS / nomor transfer">
                </div>
                <div class="field">
                    <label for="buktiBayar">Bukti pembayaran (opsional)</label>
                    <input type="file" id="buktiBayar" name="bukti_bayar" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="form-error" id="formError" role="alert"></div>
            <button type="submit" class="btn-simpan" id="btnSimpan" disabled
                    data-confirm="Simpan transaksi kasir ini dan selesaikan pembayaran?"
                    data-confirm-title="Simpan Transaksi Kasir?"
                    data-confirm-btn="Ya, Simpan Transaksi"
                    data-confirm-type="success">Simpan & selesaikan transaksi</button>
        </form>
    </section>
</div>

<div id="posMixModal" aria-hidden="true">
    <div class="pos-mix-dialog" role="dialog" aria-modal="true" aria-labelledby="posMixTitle">
        <button type="button" class="pos-mix-close" id="posMixClose" aria-label="Tutup popup pilih buah">&times;</button>

        <div class="pos-mix-head">
            <span class="pos-mix-chip">Menu Mix Buah</span>
            <h3 id="posMixTitle">Pilih Buah Mix</h3>
            <p id="posMixMenuName">Pilih 2–3 buah untuk menu ini.</p>
        </div>

        <div class="pos-mix-field">
            <label for="posMixVarian">Varian</label>
            <select id="posMixVarian" aria-label="Varian menu mix"></select>
        </div>

        <div class="pos-mix-picker-wrap">
            @include('pelanggan._pilih-buah-mix', [
                'buahList' => $daftarBuahMix,
                'biayaMix' => $biayaMix,
                'hargaTarget' => '#mixHarga',
            ])
        </div>

        <div class="pos-mix-row">
            <div class="pos-mix-field">
                <label for="posMixQty">Jumlah (cup)</label>
                <input type="number" id="posMixQty" value="1" min="1" step="1" inputmode="numeric">
            </div>
            <div class="pos-mix-summary">
                <span>Harga per cup</span>
                <strong id="mixHarga">Rp 0</strong>
            </div>
        </div>

        <div class="pos-mix-error" id="posMixError" role="alert" hidden></div>

        <div class="pos-mix-actions">
            <button type="button" class="pos-mix-btn-cancel" id="posMixCancel">Batal</button>
            <button type="button" class="pos-mix-btn-add" id="posMixAdd" disabled>Tambahkan ke Pesanan</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const rupaUang = new Intl.NumberFormat('id-ID');
    const keranjang = Object.create(null);
    const menuGrid = document.getElementById('menuGrid');
    const cartItemsList = document.getElementById('cartItemsList');
    const hiddenInputs = document.getElementById('hiddenInputs');
    const labelSubtotal = document.getElementById('labelSubtotal');
    const labelTotal = document.getElementById('labelTotal');
    const labelKembalian = document.getElementById('labelKembalian');
    const btnSimpan = document.getElementById('btnSimpan');
    const metodeBayar = document.getElementById('metodeBayar');
    const uangDiterima = document.getElementById('uangDiterima');
    const referensiBayar = document.getElementById('referensiBayar');
    const formError = document.getElementById('formError');
    const statusPesan = document.getElementById('statusPesan');
    const posMixModal = document.getElementById('posMixModal');
    const posMixClose = document.getElementById('posMixClose');
    const posMixCancel = document.getElementById('posMixCancel');
    const posMixAdd = document.getElementById('posMixAdd');
    const posMixVarian = document.getElementById('posMixVarian');
    const posMixQty = document.getElementById('posMixQty');
    const posMixMenuName = document.getElementById('posMixMenuName');
    const posMixError = document.getElementById('posMixError');
    const mixHarga = document.getElementById('mixHarga');
    const mixPicker = posMixModal ? posMixModal.querySelector('.mix-buah-picker') : null;
    let stateMix = null;

    function escapeHtml(nilai) {
        return String(nilai).replace(/[&<>"']/g, function (karakter) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[karakter];
        });
    }

    function tampilPesan(pesan, tipe) {
        statusPesan.textContent = pesan;
        statusPesan.className = 'status-pesan' + (tipe ? ' ' + tipe : '');
    }

    function tampilError(pesan) {
        formError.textContent = pesan;
        formError.classList.add('show');
    }

    function totalKeranjang() {
        return Object.keys(keranjang).reduce(function (total, id) {
            return total + (keranjang[id].harga * keranjang[id].qty);
        }, 0);
    }

    function hitungKembalian() {
        const total = totalKeranjang();
        const dibayar = parseFloat(uangDiterima.value) || 0;
        labelKembalian.textContent = 'Rp ' + rupaUang.format(Math.max(0, dibayar - total));
    }

    function tambahKeKeranjang(produk) {
        const id = Number(produk.id);
        const varianId = produk.varianId ? Number(produk.varianId) : null;
        const buahIds = Array.isArray(produk.buahIds)
            ? produk.buahIds.map(Number).filter(function (nilai) { return Number.isFinite(nilai) && nilai > 0; }).sort(function (a, b) { return a - b; })
            : [];
        const buahNama = Array.isArray(produk.buahNama) ? produk.buahNama.slice() : [];
        const kunci = id + '_' + (varianId || '0') + (buahIds.length ? '_mix' + buahIds.join('-') : '');
        const harga = Number(produk.harga);
        const stok = Number(produk.stok);
        const qtyTambahan = Math.max(1, parseInt(produk.qty || '1', 10) || 1);

        if (!id || !Number.isFinite(harga) || !Number.isFinite(stok) || stok < 1) {
            tampilPesan('Data produk tidak valid.', 'error');
            return false;
        }

        const sudahDipakai = Object.values(keranjang)
            .filter(function (item) { return item.id === id; })
            .reduce(function (total, item) { return total + item.qty; }, 0);

        if (sudahDipakai + qtyTambahan > stok) {
            tampilPesan('Stok ' + produk.nama + ' hanya tersedia ' + stok + ' cup untuk semua varian.', 'error');
            return false;
        }

        if (!keranjang[kunci]) {
            keranjang[kunci] = {
                id: id,
                varianId: varianId,
                varianNama: produk.varianNama || 'Reguler',
                nama: produk.nama,
                harga: harga,
                stok: stok,
                buahIds: buahIds,
                buahNama: buahNama,
                qty: qtyTambahan
            };
        } else {
            keranjang[kunci].qty += qtyTambahan;

            if (buahNama.length) {
                keranjang[kunci].buahNama = buahNama;
            }
        }

        renderKeranjang();
        return true;
    }

    function renderKeranjang() {
        const ids = Object.keys(keranjang);
        let html = '';
        let hidden = '';
        let index = 0;

        if (ids.length === 0) {
            cartItemsList.innerHTML = '<div class="cart-empty">Pilih menu untuk mulai transaksi.</div>';
            hiddenInputs.innerHTML = '';
        } else {
            ids.forEach(function (kunci) {
                const item = keranjang[kunci];
                const subtotal = item.harga * item.qty;
                const namaTampil = namaItemKeranjang(item);

                html += '<div class="cart-item">' +
                    '<div><div class="cart-item-name">' + escapeHtml(namaTampil) + '</div>' +
                    '<div class="cart-item-price">Rp ' + rupaUang.format(item.harga) + ' × ' + item.qty + ' = <strong>Rp ' + rupaUang.format(subtotal) + '</strong></div></div>' +
                    '<div class="cart-qty">' +
                    '<button type="button" class="btn-qty" data-key="' + kunci + '" data-delta="-1">−</button>' +
                    '<span>' + item.qty + '</span>' +
                    '<button type="button" class="btn-qty" data-key="' + kunci + '" data-delta="1">+</button>' +
                    '<button type="button" class="btn-hapus-item" data-key="' + kunci + '" aria-label="Batalkan ' + escapeHtml(item.nama) + '">Batal</button>' +
                    '</div></div>';

                hidden += '<input type="hidden" name="items[' + index + '][id]" value="' + item.id + '">' +
                    '<input type="hidden" name="items[' + index + '][varian_id]" value="' + (item.varianId || '') + '">' +
                    '<input type="hidden" name="items[' + index + '][qty]" value="' + item.qty + '">';

                if (item.buahIds && item.buahIds.length) {
                    item.buahIds.forEach(function (buahId) {
                        hidden += '<input type="hidden" name="items[' + index + '][buah_ids][]" value="' + buahId + '">';
                    });
                }

                index += 1;
            });

            cartItemsList.innerHTML = html;
            hiddenInputs.innerHTML = hidden;
        }

        const total = totalKeranjang();
        labelSubtotal.textContent = 'Rp ' + rupaUang.format(total);
        labelTotal.textContent = 'Rp ' + rupaUang.format(total);
        btnSimpan.disabled = ids.length === 0;
        hitungKembalian();
    }

    function formatRupiah(nilai) {
        return 'Rp ' + rupaUang.format(Number(nilai) || 0);
    }

    function namaItemKeranjang(item) {
        const labelMix = item.buahNama && item.buahNama.length
            ? ' · Mix ' + item.buahNama.join(' + ')
            : '';
        const labelVarian = !labelMix && item.varianNama && item.varianNama !== 'Reguler'
            ? ' · ' + item.varianNama
            : '';

        return item.nama + labelMix + labelVarian;
    }

    function hapusItemDariKeranjang(kunci) {
        const item = keranjang[kunci];
        if (!item) {
            return;
        }

        if (typeof window.bukaKonfirmasiModal !== 'function') {
            delete keranjang[kunci];
            renderKeranjang();
            tampilPesan('Menu dibatalkan dari pesanan.', 'sukses');
            return;
        }

        window.bukaKonfirmasiModal({
            judul: 'Batalkan Menu Ini?',
            pesan: 'Batalkan "' + namaItemKeranjang(item) + '" dari pesanan aktif?',
            teksKonfirmasi: 'Ya, Batalkan',
            teksBatal: 'Lanjutkan',
            tipe: 'danger',
            onConfirm: function () {
                window.tutupKonfirmasiModal();
                delete keranjang[kunci];
                renderKeranjang();
                tampilPesan('Menu dibatalkan dari pesanan.', 'sukses');
            }
        });
    }

    function mixTerpilih() {
        if (!mixPicker) {
            return [];
        }

        return Array.prototype.slice.call(mixPicker.querySelectorAll('.mix-buah-checkbox:checked'));
    }

    function perbaruiHargaMix() {
        if (!mixHarga) {
            return;
        }

        if (!stateMix) {
            mixHarga.textContent = 'Rp 0';
            return;
        }

        const terpilih = mixTerpilih();
        if (terpilih.length === 0) {
            mixHarga.textContent = formatRupiah(stateMix.hargaAwal);
            return;
        }

        const hargaTermahal = terpilih.reduce(function (tertinggi, checkbox) {
            return Math.max(tertinggi, Number(checkbox.dataset.harga) || 0);
        }, 0);
        const biayaMix = Number(mixPicker?.dataset.biayaMix || 0);

        mixHarga.textContent = formatRupiah(hargaTermahal + biayaMix);
    }

    function perbaruiStatusMix(pesan) {
        if (!mixPicker) {
            return;
        }

        const terpilih = mixTerpilih();
        const minBuah = Number(mixPicker.dataset.minBuah || 2);
        const maxBuah = Number(mixPicker.dataset.maxBuah || 3);
        const status = mixPicker.querySelector('.mix-buah-status');
        const error = mixPicker.querySelector('.mix-buah-error');

        if (status) {
            status.textContent = 'Dipilih: ' + terpilih.length + '/' + maxBuah;
            status.classList.toggle('is-valid', terpilih.length >= minBuah && terpilih.length <= maxBuah);
        }

        if (error) {
            error.textContent = pesan || '';
            error.hidden = !pesan;
        }

        if (posMixAdd) {
            posMixAdd.disabled = terpilih.length < minBuah || terpilih.length > maxBuah;
        }

        perbaruiHargaMix();
    }

    function bukaModalMix(kartu) {
        if (!posMixModal || !mixPicker || !posMixVarian) {
            return;
        }

        const stok = Number(kartu.dataset.stok);
        if (!Number.isFinite(stok) || stok < 1) {
            tampilPesan('Stok menu mix ini sedang habis.', 'error');
            return;
        }

        const pilihanAsli = kartu.querySelector('.varian-select');
        posMixVarian.innerHTML = '';

        if (pilihanAsli && pilihanAsli.options.length) {
            Array.prototype.forEach.call(pilihanAsli.options, function (opsi) {
                const item = document.createElement('option');
                item.value = opsi.value;
                item.textContent = opsi.dataset.nama || opsi.textContent.trim();
                item.dataset.nama = opsi.dataset.nama || item.textContent;
                item.dataset.harga = opsi.dataset.harga || kartu.dataset.harga;
                posMixVarian.appendChild(item);
            });
            posMixVarian.disabled = false;
        } else {
            const item = document.createElement('option');
            item.value = '';
            item.textContent = 'Reguler';
            item.dataset.nama = 'Reguler';
            item.dataset.harga = kartu.dataset.harga;
            posMixVarian.appendChild(item);
            posMixVarian.disabled = true;
        }

        const opsiAwal = posMixVarian.selectedOptions[0];
        stateMix = {
            kartu: kartu,
            id: Number(kartu.dataset.id),
            nama: kartu.dataset.nama,
            stok: stok,
            hargaAwal: Number(opsiAwal?.dataset.harga || kartu.dataset.harga)
        };

        mixPicker.querySelectorAll('.mix-buah-checkbox').forEach(function (checkbox) {
            checkbox.checked = false;
        });

        posMixQty.value = '1';
        posMixQty.max = String(stok);
        posMixMenuName.textContent = stateMix.nama + ' · ' + (opsiAwal?.dataset.nama || 'Reguler') + ' · pilih 2–3 buah';
        posMixError.hidden = true;
        posMixError.textContent = '';
        perbaruiStatusMix('');
        posMixModal.classList.add('show');
        posMixModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        window.setTimeout(function () { posMixClose?.focus(); }, 0);
    }

    function tutupModalMix() {
        if (!posMixModal) {
            return;
        }

        posMixModal.classList.remove('show');
        posMixModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        stateMix = null;
    }

    function konfirmasiBatalMix() {
        const terpilih = mixTerpilih().length;
        const pesan = terpilih > 0
            ? 'Pilihan buah untuk menu mix belum ditambahkan ke pesanan. Yakin ingin batal memilih menu ini?'
            : 'Yakin ingin batal memilih menu mix ini?';

        if (typeof window.bukaKonfirmasiModal !== 'function') {
            tutupModalMix();
            return;
        }

        window.bukaKonfirmasiModal({
            judul: 'Batalkan Pilih Menu Mix?',
            pesan: pesan,
            teksKonfirmasi: 'Ya, Batalkan',
            teksBatal: 'Lanjut Pilih',
            tipe: 'danger',
            onConfirm: function () {
                window.tutupKonfirmasiModal();
                tutupModalMix();
            }
        });
    }

    if (posMixClose) {
        posMixClose.addEventListener('click', konfirmasiBatalMix);
    }

    if (posMixCancel) {
        posMixCancel.addEventListener('click', konfirmasiBatalMix);
    }

    if (posMixModal) {
        posMixModal.addEventListener('click', function (event) {
            if (event.target === posMixModal) {
                konfirmasiBatalMix();
            }
        });
    }

    if (mixPicker) {
        mixPicker.addEventListener('change', function (event) {
            if (!event.target.classList.contains('mix-buah-checkbox')) {
                return;
            }

            const maxBuah = Number(mixPicker.dataset.maxBuah || 3);
            let pesan = '';

            if (event.target.checked && mixTerpilih().length > maxBuah) {
                event.target.checked = false;
                pesan = 'Maksimal ' + maxBuah + ' buah untuk satu menu mix.';
            }

            perbaruiStatusMix(pesan);
        });
    }

    if (posMixVarian) {
        posMixVarian.addEventListener('change', function () {
            if (!stateMix) {
                return;
            }

            const opsi = posMixVarian.selectedOptions[0];
            stateMix.hargaAwal = Number(opsi?.dataset.harga || stateMix.kartu.dataset.harga);
            posMixMenuName.textContent = stateMix.nama + ' · ' + (opsi?.dataset.nama || 'Reguler') + ' · pilih 2–3 buah';
            perbaruiHargaMix();
        });
    }

    if (posMixQty) {
        posMixQty.addEventListener('input', function () {
            posMixError.hidden = true;
        });
    }

    if (posMixAdd) {
        posMixAdd.addEventListener('click', function () {
            if (!stateMix || !mixPicker || !posMixVarian) {
                return;
            }

            const terpilih = mixTerpilih();
            const minBuah = Number(mixPicker.dataset.minBuah || 2);
            const maxBuah = Number(mixPicker.dataset.maxBuah || 3);

            if (terpilih.length < minBuah || terpilih.length > maxBuah) {
                posMixError.textContent = 'Pilih ' + minBuah + ' sampai ' + maxBuah + ' buah terlebih dahulu.';
                posMixError.hidden = false;
                return;
            }

            const qty = Math.max(1, parseInt(posMixQty.value, 10) || 1);
            if (qty > stateMix.stok) {
                posMixError.textContent = 'Stok menu mix ini hanya tersedia ' + stateMix.stok + ' cup.';
                posMixError.hidden = false;
                return;
            }

            const buahIds = terpilih.map(function (checkbox) {
                return Number(checkbox.value);
            }).sort(function (a, b) { return a - b; });
            const buahNama = terpilih.map(function (checkbox) {
                return checkbox.dataset.nama || checkbox.value;
            });
            const hargaTermahal = terpilih.reduce(function (tertinggi, checkbox) {
                return Math.max(tertinggi, Number(checkbox.dataset.harga) || 0);
            }, 0);
            const harga = hargaTermahal + Number(mixPicker.dataset.biayaMix || 0);
            const opsi = posMixVarian.selectedOptions[0];
            const namaMenu = stateMix.nama;

            const berhasil = tambahKeKeranjang({
                id: stateMix.id,
                nama: namaMenu,
                varianId: posMixVarian.value || null,
                varianNama: opsi?.dataset.nama || 'Reguler',
                harga: harga,
                stok: stateMix.stok,
                qty: qty,
                buahIds: buahIds,
                buahNama: buahNama
            });

            if (!berhasil) {
                posMixError.textContent = statusPesan.textContent || 'Stok tidak mencukupi.';
                posMixError.hidden = false;
                return;
            }

            tutupModalMix();
            tampilPesan(namaMenu + ' mix (' + buahNama.join(' + ') + ') ditambahkan ke keranjang.', 'sukses');
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' || !posMixModal?.classList.contains('show')) {
            return;
        }

        if (document.getElementById('omyuConfirmModal')?.classList.contains('active')) {
            return;
        }

        konfirmasiBatalMix();
    });

    menuGrid.addEventListener('change', function (event) {
        const pilihan = event.target.closest('.varian-select');
        if (!pilihan) {
            return;
        }

        const kartu = pilihan.closest('.menu-card');
        const opsi = pilihan.selectedOptions[0];
        const labelHarga = kartu?.querySelector('.menu-harga');

        if (labelHarga && opsi) {
            labelHarga.textContent = 'Rp ' + rupaUang.format(Number(opsi.dataset.harga || kartu.dataset.harga));
        }
    });

    menuGrid.addEventListener('click', function (event) {
        if (event.target.closest('.varian-select')) {
            return;
        }

        const kartu = event.target.closest('.menu-card');
        if (!kartu || kartu.classList.contains('menu-card-habis') || kartu.getAttribute('aria-disabled') === 'true') {
            return;
        }

        if (kartu.dataset.mix === '1') {
            bukaModalMix(kartu);
            return;
        }

        const pilihan = kartu.querySelector('.varian-select');
        const opsi = pilihan?.selectedOptions[0];

        const berhasil = tambahKeKeranjang({
            id: kartu.dataset.id,
            nama: kartu.dataset.nama,
            varianId: pilihan?.value || null,
            varianNama: opsi?.dataset.nama || 'Reguler',
            harga: opsi?.dataset.harga || kartu.dataset.harga,
            stok: kartu.dataset.stok
        });

        if (berhasil) {
            tampilPesan(kartu.dataset.nama + ' (' + (opsi?.dataset.nama || 'Reguler') + ') ditambahkan ke keranjang.', 'sukses');
        }
    });

    menuGrid.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const kartu = event.target.closest('.menu-card');
        if (!kartu || event.target.closest('.varian-select')) {
            return;
        }

        event.preventDefault();
        kartu.click();
    });

    cartItemsList.addEventListener('click', function (event) {
        const tombolHapus = event.target.closest('.btn-hapus-item');
        if (tombolHapus) {
            hapusItemDariKeranjang(tombolHapus.dataset.key);
            return;
        }

        const tombol = event.target.closest('.btn-qty');
        if (!tombol) {
            return;
        }

        const kunci = tombol.dataset.key;
        if (!keranjang[kunci]) {
            return;
        }

        const delta = Number(tombol.dataset.delta);
        if (delta < 0) {
            if (keranjang[kunci].qty <= 1) {
                hapusItemDariKeranjang(kunci);
                return;
            }

            keranjang[kunci].qty -= 1;
        } else {
            const sudahDipakai = Object.values(keranjang)
                .filter(function (item) { return item.id === keranjang[kunci].id; })
                .reduce(function (total, item) { return total + item.qty; }, 0);

            if (sudahDipakai >= keranjang[kunci].stok) {
                tampilPesan('Stok ' + keranjang[kunci].nama + ' hanya tersedia ' + keranjang[kunci].stok + ' cup untuk semua varian.', 'error');
                return;
            }

            keranjang[kunci].qty += 1;
        }

        renderKeranjang();
    });

    document.getElementById('kosongkanKeranjang').addEventListener('click', function () {
        const jumlahItem = Object.keys(keranjang).length;
        if (jumlahItem === 0) {
            tampilPesan('Keranjang masih kosong.');
            return;
        }

        const kosongkan = function () {
            Object.keys(keranjang).forEach(function (id) { delete keranjang[id]; });
            renderKeranjang();
            tampilPesan('Keranjang dikosongkan.');
        };

        if (typeof window.bukaKonfirmasiModal !== 'function') {
            kosongkan();
            return;
        }

        window.bukaKonfirmasiModal({
            judul: 'Kosongkan Pesanan?',
            pesan: 'Semua menu yang sudah dipilih akan dibatalkan dari pesanan aktif.',
            teksKonfirmasi: 'Ya, Kosongkan',
            teksBatal: 'Lanjutkan',
            tipe: 'danger',
            onConfirm: function () {
                window.tutupKonfirmasiModal();
                kosongkan();
            }
        });
    });

    document.querySelectorAll('.btn-cash').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const nominal = tombol.dataset.nominal;
            if (nominal === 'pas') {
                uangDiterima.value = totalKeranjang();
            } else {
                uangDiterima.value = (parseFloat(uangDiterima.value) || 0) + Number(nominal);
            }
            hitungKembalian();
            formError.classList.remove('show');
        });
    });

    uangDiterima.addEventListener('input', function () {
        hitungKembalian();
        formError.classList.remove('show');
    });

    function sinkronMetodeBayar() {
        const metode = metodeBayar.value;
        const tunai = metode === 'tunai';
        document.getElementById('boxTunai').style.display = tunai ? 'block' : 'none';
        document.getElementById('boxReferensi').style.display = tunai ? 'none' : 'block';
        uangDiterima.disabled = !tunai;
        referensiBayar.required = !tunai;
        if (!tunai) {
            uangDiterima.value = '';
            hitungKembalian();
        }
        formError.classList.remove('show');
    }

    metodeBayar.addEventListener('change', sinkronMetodeBayar);

    document.getElementById('formKasir').addEventListener('submit', function (event) {
        formError.classList.remove('show');

        if (Object.keys(keranjang).length === 0) {
            event.preventDefault();
            tampilError('Pilih minimal satu menu sebelum menyimpan transaksi.');
            return;
        }

        const metode = metodeBayar.value;
        const total = totalKeranjang();

        if (metode === 'tunai') {
            const dibayar = parseFloat(uangDiterima.value);
            if (!Number.isFinite(dibayar) || dibayar < total) {
                event.preventDefault();
                tampilError('Uang diterima kurang dari total pembayaran (' + rupaUang.format(total) + ').');
                uangDiterima.focus();
                return;
            }
        } else if (!referensiBayar.value.trim()) {
            event.preventDefault();
            tampilError('Referensi pembayaran wajib diisi untuk QRIS/transfer.');
            referensiBayar.focus();
        }
    });

    sinkronMetodeBayar();
    renderKeranjang();
})();
</script>
@endsection
