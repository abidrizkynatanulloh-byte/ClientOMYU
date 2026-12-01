/*
 * OMYU — pembaruan halaman otomatis tanpa reload penuh.
 * Halaman diambil ulang setiap 3 detik, lalu hanya bagian yang berubah yang
 * disamakan ke DOM yang sudah ada. Fokus, input, scroll, dan modal tidak reset.
 */
(function () {
    'use strict';

    // Halaman tertentu (misalnya scan QR) bisa mematikan pembaruan otomatis
    // sebelum skrip ini dimuat agar scanner/results tidak ikut ter-reset.
    if (window.OMYU_SOFT_REFRESH === false) {
        return;
    }

    var REFRESH_MS = 3000;
    var sedangMuat = false;
    var terakhirDiambil = '';

    var ELEMENT_NODE = 1;
    var TEXT_NODE = 3;
    var COMMENT_NODE = 8;
    var TAG_DILEWATI = ['SCRIPT', 'STYLE', 'NOSCRIPT', 'IFRAME', 'CANVAS', 'VIDEO', 'AUDIO'];
    var KELAS_RUNTIME = ['is-visible', 'pelanggan-reveal', 'pelanggan-reveal-pending', 'active', 'has-hero', 'hero-intro-done', 'is-loading', 'is-success', 'show'];

    function dalamFormTerkunci(elemen) {
        var form = elemen.closest ? elemen.closest('form') : null;

        return !!form && (
            form.contains(document.activeElement) ||
            form.hasAttribute('data-soft-refresh-skip')
        );
    }

    function dalamModalTerbuka(elemen) {
        var pencocok = elemen.closest ? elemen.closest(
            '[data-soft-refresh-skip],' +
            '[role="dialog"][aria-hidden="false"],' +
            '.product-modal-overlay[aria-hidden="false"],' +
            '.modal.show, .modal-open .modal, .dropdown.show, .more-sheet.show,' +
            '.notif-dd.show, .more-panel.show, .help-panel.show,' +
            '.lightbox.show, .lightbox-modal.active'
        ) : null;

        return !!pencocok;
    }

    /*
     * Saat popup konfirmasi sedang terbuka, form asal tombol tidak boleh diganti.
     * Jika form di-morph, callback konfirmasi akan mengirim form yang sudah lepas
     * dari DOM sehingga tombol "Ya, ..." jadi terasa tidak berfungsi.
     */
    function adaPopupTerbuka() {
        return !!document.querySelector(
            '#omyuConfirmModal.active,' +
            '.lightbox-modal.active,' +
            '.lightbox.show,' +
            '.product-modal-overlay[aria-hidden="false"],' +
            '.modal.show'
        );
    }

    function harusDilewati(elemen) {
        if (!elemen || elemen.nodeType !== ELEMENT_NODE) {
            return false;
        }

        if (TAG_DILEWATI.indexOf(elemen.tagName) !== -1) {
            return true;
        }

        if (elemen.hasAttribute('data-soft-refresh-skip')) {
            return true;
        }

        if (elemen.matches('input, textarea, select, [contenteditable="true"]')) {
            return true;
        }

        if (elemen.tagName === 'BUTTON' && elemen === document.activeElement) {
            return true;
        }

        return dalamFormTerkunci(elemen) || dalamModalTerbuka(elemen);
    }

    function adalahAlert(elemen) {
        if (!elemen || elemen.nodeType !== ELEMENT_NODE || !elemen.classList) {
            return false;
        }

        return elemen.classList.contains('alert') ||
            elemen.classList.contains('alert-sukses') ||
            elemen.classList.contains('alert-error') ||
            elemen.classList.contains('alert-info');
    }

    function kelasDasar(elemen) {
        if (!elemen || elemen.nodeType !== ELEMENT_NODE) {
            return '';
        }

        return (elemen.getAttribute('class') || '')
            .split(/\s+/)
            .filter(function (k) {
                return k && KELAS_RUNTIME.indexOf(k) === -1;
            })
            .sort()
            .join(' ');
    }

    function kunciIdentitas(elemen) {
        if (!elemen || elemen.nodeType !== ELEMENT_NODE) {
            return null;
        }

        if (elemen.id) {
            return 'id:' + elemen.id;
        }

        if (elemen.hasAttribute('data-kode')) {
            return 'kode:' + elemen.tagName + ':' + elemen.getAttribute('data-kode');
        }

        if (elemen.hasAttribute('data-soft-refresh-skip')) {
            if (elemen.hasAttribute('data-target')) {
                return 'skip-target:' + elemen.tagName + ':' + elemen.getAttribute('data-target');
            }

            return 'skip:' + elemen.tagName + ':' + kelasDasar(elemen);
        }

        if (elemen.tagName === 'SCRIPT') {
            var src = elemen.getAttribute('src');
            return src ? 'script-src:' + src : 'script-inline:' + (elemen.textContent || '').trim();
        }

        if (elemen.tagName === 'LINK' && elemen.getAttribute('href')) {
            return 'link:' + elemen.getAttribute('href');
        }

        if (elemen.tagName === 'STYLE') {
            return 'style:' + (elemen.textContent || '').trim();
        }

        return null;
    }

    function bolehCocok(a, b) {
        if (!a || !b) {
            return false;
        }

        if (a.nodeType !== b.nodeType) {
            return false;
        }

        if (a.nodeType === TEXT_NODE || a.nodeType === COMMENT_NODE) {
            return true;
        }

        if (a.nodeType !== ELEMENT_NODE || a.nodeName !== b.nodeName) {
            return false;
        }

        if ((a.id || b.id) && a.id !== b.id) {
            return false;
        }

        if (a.hasAttribute('data-soft-refresh-skip') !== b.hasAttribute('data-soft-refresh-skip')) {
            return false;
        }

        if (a.hasAttribute('data-kode') !== b.hasAttribute('data-kode') ||
            (a.hasAttribute('data-kode') && a.getAttribute('data-kode') !== b.getAttribute('data-kode'))) {
            return false;
        }

        if (adalahAlert(a) !== adalahAlert(b)) {
            return false;
        }

        if (a.tagName === 'FORM' && (a.getAttribute('action') || '') !== (b.getAttribute('action') || '')) {
            return false;
        }

        if (a.matches('input, textarea, select')) {
            if ((a.getAttribute('name') || '') !== (b.getAttribute('name') || '')) {
                return false;
            }

            if (a.tagName === 'INPUT' && (a.getAttribute('type') || 'text') !== (b.getAttribute('type') || 'text')) {
                return false;
            }
        }

        return true;
    }

    function samakanAtribut(elemen, sumber) {
        var i;
        var atribut;

        for (i = 0; i < sumber.attributes.length; i++) {
            atribut = sumber.attributes[i];

            if (atribut.name === 'class') {
                var kelasSaatIni = (elemen.getAttribute('class') || '').split(/\s+/).filter(Boolean);
                var kelasBaru = atribut.value.split(/\s+/).filter(Boolean);

                KELAS_RUNTIME.forEach(function (k) {
                    if (kelasSaatIni.indexOf(k) !== -1 && kelasBaru.indexOf(k) === -1) {
                        kelasBaru.push(k);
                    }
                });

                var kelasGabungan = kelasBaru.join(' ');
                if (elemen.getAttribute('class') !== kelasGabungan) {
                    elemen.setAttribute('class', kelasGabungan);
                }
                continue;
            }

            if (elemen.getAttribute(atribut.name) !== atribut.value) {
                elemen.setAttribute(atribut.name, atribut.value);
            }
        }

        for (i = elemen.attributes.length - 1; i >= 0; i--) {
            atribut = elemen.attributes[i];

            if (atribut.name === 'open' && elemen.tagName === 'DETAILS') {
                continue;
            }

            if (!sumber.hasAttribute(atribut.name)) {
                elemen.removeAttribute(atribut.name);
            }
        }
    }

    function cariPasangan(lama, baru) {
        var pasangan = [];
        var terpakai = [];
        var j;
        var k;

        for (j = 0; j < baru.length; j++) {
            pasangan[j] = -1;
        }

        for (k = 0; k < lama.length; k++) {
            terpakai[k] = false;
        }

        // Tahap 1: cocokkan elemen dengan identitas kuat (id, data-kode, data-soft-refresh-skip, script/style).
        for (j = 0; j < baru.length; j++) {
            var kunciBaru = kunciIdentitas(baru[j]);
            if (!kunciBaru) {
                continue;
            }

            for (k = 0; k < lama.length; k++) {
                if (!terpakai[k] && kunciIdentitas(lama[k]) === kunciBaru && bolehCocok(lama[k], baru[j])) {
                    pasangan[j] = k;
                    terpakai[k] = true;
                    break;
                }
            }
        }

        // Tahap 2: cocokkan elemen berdasarkan kesamaan tag dan kelas dasar agar pergeseran alert/item tidak salah morph.
        var kursorKelas = 0;
        for (j = 0; j < baru.length; j++) {
            if (pasangan[j] !== -1 || baru[j].nodeType !== ELEMENT_NODE) {
                continue;
            }

            var kelasB = kelasDasar(baru[j]);
            if (!kelasB) {
                continue;
            }

            for (k = kursorKelas; k < lama.length; k++) {
                if (!terpakai[k] && bolehCocok(lama[k], baru[j]) && kelasDasar(lama[k]) === kelasB) {
                    pasangan[j] = k;
                    terpakai[k] = true;
                    kursorKelas = k + 1;
                    break;
                }
            }

            if (pasangan[j] === -1) {
                for (k = 0; k < kursorKelas; k++) {
                    if (!terpakai[k] && bolehCocok(lama[k], baru[j]) && kelasDasar(lama[k]) === kelasB) {
                        pasangan[j] = k;
                        terpakai[k] = true;
                        break;
                    }
                }
            }
        }

        // Tahap 3: cocokkan sisa node secara berurutan jika tipe & tag kompatibel.
        var kursorSisa = 0;
        for (j = 0; j < baru.length; j++) {
            if (pasangan[j] !== -1) {
                continue;
            }

            for (k = kursorSisa; k < lama.length; k++) {
                if (!terpakai[k] && bolehCocok(lama[k], baru[j])) {
                    pasangan[j] = k;
                    terpakai[k] = true;
                    kursorSisa = k + 1;
                    break;
                }
            }
        }

        return {
            pasangan: pasangan,
            terpakai: terpakai
        };
    }

    function rekonsiliasiAnak(induk, daftarBaru) {
        var lama = Array.prototype.slice.call(induk.childNodes);
        var hasil = cariPasangan(lama, daftarBaru);
        var pasangan = hasil.pasangan;
        var terpakai = hasil.terpakai;
        var dilindungiTakTerpakai = [];
        var i;
        var j;

        // Hapus node lama yang memang sudah hilang, kecuali yang dilindungi (skip/modal/form aktif).
        for (i = 0; i < lama.length; i++) {
            if (!terpakai[i]) {
                if (harusDilewati(lama[i])) {
                    dilindungiTakTerpakai.push(lama[i]);
                } else if (lama[i].parentNode === induk) {
                    induk.removeChild(lama[i]);
                }
            }
        }

        var posisi = 0;
        for (j = 0; j < daftarBaru.length; j++) {
            var sumberAnak = daftarBaru[j];
            var target = pasangan[j] !== -1 ? lama[pasangan[j]] : null;

            while (induk.childNodes[posisi] && dilindungiTakTerpakai.indexOf(induk.childNodes[posisi]) !== -1) {
                posisi++;
            }

            if (!target) {
                induk.insertBefore(sumberAnak.cloneNode(true), induk.childNodes[posisi] || null);
                posisi++;
                continue;
            }

            samakan(target, sumberAnak);

            if (induk.childNodes[posisi] !== target) {
                if (!harusDilewati(target) && TAG_DILEWATI.indexOf(target.tagName) === -1) {
                    induk.insertBefore(target, induk.childNodes[posisi] || null);
                } else {
                    var indeksTarget = Array.prototype.indexOf.call(induk.childNodes, target);
                    if (indeksTarget >= posisi) {
                        posisi = indeksTarget;
                    }
                }
            }

            if (induk.childNodes[posisi] === target) {
                posisi++;
            }
        }
    }

    function samakan(elemen, sumber) {
        if (!bolehCocok(elemen, sumber)) {
            if (elemen.parentNode && !harusDilewati(elemen)) {
                elemen.parentNode.replaceChild(sumber.cloneNode(true), elemen);
            }

            return;
        }

        if (elemen.nodeType === TEXT_NODE || elemen.nodeType === COMMENT_NODE) {
            if (elemen.nodeValue !== sumber.nodeValue) {
                elemen.nodeValue = sumber.nodeValue;
            }

            return;
        }

        if (harusDilewati(elemen)) {
            return;
        }

        samakanAtribut(elemen, sumber);

        if (TAG_DILEWATI.indexOf(elemen.tagName) !== -1) {
            return;
        }

        rekonsiliasiAnak(elemen, Array.prototype.slice.call(sumber.childNodes));
    }

    function simpanScroll() {
        var hasil = [];
        var elemen;
        var daftar = document.querySelectorAll('body, body *');

        for (var i = 0; i < daftar.length; i++) {
            elemen = daftar[i];

            if (elemen.scrollTop || elemen.scrollLeft) {
                hasil.push([elemen, elemen.scrollTop, elemen.scrollLeft]);
            }
        }

        return {
            x: window.scrollX || window.pageXOffset || 0,
            y: window.scrollY || window.pageYOffset || 0,
            elemen: hasil
        };
    }

    function pulihkanScroll(simpanan) {
        var item;

        for (var i = 0; i < simpanan.elemen.length; i++) {
            item = simpanan.elemen[i];

            if (item[0].isConnected) {
                item[0].scrollTop = item[1];
                item[0].scrollLeft = item[2];
            }
        }

        window.scrollTo(simpanan.x, simpanan.y);
    }

    function terapkan(html) {
        var dokumen = new DOMParser().parseFromString(html, 'text/html');
        var simpanan = simpanScroll();

        rekonsiliasiAnak(document.body, Array.prototype.slice.call(dokumen.body.childNodes));

        if (dokumen.title && document.title !== dokumen.title) {
            document.title = dokumen.title;
        }

        pulihkanScroll(simpanan);
    }

    function muatUlangDiam() {
        if (sedangMuat || document.hidden || adaPopupTerbuka()) {
            return;
        }

        sedangMuat = true;

        fetch(window.location.href, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'text/html',
                'X-OMYU-Soft-Refresh': '1'
            }
        })
            .then(function (respons) {
                if (!respons.ok) {
                    return null;
                }

                var tujuan = new URL(respons.url, window.location.href);

                if (respons.redirected && tujuan.pathname !== window.location.pathname) {
                    window.location.assign(tujuan.href);

                    return null;
                }

                return respons.text();
            })
            .then(function (html) {
                if (!html || html === terakhirDiambil) {
                    return;
                }

                terakhirDiambil = html;
                terapkan(html);
            })
            .catch(function () {
                // Jika jaringan putus, biarkan halaman apa adanya.
            })
            .finally(function () {
                sedangMuat = false;
            });
    }

    if (typeof window.fetch === 'function' && typeof DOMParser !== 'undefined') {
        window.setInterval(muatUlangDiam, REFRESH_MS);
    }
})();
