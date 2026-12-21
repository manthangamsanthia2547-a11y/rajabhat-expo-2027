/**
 * Rajabhat Expo 2027 — Micro-Interaction Engine
 * GPU-friendly (transform/opacity), touch-safe, prefers-reduced-motion aware.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
      var userPaused = reduceMotion;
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
        if (userPaused || isHovering || document.hidden) return;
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

      carousel.addEventListener('mouseenter', function () {
        isHovering = true;
        stopAuto();
      });

      carousel.addEventListener('mouseleave', function () {
        isHovering = false;
        startAuto();
      });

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

    if (!reduceMotion && heroViewport && y < 900) {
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
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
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
    if (!reduceMotion && mainEl) mainEl.classList.add('is-leaving');
  });

  if (reduceMotion || !('IntersectionObserver' in window)) {
    document.querySelectorAll('.timeline-item').forEach(function (el) {
      el.classList.add('is-in-view');
    });
    return;
  }

  /* 4. Staggered Scroll-Reveal for Cards & Stat Boxes */
  var revealTargets = document.querySelectorAll('main .card-soft, main .stat-glass-card');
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
    { threshold: 0.08, rootMargin: '0px 0px -20px 0px' }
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
