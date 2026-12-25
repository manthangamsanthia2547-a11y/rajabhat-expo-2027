/**
 * Rajabhat Expo 2027 — Micro-Interaction Engine
 * GPU-friendly (transform/opacity), touch-safe, prefers-reduced-motion aware.
 */
(function () {
  'use strict';

  // includes "stop animations" from the accessibility menu (a11y-init.js)
  var still = window.expoA11y ? window.expoA11y.still : function () { return false; };
  var reduceMotion = still();

  /* 1. Mobile Navigation Drawer (click, ESC, outside-click) */
  var menuBtn = document.getElementById('mobile-menu-btn');
  var mobileNav = document.getElementById('mobile-nav');
  var iconOpen = document.getElementById('mobile-icon-open');
  var iconClose = document.getElementById('mobile-icon-close');

  if (menuBtn && mobileNav) {
    var setMenuOpen = function (open) {
      mobileNav.classList.toggle('hidden', !open);
      mobileNav.classList.toggle('is-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (iconOpen) iconOpen.classList.toggle('hidden', open);
      if (iconClose) iconClose.classList.toggle('hidden', !open);
    };

    menuBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      setMenuOpen(mobileNav.classList.contains('hidden'));
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !mobileNav.classList.contains('hidden')) {
        setMenuOpen(false);
        menuBtn.focus();
      }
    });

    document.addEventListener('click', function (e) {
      if (!mobileNav.classList.contains('hidden') && !mobileNav.contains(e.target) && !menuBtn.contains(e.target)) {
        setMenuOpen(false);
      }
    });
  }

  /* 2. Premium Hero Exhibition Carousel (Auto-slide 5s, Swipe, Keyboard, Hover/Manual Pause, Tab Visibility) */
  var carousel = document.getElementById('hero-carousel');
  if (carousel && !carousel.dataset.initialized) {
    carousel.dataset.initialized = 'true';
    var slides = Array.prototype.slice.call(carousel.querySelectorAll('.hero-slide'));
    var dots = Array.prototype.slice.call(carousel.querySelectorAll('[data-carousel-dot]'));
    var prevBtn = carousel.querySelector('[data-carousel-prev]');
    var nextBtn = carousel.querySelector('[data-carousel-next]');
    var toggleBtn = carousel.querySelector('[data-carousel-toggle]');
    var iconPause = toggleBtn ? toggleBtn.querySelector('[data-icon-pause]') : null;
    var iconPlay = toggleBtn ? toggleBtn.querySelector('[data-icon-play]') : null;
    var intervalMs = parseInt(carousel.getAttribute('data-interval') || '5000', 10) || 5000;

    if (slides.length > 1) {
      var current = 0;
      var timer = null;
      var userPaused = false; // always auto-slide (user asked); arrows/dots/swipe still work
      var isHovering = false;
      var touchStartX = 0;
      var touchStartY = 0;

      var updatePauseUI = function () {
        if (!toggleBtn) return;
        toggleBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
        if (iconPause) iconPause.classList.toggle('hidden', userPaused);
        if (iconPlay) iconPlay.classList.toggle('hidden', !userPaused);
      };

      var goTo = function (index) {
        var nextIndex = ((index % slides.length) + slides.length) % slides.length;
        if (nextIndex === current) return;

        // horizontal slide: direction from the raw index (current+1 past the end still counts as 'next')
        carousel.setAttribute('data-dir', index > current ? 'next' : 'prev');
        slides.forEach(function (s) { s.classList.remove('is-leaving'); });
        var leaving = slides[current];
        void slides[nextIndex].offsetWidth; // apply the start side before animating in
        leaving.classList.add('is-leaving');
        clearTimeout(leaving._leaveT);
        leaving._leaveT = setTimeout(function () { leaving.classList.remove('is-leaving'); }, 800);

        slides[current].classList.remove('is-active');
        slides[current].setAttribute('aria-hidden', 'true');
        if (dots[current]) {
          dots[current].classList.remove('is-active');
          dots[current].setAttribute('aria-selected', 'false');
        }

        current = nextIndex;
        slides[current].classList.add('is-active');
        slides[current].setAttribute('aria-hidden', 'false');
        if (dots[current]) {
          dots[current].classList.add('is-active');
          dots[current].setAttribute('aria-selected', 'true');
        }
      };

      var stopAuto = function () {
        if (timer) {
          clearInterval(timer);
          timer = null;
        }
      };

      var startAuto = function () {
        stopAuto();
        if (userPaused || isHovering || document.hidden || document.documentElement.classList.contains('a11y-still')) return;
        timer = setInterval(function () {
          goTo(current + 1);
        }, intervalMs);
      };

      if (prevBtn) {
        prevBtn.addEventListener('click', function () {
          goTo(current - 1);
          startAuto();
        });
      }

      if (nextBtn) {
        nextBtn.addEventListener('click', function () {
          goTo(current + 1);
          startAuto();
        });
      }

      dots.forEach(function (dot, i) {
        dot.addEventListener('click', function () {
          goTo(i);
          startAuto();
        });
      });

      if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
          userPaused = !userPaused;
          updatePauseUI();
          if (userPaused) stopAuto();
          else startAuto();
        });
      }

      // no pause on hover: the banner fills the screen, so the mouse is almost always over it

      carousel.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') {
          e.preventDefault();
          goTo(current - 1);
          startAuto();
        } else if (e.key === 'ArrowRight') {
          e.preventDefault();
          goTo(current + 1);
          startAuto();
        }
      });

      carousel.addEventListener(
        'touchstart',
        function (e) {
          if (!e.touches || !e.touches.length) return;
          touchStartX = e.touches[0].clientX;
          touchStartY = e.touches[0].clientY;
          stopAuto();
        },
        { passive: true }
      );

      carousel.addEventListener(
        'touchend',
        function (e) {
          if (!e.changedTouches || !e.changedTouches.length) return;
          var dx = e.changedTouches[0].clientX - touchStartX;
          var dy = e.changedTouches[0].clientY - touchStartY;
          if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
            goTo(dx < 0 ? current + 1 : current - 1);
          }
          startAuto();
        },
        { passive: true }
      );

      document.addEventListener('visibilitychange', function () {
        if (document.hidden) stopAuto();
        else startAuto();
      });

      document.addEventListener('expo:a11y', startAuto);
      updatePauseUI();
      startAuto();
    }
  }

  /* 3. Unified rAF Scroll Controller: Progress Bar, Sticky Header, Back-to-Top, Hero Parallax, Timeline Draw */
  var progressBar = document.getElementById('scroll-progress');
  var header = document.querySelector('header.header-bar');
  var topBtn = document.getElementById('back-to-top');
  var heroViewport = document.querySelector('.hero-carousel-viewport');
  var timelineTrack = document.querySelector('.timeline-track');
  var ticking = false;

  function updateOnScroll() {
    ticking = false;
    var y = window.scrollY || document.documentElement.scrollTop;
    var docH = document.documentElement.scrollHeight - window.innerHeight;

    if (progressBar && docH > 0) {
      progressBar.style.width = Math.min(100, Math.max(0, (y / docH) * 100)).toFixed(2) + '%';
    }
    if (header) {
      header.classList.toggle('is-scrolled', y > 28);
    }
    if (topBtn) {
      topBtn.classList.toggle('is-shown', y > 360);
    }

    if (!still() && heroViewport && y < 900) {
      var activeImg = heroViewport.querySelector('.hero-slide.is-active .hero-slide-img');
      if (activeImg) {
        var shift = Math.min(20, y * 0.06);
        activeImg.style.transform = 'translate3d(0, ' + shift.toFixed(1) + 'px, 0)';
      }
    }

    if (timelineTrack) {
      var rect = timelineTrack.getBoundingClientRect();
      var vh = window.innerHeight || 800;
      var visible = Math.min(1, Math.max(0.08, (vh * 0.72 - rect.top) / Math.max(1, rect.height)));
      timelineTrack.style.setProperty('--timeline-progress', (visible * 100).toFixed(1) + '%');
    }
  }

  function requestScrollTick() {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(updateOnScroll);
    }
  }

  window.addEventListener('scroll', requestScrollTick, { passive: true });
  window.addEventListener('resize', requestScrollTick, { passive: true });
  updateOnScroll();

  if (topBtn) {
    topBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: still() ? 'auto' : 'smooth' });
    });
  }

  /* 3. Instant Non-Blocking Page Transition & Top Loading Bar */
  var loader = document.getElementById('page-loader');
  var mainEl = document.getElementById('main');

  window.addEventListener('pageshow', function () {
    if (loader) loader.classList.remove('is-loading');
    if (mainEl) mainEl.classList.remove('is-leaving');
  });

  document.addEventListener('click', function (e) {
    var link = e.target.closest('a[href]');
    if (!link) return;
    if (link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var href = link.getAttribute('href') || '';
    if (href === '' || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return;
    if (link.origin && link.origin !== window.location.origin) return;

    if (loader) loader.classList.add('is-loading');
    if (!still() && mainEl) mainEl.classList.add('is-leaving');
  });

  if (reduceMotion || !('IntersectionObserver' in window)) {
    document.querySelectorAll('.timeline-item').forEach(function (el) {
      el.classList.add('is-in-view');
    });
    return;
  }

  /* 4. Staggered Scroll-Reveal for Cards & Stat Boxes */
  var revealTargets = document.querySelectorAll('main .card-soft, main .stat-glass-card, .inner-page-surface .reg-fact, .inner-page-surface .reg-steps-panel, .inner-page-surface .service-aside, .inner-page-surface .service-card, .inner-page-surface .reg-section-title, .inner-page-surface .event-day-heading');
  revealTargets.forEach(function (el) {
    var parent = el.parentElement;
    var idx = parent ? Array.prototype.indexOf.call(parent.children, el) : 0;
    el.style.setProperty('--reveal-delay', Math.min(idx * 55, 275) + 'ms');
    el.classList.add('reveal-item');
  });

  var revealObserver = new IntersectionObserver(
    function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealObserver.unobserve(entry.target);
        }
      });
    },
    // threshold 0 (not a %): very tall cards, e.g. the 23-item document list, are only a
    // small fraction on screen at first and would otherwise stay invisible until scrolled
    { threshold: 0, rootMargin: '0px 0px -40px 0px' }
  );

  revealTargets.forEach(function (el) {
    revealObserver.observe(el);
  });

  /* 5. Interactive Timeline Nodes Entering Viewport */
  var timelineItems = document.querySelectorAll('.timeline-item');
  if (timelineItems.length) {
    var tlObserver = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-in-view');
            tlObserver.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.2 }
    );
    timelineItems.forEach(function (el) {
      tlObserver.observe(el);
    });
  }

  /* 6. Smooth Count-Up Animation for Statistics Numbers */
  var statNums = document.querySelectorAll('.stat-glass-card .font-display, main .card-soft .font-display.text-3xl');
  var statObserver = new IntersectionObserver(
    function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        statObserver.unobserve(el);
        var raw = (el.textContent || '').trim();
        var match = raw.match(/^([\d,]+)(.*)$/);
        if (!match) return;
        var target = parseInt(match[1].replace(/,/g, ''), 10);
        var suffix = match[2] || '';
        if (!target || target < 2) return;
        var duration = 1050;
        var start = performance.now();
        function tick(now) {
          var p = Math.min(1, (now - start) / duration);
          var eased = 1 - Math.pow(1 - p, 3);
          el.textContent = Math.round(target * eased).toLocaleString('en-US') + suffix;
          if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
      });
    },
    { threshold: 0.25 }
  );

  statNums.forEach(function (el) {
    statObserver.observe(el);
  });
})();

