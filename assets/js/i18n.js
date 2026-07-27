(function () {
  'use strict';

  var STORAGE_KEY = 'tfs-lang';
  var DEFAULT_LANG = 'tr';
  var SUPPORTED = ['tr', 'en'];

  function getQueryLang() {
    try {
      var p = new URLSearchParams(window.location.search);
      var l = p.get('lang');
      return SUPPORTED.includes(l) ? l : null;
    } catch (e) { return null; }
  }

  function getStored() {
    try { return localStorage.getItem(STORAGE_KEY) || DEFAULT_LANG; } catch (e) { return DEFAULT_LANG; }
  }

  function setStored(lang) {
    try { localStorage.setItem(STORAGE_KEY, lang); } catch (e) {}
  }

  function updateHreflang(lang) {
    var base = window.location.pathname;
    var trUrl  = window.location.origin + base;
    var enUrl  = window.location.origin + base + '?lang=en';

    var canonical = document.querySelector('link[rel="canonical"]');
    if (canonical) {
      canonical.href = lang === 'en' ? enUrl : trUrl;
    }

    var hreflangTr = document.querySelector('link[hreflang="tr"]');
    var hreflangEn = document.querySelector('link[hreflang="en"]');
    var hreflangXd = document.querySelector('link[hreflang="x-default"]');

    if (!hreflangTr) {
      hreflangTr = document.createElement('link');
      hreflangTr.rel = 'alternate';
      hreflangTr.setAttribute('hreflang', 'tr');
      document.head.appendChild(hreflangTr);
    }
    if (!hreflangEn) {
      hreflangEn = document.createElement('link');
      hreflangEn.rel = 'alternate';
      hreflangEn.setAttribute('hreflang', 'en');
      document.head.appendChild(hreflangEn);
    }
    if (!hreflangXd) {
      hreflangXd = document.createElement('link');
      hreflangXd.rel = 'alternate';
      hreflangXd.setAttribute('hreflang', 'x-default');
      document.head.appendChild(hreflangXd);
    }

    hreflangTr.href = trUrl;
    hreflangEn.href = enUrl;
    hreflangXd.href = trUrl;
  }

  function updateUrlParam(lang) {
    try {
      var url = new URL(window.location.href);
      if (lang === DEFAULT_LANG) {
        url.searchParams.delete('lang');
      } else {
        url.searchParams.set('lang', lang);
      }
      history.replaceState(null, '', url.toString());
    } catch (e) {}
  }

  function updateTitle(lang) {
    var titles = document.querySelectorAll('title[data-lang]');
    if (!titles.length) return;
    titles.forEach(function (t) {
      if (t.getAttribute('data-lang') === lang) {
        document.title = t.textContent;
      }
    });
  }

  function applyLang(lang, skipUrlUpdate) {
    document.documentElement.lang = lang;
    document.documentElement.setAttribute('data-current-lang', lang);

    document.querySelectorAll('.lang-btn').forEach(function (btn) {
      var active = btn.getAttribute('data-lang') === lang;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', String(active));
    });

    updateTitle(lang);
    updateHreflang(lang);

    if (!skipUrlUpdate) {
      updateUrlParam(lang);
    }

    document.dispatchEvent(new CustomEvent('langchange', { detail: { lang: lang } }));
  }

  function init() {
    var queryLang = getQueryLang();
    var lang = queryLang || getStored();
    setStored(lang);
    applyLang(lang, true);

    document.querySelectorAll('.lang-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var newLang = btn.getAttribute('data-lang');
        if (!newLang || newLang === document.documentElement.lang) return;
        setStored(newLang);
        applyLang(newLang, false);
      });
    });

    window.addEventListener('popstate', function () {
      var l = getQueryLang() || DEFAULT_LANG;
      setStored(l);
      applyLang(l, true);
    });
  }

  if (document.readyState !== 'loading') {
    init();
  } else {
    document.addEventListener('DOMContentLoaded', init);
  }
})();
