/* ==========================================================================
   Uluslararası Film Araştırmaları Sempozyumu - Ana JavaScript
   Vanilla JS, performans odaklı
   ========================================================================== */

(function () {
  'use strict';

  const domReady = (fn) => {
    if (document.readyState !== 'loading') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  };

  domReady(() => {
    initMobileNav();
    initSubmenus();
    initScrollHeader();
    initFadeIn();
    initBackToTop();
    initCountdown();
    initCopyButtons();
    initLightbox();
    initHashScroll();
    initActiveNav();
    initNewsSlider();
  });

  function initMobileNav() {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.primary-nav');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      nav.classList.toggle('is-open');
      document.body.classList.toggle('has-nav-open', !expanded);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        toggle.setAttribute('aria-expanded', 'false');
        nav.classList.remove('is-open');
        document.body.classList.remove('has-nav-open');
        toggle.focus();
      }
    });

    nav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', (e) => {
        const isSubmenuTrigger = link.closest('.nav-item--has-submenu') &&
                                 !link.classList.contains('submenu-link');
        if (isSubmenuTrigger) return;
        if (nav.classList.contains('is-open')) {
          toggle.setAttribute('aria-expanded', 'false');
          nav.classList.remove('is-open');
          document.body.classList.remove('has-nav-open');
        }
      });
    });
  }

  function initSubmenus() {
    const submenuTriggers = document.querySelectorAll('.nav-item--has-submenu > .nav-link');
    submenuTriggers.forEach((trigger) => {
      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        const isOpen = trigger.getAttribute('aria-expanded') === 'true';
        closeAllSubmenus();
        if (!isOpen) {
          trigger.setAttribute('aria-expanded', 'true');
          const submenu = trigger.nextElementSibling;
          if (submenu) submenu.classList.add('is-open');
        }
      });
    });

    document.addEventListener('click', (e) => {
      const insideSubmenuItem = e.target.closest('.nav-item--has-submenu');
      const clickedSubmenuLink = e.target.closest('.submenu-link');
      if (!insideSubmenuItem || clickedSubmenuLink) {
        closeAllSubmenus();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeAllSubmenus();
    });
  }

  function closeAllSubmenus() {
    document.querySelectorAll('.nav-item--has-submenu > .nav-link[aria-expanded="true"]').forEach((trigger) => {
      trigger.setAttribute('aria-expanded', 'false');
      const submenu = trigger.nextElementSibling;
      if (submenu) submenu.classList.remove('is-open');
    });
  }

  function initScrollHeader() {
    const header = document.querySelector('.site-header');
    if (!header) return;

    let ticking = false;
    const onScroll = () => {
      if (!ticking) {
        window.requestAnimationFrame(() => {
          header.classList.toggle('is-scrolled', window.scrollY > 20);
          ticking = false;
        });
        ticking = true;
      }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  function initFadeIn() {
    const elements = document.querySelectorAll('.fade-in');
    if (!('IntersectionObserver' in window) || elements.length === 0) {
      elements.forEach((el) => el.classList.add('is-visible'));
      return;
    }

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -50px 0px' }
    );

    elements.forEach((el) => observer.observe(el));
  }

  function initBackToTop() {
    const btn = document.querySelector('.back-to-top');
    if (!btn) return;

    let ticking = false;
    const onScroll = () => {
      if (!ticking) {
        window.requestAnimationFrame(() => {
          btn.classList.toggle('is-visible', window.scrollY > 400);
          ticking = false;
        });
        ticking = true;
      }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  function initCountdown() {
    const countdown = document.querySelector('[data-countdown]');
    if (!countdown) return;

    const targetDate = new Date(countdown.dataset.countdown).getTime();

    const daysEl = countdown.querySelector('[data-days]');
    const hoursEl = countdown.querySelector('[data-hours]');
    const minutesEl = countdown.querySelector('[data-minutes]');
    const secondsEl = countdown.querySelector('[data-seconds]');

    if (!daysEl || !hoursEl || !minutesEl || !secondsEl) return;

    const pad = (n) => String(n).padStart(2, '0');

    const update = () => {
      const now = Date.now();
      const diff = targetDate - now;

      if (diff <= 0) {
        daysEl.textContent = '00';
        hoursEl.textContent = '00';
        minutesEl.textContent = '00';
        secondsEl.textContent = '00';
        return;
      }

      const days = Math.floor(diff / (1000 * 60 * 60 * 24));
      const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
      const seconds = Math.floor((diff % (1000 * 60)) / 1000);

      daysEl.textContent = pad(days);
      hoursEl.textContent = pad(hours);
      minutesEl.textContent = pad(minutes);
      secondsEl.textContent = pad(seconds);
    };

    update();
    setInterval(update, 1000);
  }

  function initCopyButtons() {
    const buttons = document.querySelectorAll('.copy-btn[data-copy]');
    if (!buttons.length) return;

    const showCopied = (btn) => {
      const textEl = btn.querySelector('.copy-btn-text');
      const original = textEl ? textEl.textContent : '';
      btn.classList.add('is-copied');
      if (textEl) textEl.textContent = 'Kopyalandı';
      btn.setAttribute('aria-live', 'polite');
      window.setTimeout(() => {
        btn.classList.remove('is-copied');
        if (textEl) textEl.textContent = original;
      }, 1800);
    };

    const fallbackCopy = (text) => {
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.setAttribute('readonly', '');
      ta.style.position = 'absolute';
      ta.style.left = '-9999px';
      document.body.appendChild(ta);
      ta.select();
      let ok = false;
      try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
      document.body.removeChild(ta);
      return ok;
    };

    buttons.forEach((btn) => {
      btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const text = btn.getAttribute('data-copy') || '';
        if (!text) return;
        try {
          if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            showCopied(btn);
          } else if (fallbackCopy(text)) {
            showCopied(btn);
          }
        } catch (err) {
          if (fallbackCopy(text)) showCopied(btn);
        }
      });
    });
  }

  function initLightbox() {
    const triggers = document.querySelectorAll('a[data-lightbox]');
    const lightbox = document.getElementById('lightbox');
    if (!triggers.length || !lightbox) return;

    const imgEl = lightbox.querySelector('.lightbox-image');
    const captionEl = lightbox.querySelector('.lightbox-caption');
    const closeBtn = lightbox.querySelector('.lightbox-close');
    const prevBtn = lightbox.querySelector('.lightbox-prev');
    const nextBtn = lightbox.querySelector('.lightbox-next');
    const downloadBtn = lightbox.querySelector('.lightbox-download');

    const items = Array.from(triggers).map((a) => {
      const src = a.getAttribute('href');
      const fileName = src.split('/').pop() || 'image';
      return {
        src: src,
        title: a.getAttribute('data-title') || '',
        download: fileName
      };
    });

    let current = 0;
    let lastFocus = null;

    const render = () => {
      const item = items[current];
      if (!item) return;
      imgEl.src = item.src;
      imgEl.alt = item.title;
      captionEl.textContent = (current + 1) + ' / ' + items.length + ' — ' + item.title;
      if (downloadBtn) {
        downloadBtn.href = item.src;
        downloadBtn.setAttribute('download', item.download);
      }
    };

    const open = (index) => {
      current = index;
      lastFocus = document.activeElement;
      render();
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
      document.body.classList.add('lightbox-open');
      closeBtn.focus();
    };

    const close = () => {
      lightbox.classList.remove('is-open');
      lightbox.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('lightbox-open');
      imgEl.src = '';
      if (lastFocus && typeof lastFocus.focus === 'function') {
        lastFocus.focus();
      }
    };

    const go = (delta) => {
      current = (current + delta + items.length) % items.length;
      render();
    };

    triggers.forEach((a, idx) => {
      a.addEventListener('click', (e) => {
        e.preventDefault();
        open(idx);
      });
    });

    closeBtn.addEventListener('click', close);
    prevBtn.addEventListener('click', () => go(-1));
    nextBtn.addEventListener('click', () => go(1));

    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox) close();
    });

    document.addEventListener('keydown', (e) => {
      if (!lightbox.classList.contains('is-open')) return;
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowLeft') go(-1);
      else if (e.key === 'ArrowRight') go(1);
    });
  }

  function initHashScroll() {
    const banner = document.querySelector('.page-banner');
    if (!banner) return;
    if (!banner.id) banner.id = 'page-top';
    const topId = banner.id;

    if (window.location.hash && window.location.hash !== '#' + topId) {
      requestAnimationFrame(() => {
        banner.scrollIntoView({ behavior: 'auto', block: 'start' });
        history.replaceState(null, '', window.location.pathname + window.location.search);
      });
    }

    document.querySelectorAll('a[href*="#"]').forEach((a) => {
      a.addEventListener('click', (e) => {
        const href = a.getAttribute('href') || '';
        if (href.startsWith('#') && href.length > 1) {
          e.preventDefault();
          banner.scrollIntoView({ behavior: 'smooth', block: 'start' });
          history.replaceState(null, '', window.location.pathname + window.location.search);
        }
      });
    });
  }

  function initActiveNav() {
    const path = window.location.pathname.split('/').pop() || 'index.html';
    const links = document.querySelectorAll('.nav-link, .submenu-link');
    links.forEach((link) => {
      const href = link.getAttribute('href');
      if (!href) return;
      if (href === path) {
        link.classList.add('is-active');
      }
    });
  }

  function initNewsSlider() {
    const slider = document.getElementById('news-slider');
    if (!slider) return;
    const prevBtn = document.querySelector('[data-news-prev]');
    const nextBtn = document.querySelector('[data-news-next]');

    const items = [
      { type: 'Duyuru', date: '1 Haziran 2026', title: 'Bildiri Çağrısı Yayımlandı', desc: '5. Uluslararası Film Araştırmaları Sempozyumu bildiri çağrısı yayımlandı. Başvurular 15 Eylül 2026\'ya kadar kabul edilecektir.', link: 'basvuru-sartlari.html', image: 'assets/img/news/bildiri-cagri.svg' },
      { type: 'Haber',  date: '15 Mayıs 2026', title: 'Bilim Kurulu Belirlendi', desc: 'Türkiye ve dünyadan 40+ akademisyenden oluşan Bilim Kurulu tamamlandı. Detaylı listeye Bilim Kurulu sayfasından ulaşabilirsiniz.', link: 'bilim-kurulu.html', image: 'assets/img/news/bilim-kurulu.svg' },
      { type: 'Duyuru', date: '10 Mayıs 2026', title: 'Önemli Tarihler Açıklandı', desc: 'Sempozyum tarihleri, son bildiri, kabul bildirimi ve kayıt için kritik tarihler yayımlandı.', link: 'onemli-tarihler.html', image: 'assets/img/news/tarihler.svg' },
      { type: 'Haber',  date: '28 Nisan 2026', title: 'Keynote Konuşmacıları', desc: 'Dünya sinema araştırmaları alanında öncü isimler 5. edisyonumuzda ağırlanacak. İlk konuşmacılar açıklandı.', link: 'index.html#speakers-title', image: 'assets/img/news/konusmacilar.svg' },
      { type: 'Duyuru', date: '20 Nisan 2026', title: 'Kayıt Ücretleri Belirlendi', desc: 'Akademisyenler, lisansüstü öğrenciler ve dinleyiciler için kayıt ücretleri açıklandı. Erken kayıt avantajları mevcut.', link: 'kayit.html', image: 'assets/img/news/kayit-ucret.svg' },
      { type: 'Haber',  date: '15 Nisan 2026', title: '2025 Bildiri Kitabı Yayında', desc: '4. Uluslararası Film Araştırmaları Sempozyumu tam metin bildirileri dijital ISBN ile yayımlandı.', link: 'arsiv.html#kitap-2025', image: 'assets/img/news/bildiri-kitabi.svg' }
    ];

    const escapeHTML = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    slider.innerHTML = items.map((it) => {
      const badgeClass = it.type === 'Duyuru' ? 'news-card-badge--duyuru' : 'news-card-badge--haber';
      return `
      <article class="news-card">
        <a href="${escapeHTML(it.image)}" class="news-card-image-wrap" data-lightbox="news" data-title="${escapeHTML(it.title)}" aria-label="${escapeHTML(it.title)} görselini büyüt ve indir">
          <img src="${escapeHTML(it.image)}" alt="${escapeHTML(it.title)}" class="news-card-image" loading="lazy" width="400" height="200">
          <span class="news-card-image-zoom" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
          </span>
        </a>
        <div class="news-card-meta">
          <span class="news-card-badge ${badgeClass}">${escapeHTML(it.type)}</span>
          <span class="news-card-date">${escapeHTML(it.date)}</span>
        </div>
        <h3 class="news-card-title">${escapeHTML(it.title)}</h3>
        <p class="news-card-desc">${escapeHTML(it.desc)}</p>
        <a href="${escapeHTML(it.link)}" class="news-card-link">Devamını Oku →</a>
      </article>`;
    }).join('');

    const cardWidth = () => {
      const first = slider.querySelector('.news-card');
      if (!first) return 320;
      return first.getBoundingClientRect().width + 24;
    };

    const updateButtons = () => {
      if (!prevBtn || !nextBtn) return;
      const max = slider.scrollWidth - slider.clientWidth - 2;
      prevBtn.disabled = slider.scrollLeft <= 2;
      nextBtn.disabled = slider.scrollLeft >= max;
    };

    if (prevBtn) prevBtn.addEventListener('click', () => slider.scrollBy({ left: -cardWidth(), behavior: 'smooth' }));
    if (nextBtn) nextBtn.addEventListener('click', () => slider.scrollBy({ left: cardWidth(), behavior: 'smooth' }));
    slider.addEventListener('scroll', updateButtons, { passive: true });
    window.addEventListener('resize', updateButtons);
    updateButtons();
  }
})();