/* Search / filter card: clear button, "/" shortcut, Esc to clear, searching state */
(function () {
  var inputs = document.querySelectorAll('.search-field-input');
  if (!inputs.length) return;

  inputs.forEach(function (input) {
    var wrap = input.closest('.search-field-wrap');
    var clearBtn = wrap ? wrap.querySelector('.search-clear') : null;
    var form = input.form;

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        var hadValue = input.defaultValue !== '';
        input.value = '';
        input.focus();
        // if the page was already filtered by this keyword, reload without it
        if (hadValue && form) form.requestSubmit ? form.requestSubmit() : form.submit();
      });
    }

    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && input.value !== '') {
        ev.preventDefault();
        input.value = '';
      }
    });

    if (form) {
      form.addEventListener('submit', function () {
        form.classList.add('is-searching');
      });
    }
  });

  // press "/" anywhere (not while typing) to jump to the search box
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== '/' || ev.ctrlKey || ev.metaKey || ev.altKey) return;
    var t = ev.target;
    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
    ev.preventDefault();
    inputs[0].focus();
    inputs[0].select();
  });
})();

/* ==========================================================
   3D TECH LAYER: card tilt + stats-band particle network
   ========================================================== */
(function () {
  var still = window.expoA11y ? window.expoA11y.still : function () { return false; };
  var reduceMotion = still();
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var wide = function () { return window.innerWidth >= 1024; };
  if (reduceMotion) return;

  /* ---------- 1) Card tilt ---------- */
  if (finePointer) {
    var selector = [
      '.card-soft-hover:not(.event-card-timeline):not(.event-card-exhibition)',
      '.stat-glass-card',
      '.reg-fact'
    ].join(',');
    var MAX = 7; // degrees

    document.querySelectorAll(selector).forEach(function (card) {
      card.classList.add('tilt-3d');
      if (getComputedStyle(card).position === 'static') card.style.position = 'relative';
      var glare = document.createElement('span');
      glare.className = 'tilt-glare';
      glare.setAttribute('aria-hidden', 'true');
      card.appendChild(glare);

      var raf = 0;
      card.addEventListener('mousemove', function (ev) {
        if (!wide() || still()) return;
        var r = card.getBoundingClientRect();
        var px = (ev.clientX - r.left) / r.width;   // 0..1
        var py = (ev.clientY - r.top) / r.height;   // 0..1
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(function () {
          card.classList.add('is-tilting');
          card.style.transform =
            'perspective(900px) rotateX(' + ((0.5 - py) * MAX).toFixed(2) + 'deg) rotateY(' +
            ((px - 0.5) * MAX).toFixed(2) + 'deg) translateY(-4px)';
          card.style.setProperty('--gx', (px * 100).toFixed(1) + '%');
          card.style.setProperty('--gy', (py * 100).toFixed(1) + '%');
        });
      });
      card.addEventListener('mouseleave', function () {
        cancelAnimationFrame(raf);
        card.classList.remove('is-tilting');
        card.style.transform = '';
      });
    });
  }

  /* ---------- 2) Particle networks (stats band, footer, …) ---------- */
  if (window.innerWidth < 768) return;
  document.querySelectorAll('canvas.tech-network').forEach(initNetwork);

  function initNetwork(canvas) {
    if (!canvas.getContext) return;
    var ctx = canvas.getContext('2d');
    var band = canvas.parentElement;
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var W = 0, H = 0, pts = [], running = false, visible = false;
    var mouse = { x: 0, y: 0, tx: 0, ty: 0 };
    var LINK = 140;

    function resize() {
      var r = band.getBoundingClientRect();
      W = r.width; H = r.height;
      canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var count = Math.round(Math.min(90, Math.max(36, (W * H) / 9000)));
      pts = [];
      for (var i = 0; i < count; i++) {
        var z = 0.35 + Math.random() * 0.65;          // depth: 0.35 far … 1 near
        pts.push({
          x: Math.random() * W, y: Math.random() * H, z: z,
          ox: 0, oy: 0,
          gold: Math.random() < 0.22
        });
      }
    }

    function frame() {
      if (!running) return;
      mouse.x += (mouse.tx - mouse.x) * 0.05;
      mouse.y += (mouse.ty - mouse.y) * 0.05;
      ctx.clearRect(0, 0, W, H);

      var i, j, a, b, ax, ay, dx, dy, d;
      for (i = 0; i < pts.length; i++) {
        a = pts[i];
        // still until the mouse moves: soft pull toward the cursor + gentle parallax
        var tox = 0, toy = 0;
        if (mouse.on) {
          dx = mouse.cx - a.x; dy = mouse.cy - a.y;
          d = Math.sqrt(dx * dx + dy * dy);
          if (d < 180 && d > 0.1) { var pull = (1 - d / 180) * 22 * a.z; tox = dx / d * pull; toy = dy / d * pull; }
        }
        a.ox += (tox - a.ox) * 0.06; a.oy += (toy - a.oy) * 0.06;
        a.px = a.x + a.ox + mouse.x * 30 * a.z;   // nearer points move more
        a.py = a.y + a.oy + mouse.y * 20 * a.z;
      }
      for (i = 0; i < pts.length; i++) {
        a = pts[i]; ax = a.px; ay = a.py;
        for (j = i + 1; j < pts.length; j++) {
          b = pts[j];
          dx = ax - b.px; dy = ay - b.py;
          if (Math.abs(dx) > LINK || Math.abs(dy) > LINK) continue;
          d = Math.sqrt(dx * dx + dy * dy);
          if (d < LINK) {
            var alpha = (1 - d / LINK) * 0.32 * Math.min(a.z, b.z);
            ctx.strokeStyle = (a.gold && b.gold) ? 'rgba(220, 180, 108,' + alpha + ')' : 'rgba(150,190,255,' + alpha + ')';
            ctx.lineWidth = 0.7 * Math.min(a.z, b.z);
            ctx.beginPath(); ctx.moveTo(ax, ay); ctx.lineTo(b.px, b.py); ctx.stroke();
          }
        }
      }
      for (i = 0; i < pts.length; i++) {
        a = pts[i];
        ctx.beginPath();
        ctx.fillStyle = a.gold ? 'rgba(220, 180, 108,' + (0.45 + a.z * 0.5) + ')' : 'rgba(175,205,255,' + (0.35 + a.z * 0.5) + ')';
        ctx.shadowColor = a.gold ? 'rgba(220, 180, 108,0.8)' : 'rgba(120,170,255,0.8)';
        ctx.shadowBlur = 6 * a.z;
        ctx.arc(a.px, a.py, 0.8 + a.z * 1.8, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.shadowBlur = 0;
      requestAnimationFrame(frame);
    }

    function start() { if (!running && visible && !document.hidden && !still()) { running = true; requestAnimationFrame(frame); } }
    function stop() { running = false; }

    resize();
    canvas.classList.add('is-ready');
    band.addEventListener('mousemove', function (ev) {
      var r = band.getBoundingClientRect();
      mouse.tx = (ev.clientX - r.left) / r.width - 0.5;
      mouse.ty = (ev.clientY - r.top) / r.height - 0.5;
      mouse.cx = ev.clientX - r.left; mouse.cy = ev.clientY - r.top; mouse.on = true;
    });
    band.addEventListener('mouseleave', function () { mouse.tx = 0; mouse.ty = 0; mouse.on = false; });

    var resizeT = 0;
    window.addEventListener('resize', function () { clearTimeout(resizeT); resizeT = setTimeout(resize, 200); });
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
    document.addEventListener('expo:a11y', function () { still() ? stop() : start(); });

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        visible = entries[0].isIntersecting;
        visible ? start() : stop();
      }, { rootMargin: '80px' }).observe(band);
    } else { visible = true; start(); }
  }
})();

