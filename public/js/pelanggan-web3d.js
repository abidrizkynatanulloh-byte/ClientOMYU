/**
 * OMYU Pelanggan — Web3D Cinematic Interaction Layer
 *
 * Menggunakan aset sequence yang sudah disalin ke public/images/web3d
 * supaya halaman tidak bergantung lagi pada folder referensi web3d/.
 * Hanya menyentuh tampilan: tidak ada logika backend / nama variabel yang diubah.
 */
(function () {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const TOTAL_FRAMES = 240;

  const frameImages = [];
  let loadedFrames = 0;
  let framesReady = false;
  let currentFrame = 1;
  let targetFrame = 1;
  let lastRenderedFrame = -1;
  let heroCanvas = null;
  let heroCtx = null;
  let preloaderHidden = false;

  function init() {
    initNavOverlay();
    initMagneticButtons();
    initCinematicHero();
    initTextReveal();
    initCounters();
    initTestimonials();
    initWdReveal();
    exposeToast();
  }

  /* ----------------------------------------------------------------------
     Preloader + hero canvas scrollytelling (240 frame dari public)
     ---------------------------------------------------------------------- */
  function initCinematicHero() {
    const container = document.querySelector('.hero-scroll-container');
    const canvas = document.getElementById('heroCanvas');
    const navHeader = document.getElementById('mainNav') || document.querySelector('.fixed-topbar');

    if (!container || !canvas || !canvas.getContext) {
      initQuickPreloader();
      initTopbarScroll();
      return;
    }

    heroCanvas = canvas;
    heroCtx = canvas.getContext('2d', { alpha: false });

    if (!heroCtx) {
      initQuickPreloader();
      initTopbarScroll();
      return;
    }

    document.body.classList.add('has-hero');
    if (reduceMotion) document.body.classList.add('hero-intro-done');

    function percent(value) {
      const el = document.getElementById('preloaderPercent');
      const bar = document.getElementById('preloaderProgressBar');
      if (el) el.textContent = Math.min(value, 100) + '%';
      if (bar) bar.style.width = Math.min(value, 100) + '%';
    }

    function hidePreloader() {
      if (preloaderHidden) return;
      preloaderHidden = true;
      const preloader = document.getElementById('preloader');
      percent(100);
      if (preloader) {
        preloader.classList.add('loaded');
        document.body.classList.add('site-active');
        window.setTimeout(function () {
          preloader.style.display = 'none';
        }, 950);
      } else {
        document.body.classList.add('site-active');
      }
    }

    function ready() {
      if (framesReady) return;
      framesReady = true;
      resizeCanvas();
      renderFrame(1);
      updateHeroScroll();
      window.setTimeout(hidePreloader, 320);
    }

    function onFrameLoaded() {
      loadedFrames += 1;
      percent(Math.round((loadedFrames / TOTAL_FRAMES) * 100));
      if (loadedFrames >= 25) ready();
    }

    const base = (canvas.getAttribute('data-frame-base') || '/images/web3d/sequence').replace(/\/$/, '');

    for (let i = 1; i <= TOTAL_FRAMES; i += 1) {
      const image = new Image();
      image.onload = onFrameLoaded;
      image.onerror = onFrameLoaded;
      image.src = base + '/ezgif-frame-' + String(i).padStart(3, '0') + '.jpg';
      frameImages[i] = image;
    }

    // Pengaman: jangan biarkan preloader mengunci halaman.
    window.setTimeout(ready, 4000);
    window.setTimeout(hidePreloader, 6000);

    function resizeCanvas() {
      if (!heroCanvas || !heroCtx) return;
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      const width = window.innerWidth;
      const height = window.innerHeight;

      heroCanvas.width = width * dpr;
      heroCanvas.height = height * dpr;
      heroCanvas.style.width = width + 'px';
      heroCanvas.style.height = height + 'px';
      heroCtx.scale(dpr, dpr);
      lastRenderedFrame = -1;
      renderFrame(Math.round(currentFrame));
    }

    function renderFrame(frameIndex) {
      if (!heroCtx) return;
      const image = frameImages[frameIndex];
      if (!image || !image.complete || image.naturalWidth === 0) return;

      const canvasW = window.innerWidth;
      const canvasH = window.innerHeight;
      const imageW = image.naturalWidth;
      const imageH = image.naturalHeight;
      const scale = Math.max(canvasW / imageW, canvasH / imageH);
      const renderW = imageW * scale;
      const renderH = imageH * scale;
      const offsetX = (canvasW - renderW) / 2;
      const offsetY = (canvasH - renderH) / 2;

      heroCtx.fillStyle = '#07170a';
      heroCtx.fillRect(0, 0, canvasW, canvasH);
      heroCtx.drawImage(image, offsetX, offsetY, renderW, renderH);
      lastRenderedFrame = frameIndex;
    }

    const overlays = [
      { el: document.getElementById('overlayOpening'), start: 0.0, end: 0.22, fadeInStart: 0, fadeInEnd: 0, fadeOutStart: 0.16, fadeOutEnd: 0.22 },
      { el: document.getElementById('overlayStory'), start: 0.22, end: 0.48, fadeInStart: 0.22, fadeInEnd: 0.28, fadeOutStart: 0.42, fadeOutEnd: 0.48 },
      { el: document.getElementById('overlayExperience'), start: 0.48, end: 0.74, fadeInStart: 0.48, fadeInEnd: 0.54, fadeOutStart: 0.68, fadeOutEnd: 0.74 },
      { el: document.getElementById('overlayReveal'), start: 0.74, end: 1.0, fadeInStart: 0.74, fadeInEnd: 0.8, fadeOutStart: 1.0, fadeOutEnd: 1.0 }
    ];

    function syncOverlay(item, progress) {
      const el = item.el;
      if (!el) return;

      if (progress < item.start || progress > item.end) {
        el.style.opacity = '0';
        el.style.transform = 'translateY(24px)';
        el.style.pointerEvents = 'none';
        return;
      }

      let opacity = 1;
      let translateY = 0;

      if (item.fadeInStart !== item.fadeInEnd && progress >= item.fadeInStart && progress < item.fadeInEnd) {
        const p = (progress - item.fadeInStart) / (item.fadeInEnd - item.fadeInStart);
        opacity = p;
        translateY = (1 - p) * 20;
      } else if (item.fadeOutStart !== item.fadeOutEnd && progress >= item.fadeOutStart && progress <= item.fadeOutEnd) {
        const p = (progress - item.fadeOutStart) / (item.fadeOutEnd - item.fadeOutStart);
        opacity = 1 - p;
        translateY = -p * 20;
      }

      el.style.opacity = opacity.toFixed(3);
      el.style.transform = 'translateY(' + translateY.toFixed(1) + 'px)';
      el.style.pointerEvents = opacity > 0.4 ? 'auto' : 'none';
    }

    function updateHeroScroll() {
      const rect = container.getBoundingClientRect();
      const total = container.offsetHeight - window.innerHeight;
      const progress = total > 0 ? Math.min(Math.max(-rect.top / total, 0), 1) : 0;

      targetFrame = Math.min(Math.max(Math.floor(progress * (TOTAL_FRAMES - 1)) + 1, 1), TOTAL_FRAMES);
      overlays.forEach(function (item) { syncOverlay(item, progress); });
      container.style.setProperty('--wd-progress', progress.toFixed(3));

      /* Topbar baru muncul setelah scrollytelling pembuka selesai. */
      if (progress >= 0.98) document.body.classList.add('hero-intro-done');

      if (navHeader) navHeader.classList.toggle('nav-scrolled', window.scrollY > 80);
    }

    function tick() {
      if (framesReady && !reduceMotion) {
        currentFrame += (targetFrame - currentFrame) * 0.15;
        const rounded = Math.round(currentFrame);
        if (rounded !== lastRenderedFrame) renderFrame(rounded);
      }
      requestAnimationFrame(tick);
    }

    window.addEventListener('scroll', updateHeroScroll, { passive: true });
    window.addEventListener('resize', function () {
      resizeCanvas();
      updateHeroScroll();
    });
    updateHeroScroll();
    requestAnimationFrame(tick);
  }

  /* ----------------------------------------------------------------------
     Preloader ringan untuk halaman tanpa canvas sequence
     ---------------------------------------------------------------------- */
  function initQuickPreloader() {
    const preloader = document.getElementById('preloader');
    if (!preloader) return;

    const percentEl = document.getElementById('preloaderPercent');
    const barEl = document.getElementById('preloaderProgressBar');

    function hide() {
      if (preloaderHidden) return;
      preloaderHidden = true;
      if (percentEl) percentEl.textContent = '100%';
      if (barEl) barEl.style.width = '100%';
      preloader.classList.add('loaded');
      document.body.classList.add('site-active');
      window.setTimeout(function () {
        preloader.style.display = 'none';
      }, 950);
    }

    if (reduceMotion) {
      hide();
      return;
    }

    const startedAt = performance.now();
    const duration = 700;

    function step(now) {
      const progress = Math.min(Math.round(((now - startedAt) / duration) * 100), 100);
      if (percentEl) percentEl.textContent = progress + '%';
      if (barEl) barEl.style.width = progress + '%';
      if (progress < 100) {
        requestAnimationFrame(step);
      } else {
        hide();
      }
    }

    requestAnimationFrame(step);
    window.setTimeout(hide, 2200);
  }

  /* ----------------------------------------------------------------------
     Fullscreen navigation overlay (5 menu sesuai navigasi sebelumnya)
     ---------------------------------------------------------------------- */
  function initNavOverlay() {
    const overlay = document.getElementById('navOverlay');
    const openBtn = document.getElementById('menuBtn');
    const closeBtn = document.getElementById('menuCloseBtn');
    if (!overlay || !openBtn) return;

    function open() {
      overlay.classList.add('open');
      document.body.classList.add('wd-nav-open');
      if (closeBtn) closeBtn.focus();
    }

    function close() {
      overlay.classList.remove('open');
      document.body.classList.remove('wd-nav-open');
    }

    openBtn.addEventListener('click', open);
    if (closeBtn) closeBtn.addEventListener('click', close);
    overlay.addEventListener('click', function (event) {
      if (event.target.closest('a')) close();
    });
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') close();
    });
  }

  /* ----------------------------------------------------------------------
     Magnetic buttons
     ---------------------------------------------------------------------- */
  function initMagneticButtons() {
    if (reduceMotion || !window.matchMedia('(pointer: fine)').matches) return;

    document.querySelectorAll('.magnetic-btn').forEach(function (button) {
      button.addEventListener('mousemove', function (event) {
        const rect = button.getBoundingClientRect();
        const x = (event.clientX - rect.left - rect.width / 2) * 0.22;
        const y = (event.clientY - rect.top - rect.height / 2) * 0.22;
        button.style.transform = 'translate(' + x.toFixed(1) + 'px, ' + y.toFixed(1) + 'px)';
      });
      button.addEventListener('mouseleave', function () {
        button.style.transform = '';
      });
    });
  }

  /* ----------------------------------------------------------------------
     Topbar state saat scroll (halaman tanpa hero sequence)
     ---------------------------------------------------------------------- */
  function initTopbarScroll() {
    const navHeader = document.getElementById('mainNav') || document.querySelector('.fixed-topbar');
    if (!navHeader) return;

    function update() {
      navHeader.classList.toggle('nav-scrolled', window.scrollY > 80);
    }

    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  /* ----------------------------------------------------------------------
     Word-by-word story reveal
     ---------------------------------------------------------------------- */
  function initTextReveal() {
    const target = document.getElementById('textRevealContainer');
    if (!target) return;

    const rawText = target.getAttribute('data-reveal-text') || target.textContent;
    const words = rawText.trim().split(/\s+/);
    const highlights = ['fresh', 'vibrant', 'brighter.', 'omyu.', 'brightest', 'tropical', 'buah', 'segar', 'omyu'];

    target.innerHTML = words.map(function (word, index) {
      const normalized = word.toLowerCase().replace(/[^a-z]/g, '');
      const isHighlight = highlights.some(function (key) {
        return normalized.indexOf(key.replace(/[^a-z]/g, '')) !== -1;
      });
      return '<span class="reveal-word' + (isHighlight ? ' highlight' : '') + '" data-idx="' + index + '">' + word + '</span>';
    }).join(' ');

    const spans = target.querySelectorAll('.reveal-word');

    function update() {
      const rect = target.getBoundingClientRect();
      const start = window.innerHeight * 0.85;
      const end = window.innerHeight * 0.2;

      if (rect.top > start) {
        spans.forEach(function (span) { span.classList.remove('revealed'); });
        return;
      }

      const distance = start - end;
      const progress = Math.min(Math.max((start - rect.top) / distance, 0), 1);
      const revealedCount = Math.floor(progress * spans.length);

      spans.forEach(function (span, index) {
        span.classList.toggle('revealed', index <= revealedCount);
      });
    }

    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  /* ----------------------------------------------------------------------
     Angka statis yang beranimasi saat section terlihat
     ---------------------------------------------------------------------- */
  function initCounters() {
    const statsSection = document.getElementById('statsSection');
    if (!statsSection) return;

    const counters = statsSection.querySelectorAll('.stat-counter');

    function targetOf(counter) {
      return parseInt(counter.getAttribute('data-target'), 10) || 0;
    }

    function showFinalValues() {
      counters.forEach(function (counter) {
        counter.textContent = String(targetOf(counter));
        counter.classList.remove('is-ticking');
      });
    }

    counters.forEach(function (counter) {
      counter.style.minWidth = String(targetOf(counter)).length + 'ch';
    });

    if (reduceMotion || !('IntersectionObserver' in window)) {
      showFinalValues();
      return;
    }

    counters.forEach(function (counter) {
      counter.textContent = '0';
    });

    let counted = false;

    const observer = new IntersectionObserver(function (entries) {
      if (!entries[0].isIntersecting || counted) return;
      counted = true;

      counters.forEach(function (counter) {
        const target = targetOf(counter);
        const duration = 2200;
        const startAt = performance.now();
        let lastValue = -1;

        function countStep(now) {
          const elapsed = now - startAt;
          const progress = Math.min(elapsed / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          const value = Math.floor(eased * target);

          if (value !== lastValue) {
            lastValue = value;
            counter.textContent = String(value);
            counter.classList.remove('is-ticking');
            void counter.offsetWidth;
            counter.classList.add('is-ticking');
          }

          if (progress < 1) {
            requestAnimationFrame(countStep);
          } else {
            counter.textContent = String(target);
            counter.classList.remove('is-ticking');
          }
        }
        requestAnimationFrame(countStep);
      });
    }, { threshold: 0.3 });

    observer.observe(statsSection);
  }

  /* ----------------------------------------------------------------------
     Testimonial slider
     ---------------------------------------------------------------------- */
  function initTestimonials() {
    const track = document.getElementById('testimonialTrack');
    if (!track) return;

    const slides = Array.from(track.querySelectorAll('.testimonial-slide'));
    if (!slides.length) return;

    const prevBtn = document.getElementById('testPrevBtn');
    const nextBtn = document.getElementById('testNextBtn');
    const dotsHost = document.getElementById('testimonialDots');
    const counterDisplay = document.getElementById('testCounterDisplay');
    let index = 0;
    let timer = null;

    dotsHost.innerHTML = slides.map(function (_, i) {
      return '<button type="button" class="slider-dot' + (i === 0 ? ' active' : '') + '" data-slide="' + i + '" aria-label="Testimoni ' + (i + 1) + '"></button>';
    }).join('');

    const dots = Array.from(dotsHost.querySelectorAll('.slider-dot'));

    function render() {
      track.style.transform = 'translateX(-' + (index * 100) + '%)';
      dots.forEach(function (dot, i) { dot.classList.toggle('active', i === index); });
      if (counterDisplay) counterDisplay.textContent = String(index + 1).padStart(2, '0');
    }

    function goTo(i) {
      index = (i + slides.length) % slides.length;
      render();
    }

    function start() {
      stop();
      if (!reduceMotion) timer = window.setInterval(function () { goTo(index + 1); }, 5200);
    }

    function stop() {
      if (timer) window.clearInterval(timer);
      timer = null;
    }

    if (prevBtn) prevBtn.addEventListener('click', function () { goTo(index - 1); start(); });
    if (nextBtn) nextBtn.addEventListener('click', function () { goTo(index + 1); start(); });
    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        goTo(parseInt(dot.dataset.slide, 10) || 0);
        start();
      });
    });

    track.addEventListener('mouseenter', stop);
    track.addEventListener('mouseleave', start);
    render();
    start();
  }

  /* ----------------------------------------------------------------------
     Reveal ringan untuk section baru (melengkapi fade-up bawaan)
     ---------------------------------------------------------------------- */
  function initWdReveal() {
    const items = document.querySelectorAll('.wd-reveal');
    if (!items.length || reduceMotion) return;

    if (!('IntersectionObserver' in window)) {
      items.forEach(function (item) { item.classList.add('is-visible'); });
      return;
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
        }
      });
    }, { threshold: 0.05, rootMargin: '0px 0px 40px 0px' });

    items.forEach(function (item) { observer.observe(item); });
  }

  /* ----------------------------------------------------------------------
     Toast global (dipakai kartu koleksi)
     ---------------------------------------------------------------------- */
  function exposeToast() {
    window.wdToast = function (message) {
      let toast = document.getElementById('wdToast');
      if (!toast) {
        toast = document.createElement('div');
        toast.id = 'wdToast';
        toast.className = 'wd-toast';
        document.body.appendChild(toast);
      }
      toast.textContent = message;
      toast.classList.add('show');
      window.clearTimeout(toast._timer);
      toast._timer = window.setTimeout(function () {
        toast.classList.remove('show');
      }, 2600);
    };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