/* ==========================================================================
   Dil Değiştirici (Google Translate)
   ========================================================================== */
(function initLangSwitch() {
  const STORAGE_KEY = 'tfs-lang';
  const GT_COOKIE = 'googtrans';
  const buttons = document.querySelectorAll('.lang-btn');
  if (!buttons.length) return;

  const stored = localStorage.getItem(STORAGE_KEY) || 'tr';
  document.documentElement.lang = stored;

  const setActive = (lang) => {
    buttons.forEach((b) => {
      const active = b.dataset.lang === lang;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-pressed', String(active));
    });
    document.documentElement.lang = lang;
  };

  setActive(stored);

  const purgeGoogleArtifacts = () => {
    const sels = [
      'body > .skiptranslate',
      'body > font[style*="vertical-align"]',
      'body > iframe.skiptranslate',
      '.goog-te-banner-frame',
      '.goog-te-balloon-frame',
    ];
    sels.forEach((s) => document.querySelectorAll(s).forEach((el) => el.remove()));
  };
  new MutationObserver(purgeGoogleArtifacts)
    .observe(document.body, { childList: true });

  const clearGTCookies = () => {
    const names = [
      `${GT_COOKIE}=`,
      `${GT_COOKIE}_=`,
      `${GT_COOKIE}_/tr/=`,
      `${GT_COOKIE}_/tr/en=`,
      `${GT_COOKIE}_/en/tr=`,
    ];
    const host = location.hostname;
    const domains = [host, '.' + host, ''];
    names.forEach((n) => {
      domains.forEach((d) => {
        const v = encodeURIComponent('/tr/tr') + '; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (d ? '; domain=' + d : '');
        document.cookie = n.split('=')[0] + '=' + v;
      });
    });
  };

  const setGTCookie = (lang) => {
    const v = `/tr/${lang}`;
    const expires = 'Fri, 31 Dec 9999 23:59:59 GMT';
    document.cookie = `${GT_COOKIE}=${v}; expires=${expires}; path=/`;
    document.cookie = `${GT_COOKIE}_=${v}; expires=${expires}; path=/`;
  };

  const applyLang = (lang) => {
    localStorage.setItem(STORAGE_KEY, lang);
    setActive(lang);
    if (lang === 'tr') {
      clearGTCookies();
      const doReload = () => location.reload();
      if (window.google && google.translate && google.translate.TranslateElement) {
        const sel = document.querySelector('.goog-te-combo');
        if (sel) {
          sel.value = 'tr';
          sel.dispatchEvent(new Event('change'));
          setTimeout(doReload, 600);
          return;
        }
      }
      doReload();
    } else {
      setGTCookie(lang);
      if (window.google && google.translate && google.translate.TranslateElement) {
        const sel = document.querySelector('.goog-te-combo');
        if (sel) {
          sel.value = 'en';
          sel.dispatchEvent(new Event('change'));
          return;
        }
      }
      loadGoogleTranslate('en');
    }
  };

  const loadGoogleTranslate = (lang) => {
    if (window.__gtLoading) return;
    window.__gtLoading = true;
    window.googleTranslateElementInit = function () {
      new google.translate.TranslateElement(
        { pageLanguage: 'tr', includedLanguages: 'tr,en', autoDisplay: false, layout: google.translate.TranslateElement.InlineLayout.SIMPLE },
        'google_translate_element'
      );
      const apply = () => {
        const sel = document.querySelector('.goog-te-combo');
        if (sel) {
          sel.value = lang;
          sel.dispatchEvent(new Event('change'));
        } else {
          setTimeout(apply, 150);
        }
      };
      apply();
    };
    const s = document.createElement('script');
    s.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
    s.async = true;
    s.defer = true;
    s.onerror = () => { window.__gtLoading = false; };
    document.head.appendChild(s);
  };

  buttons.forEach((b) => {
    b.addEventListener('click', (e) => {
      e.preventDefault();
      const lang = b.dataset.lang;
      if (lang === localStorage.getItem(STORAGE_KEY)) return;
      applyLang(lang);
    });
  });

  if (stored === 'en') {
    setGTCookie('en');
    loadGoogleTranslate('en');
  }
})();