/* Mascot: slide in, greet once, toggle bubble on click, hide for the session */
(function () {
  var root = document.getElementById('site-mascot');
  if (!root) return;
  try { sessionStorage.removeItem('mascotHidden'); } catch (e) {}
  root.hidden = false;
  document.body.classList.add("has-mascot");
  var fig = root.querySelector('.mascot-figure');
  var closeBtn = root.querySelector('.mascot-close');
  var talkTimer;
  function talk(ms) {
    root.classList.add('is-talking');
    clearTimeout(talkTimer);
    if (ms) talkTimer = setTimeout(function () { root.classList.remove('is-talking'); }, ms);
  }
  setTimeout(function () { root.classList.add('is-in'); }, 600);
  // Phones: no pop-up greeting, and step aside while the reader scrolls down
  var phone = window.matchMedia('(max-width: 767px)');
  var lastY = window.scrollY;
  window.addEventListener('scroll', function () {
    var y = window.scrollY;
    if (!phone.matches) { root.classList.remove('is-tucked'); lastY = y; return; }
    if (Math.abs(y - lastY) < 8) return;
    root.classList.toggle('is-tucked', y > lastY && y > 40);
    lastY = y;
  }, { passive: true });
  var greeted = false;
  try { greeted = sessionStorage.getItem('mascotGreeted') === '1'; } catch (e) {}
  if (!greeted && !phone.matches) {
    setTimeout(function () { talk(6000); }, 1500);
    try { sessionStorage.setItem('mascotGreeted', '1'); } catch (e) {}
  }
  fig.addEventListener('click', function () {
    if (root.classList.contains('is-talking')) { root.classList.remove('is-talking'); clearTimeout(talkTimer); }
    else talk(0);
  });
  closeBtn.addEventListener('click', function () {
    root.classList.remove('is-talking');
    clearTimeout(talkTimer);
  });
})();

/* Header: if the menu is too long for the screen, switch to the hamburger instead of overflowing */
(function () {
  var bar = document.querySelector('header.header-bar');
  var pill = bar && bar.querySelector('.nav-pill-shell');
  if (!pill) return;
  function fit() {
    bar.classList.remove('nav-compact');
    if (pill.offsetWidth > pill.parentNode.clientWidth + 1 || pill.scrollWidth > pill.clientWidth + 1) bar.classList.add('nav-compact');
  }
  fit();
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  window.addEventListener('load', fit);
  window.addEventListener('resize', fit);
})();

/* Footer QR codes: click to enlarge. Without JS the link simply opens the image. */
(function () {
  var links = document.querySelectorAll('a[data-qr]');
  if (!links.length || typeof HTMLDialogElement === 'undefined') return;
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    n.className = cls;
    if (text) n.textContent = text;
    return n;
  }
  links.forEach(function (link) {
    link.setAttribute('aria-haspopup', 'dialog');
    link.addEventListener('click', function (ev) {
      if (ev.ctrlKey || ev.metaKey || ev.shiftKey) return;
      ev.preventDefault();
      var d = link.dataset;
      var small = link.querySelector('img');
      var dlg = el('dialog', 'qr-dlg');
      dlg.setAttribute('aria-label', small.alt);
      var x = el('button', 'qr-dlg-x', '×');
      x.type = 'button';
      x.setAttribute('aria-label', d.qrClose);
      x.title = d.qrClose;
      var img = el('img', 'qr-dlg-img');
      img.src = link.href;
      img.alt = small.alt;
      dlg.append(x, el('p', 'qr-dlg-title', d.qrTitle), img);
      if (/^https?:\/\//i.test(d.qrUrl)) {
        var go = el('a', 'qr-dlg-link', d.qrOpen);
        go.href = d.qrUrl;
        go.target = '_blank';
        go.rel = 'noopener';
        dlg.append(go);
      }
      x.addEventListener('click', function () { dlg.close(); });
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      dlg.addEventListener('close', function () { dlg.remove(); link.focus(); });
      document.body.append(dlg);
      dlg.showModal();
    });
  });
})();

/* Mascot hover greeting: rotate a few friendly lines */
(function () {
  var fig = document.querySelector('.site-mascot .mascot-figure');
  var hello = fig && fig.querySelector('.mascot-hello');
  if (!hello) return;
  var th = document.documentElement.lang !== 'en';
  var lines = th
    ? ['สวัสดีครับ 👋', 'ยินดีต้อนรับครับ ✨', 'มางาน Expo กันนะครับ!', 'ลงทะเบียนหรือยังครับ?']
    : ['Hello! 👋', 'Welcome! ✨', 'See you at the Expo!', 'Registered yet?'];
  var i = 0;
  hello.textContent = lines[0];
  fig.addEventListener('mouseleave', function () {
    i = (i + 1) % lines.length;
    setTimeout(function () { hello.textContent = lines[i]; }, 300);
  });
})();

/* Light-show hover for every interactive card (same look as the highlight cards).
   Adds two decorative layers per card instead of using ::before/::after,
   so each card's own pseudo-elements stay untouched. */
(function () {
  // only the main clickable cards — not timeline/booth/info boxes (keep it tasteful)
  var sel = '.reg-grid > .card-soft-hover, .speakers-grid .card-soft-hover'; // news cards have their own hover
  document.querySelectorAll(sel).forEach(function (card) {
    if (card.querySelector(':scope > .fx-ring')) return;
    card.classList.add('fx-card');
    var ring = document.createElement('span');
    ring.className = 'fx-ring';
    ring.setAttribute('aria-hidden', 'true');
    var shine = document.createElement('span');
    shine.className = 'fx-shine';
    shine.setAttribute('aria-hidden', 'true');
    shine.appendChild(document.createElement('i'));
    card.appendChild(ring);
    card.appendChild(shine);
  });
})();

/* Selects marked data-auto-submit send their form on change
   (the CSP blocks inline onchange="..."). */
document.addEventListener('change', function (e) {
  var el = e.target;
  if (el.matches && el.matches('select[data-auto-submit]') && el.form) el.form.submit();
});
