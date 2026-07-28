(function () {
  'use strict';

  const CMS_ENDPOINT = '/cms-api.php';
  const CACHE_MS = 0;
  let _cache = null;
  let _cacheTime = 0;

  async function fetchCMS(page = 'index') {
    const now = Date.now();
    if (_cache && (now - _cacheTime < CACHE_MS)) return _cache;

    try {
      const res = await fetch(`${CMS_ENDPOINT}?page=${encodeURIComponent(page)}`);
      if (!res.ok) return null;
      _cache = await res.json();
      _cacheTime = now;
      return _cache;
    } catch {
      return null;
    }
  }

  function get(data, section, key, lang) {
    return data?.content?.[section]?.[key]?.[lang]
        || data?.content?.[section]?.[key]?.['both']
        || null;
  }

  function currentLang() {
    return document.documentElement.getAttribute('data-current-lang')
        || document.documentElement.lang
        || 'tr';
  }

  function updateText(selector, value) {
    if (!value) return;
    document.querySelectorAll(selector).forEach(el => { el.textContent = value; });
  }

  function applyContent(data) {
    const lang = currentLang();

    const hero_title    = get(data,'hero','title',lang);
    const hero_subtitle = get(data,'hero','subtitle',lang);
    const hero_eyebrow  = get(data,'hero','eyebrow',lang);
    const hero_date     = get(data,'hero','date',lang);
    const hero_venue    = get(data,'hero','venue',lang);

    if (hero_eyebrow) {
      document.querySelectorAll('.hero-eyebrow [data-lang="' + lang + '"]').forEach(el => el.textContent = hero_eyebrow);
    }
    if (hero_title) {
      document.querySelectorAll('#hero-title [data-lang="' + lang + '"]').forEach(el => el.textContent = hero_title);
    }
    if (hero_subtitle) {
      document.querySelectorAll('.hero-subtitle [data-lang="' + lang + '"]').forEach(el => el.textContent = hero_subtitle);
    }

    const statKeys = ['stat1','stat2','stat3','stat4'];
    statKeys.forEach((sk, i) => {
      const num  = get(data,'stats',sk+'_number','both');
      const lbl  = get(data,'stats',sk+'_label',lang);
      const items = document.querySelectorAll('.stat-item');
      if (items[i]) {
        if (num) { const n = items[i].querySelector('.stat-number'); if(n) n.textContent = num; }
        if (lbl) { const l = items[i].querySelector('.stat-label [data-lang="'+lang+'"]'); if(l) l.textContent = lbl; }
      }
    });

    if (data.speakers && data.speakers.length) {
      applySpeakers(data.speakers);
    }

    if (data.news && data.news.length) {
      applyNews(data.news);
    }

    if (data.important_dates && data.important_dates.length) {
      applyDates(data.important_dates);
    }

    if (data.partners && data.partners.length) {
      applyPartners(data.partners);
    }

    if (data.committee && data.committee.length) {
      applyCommittee(data.committee);
    }

    if (data.archive && data.archive.length) {
      applyArchive(data.archive);
    }

    if (data.page_sections && data.page_sections.length) {
      applyPageSections(data.page_sections);
    }

    if (data.program_days && data.program_days.length) {
      applyProgram(data.program_days, data.program_sessions || []);
    }

    applyDocLinks(data);

    reObserveFadeIns();
  }

  function applySpeakers(speakers) {
    const grid = document.querySelector('.speakers-grid');
    if (!grid) return;
    grid.innerHTML = speakers.map((sp, i) => {
      const delay = i > 0 ? ` fade-in-delay-${Math.min(i,3)}` : '';
      const photoHtml = sp.photo_path
        ? `<img src="${escHtml(sp.photo_path)}" alt="${escHtml(sp.name)}" loading="lazy" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">`
        : `<span class="speaker-initial">${escHtml(sp.initials || '?')}</span><span class="speaker-photo-hint"><span data-lang="tr">Fotoğraf eklenecek</span><span data-lang="en">Photo coming soon</span></span>`;

      const badgeTr = sp.badge_type === 'keynote' ? 'Keynote' : sp.badge_type === 'invited' ? 'Davetli' : 'Panelist';
      const badgeEn = sp.badge_type === 'keynote' ? 'Keynote' : sp.badge_type === 'invited' ? 'Invited'  : 'Panelist';

      return `<article class="speaker-card fade-in${delay}">
        <span class="speaker-badge speaker-badge--${escHtml(sp.badge_type)}"><span data-lang="tr">${escHtml(badgeTr)}</span><span data-lang="en">${escHtml(badgeEn)}</span></span>
        <div class="speaker-photo" aria-hidden="true">${photoHtml}</div>
        <h3 class="speaker-name">${escHtml(sp.name)}</h3>
        <span class="speaker-role"><span data-lang="tr">${escHtml(sp.role_tr || '')}</span><span data-lang="en">${escHtml(sp.role_en || sp.role_tr || '')}</span></span>
        <p class="speaker-affiliation"><span data-lang="tr">${escHtml(sp.affiliation_tr || '')}</span><span data-lang="en">${escHtml(sp.affiliation_en || sp.affiliation_tr || '')}</span></p>
        ${sp.talk_title ? `<div class="speaker-talk"><em>${escHtml(sp.talk_title)}</em></div>` : ''}
      </article>`;
    }).join('');
  }

  function applyNews(news) {
    const slider = document.querySelector('[data-news-slider]');
    if (!slider) return;
    slider.innerHTML = news.map((n, i) => {
      const delay = i > 0 ? ` fade-in-delay-${Math.min(i,3)}` : '';
      const imgAlt = n.title_tr || n.title_en || '';
      const detailUrl = `haber?id=${n.id}`;
      const imgHtml = n.image_path
        ? `<a href="${detailUrl}" class="news-card-image-wrap"><img class="news-card-image" src="${escHtml(n.image_path)}" alt="${escHtml(imgAlt)}" loading="lazy"></a>`
        : '';
      const bodyTr = n.body_tr ? n.body_tr.substring(0, 120) + '…' : '';
      const bodyEn = (n.body_en || n.body_tr || '').substring(0, 120) + (n.body_en || n.body_tr ? '…' : '');
      const catClass = (n.category_tr || '').toLowerCase().includes('duyuru') ? 'news-card-badge news-card-badge--duyuru' : 'news-card-badge news-card-badge--haber';
      return `<article class="news-card fade-in${delay}">
        ${imgHtml}
        <div class="news-card-meta">
          <span class="${catClass}"><span data-lang="tr">${escHtml(n.category_tr || '')}</span><span data-lang="en">${escHtml(n.category_en || n.category_tr || '')}</span></span>
          ${n.news_date ? `<time class="news-card-date">${escHtml(n.news_date)}</time>` : ''}
        </div>
        <h3 class="news-card-title"><span data-lang="tr">${escHtml(n.title_tr || '')}</span><span data-lang="en">${escHtml(n.title_en || n.title_tr || '')}</span></h3>
        <p class="news-card-desc"><span data-lang="tr">${escHtml(bodyTr)}</span><span data-lang="en">${escHtml(bodyEn)}</span></p>
        <a href="${detailUrl}" class="news-card-link"><span data-lang="tr">Devamını Oku</span><span data-lang="en">Read More</span> →</a>
      </article>`;
    }).join('');
  }

  function applyDates(dates) {
    const timeline = document.querySelector('.timeline');
    if (!timeline) return;
    timeline.innerHTML = dates.map((d, i) => {
      const delay = i > 0 ? ` fade-in-delay-${Math.min(i,3)}` : '';
      return `<div class="timeline-item fade-in${delay}">
        <span class="timeline-dot" aria-hidden="true"></span>
        <div class="timeline-date"><span data-lang="tr">${escHtml(d.date_tr || '')}</span><span data-lang="en">${escHtml(d.date_en || d.date_tr || '')}</span></div>
        <h3 class="timeline-title"><span data-lang="tr">${escHtml(d.title_tr || '')}</span><span data-lang="en">${escHtml(d.title_en || d.title_tr || '')}</span></h3>
        ${(d.desc_tr || d.desc_en) ? `<p class="timeline-desc"><span data-lang="tr">${escHtml(d.desc_tr || '')}</span><span data-lang="en">${escHtml(d.desc_en || d.desc_tr || '')}</span></p>` : ''}
      </div>`;
    }).join('');
  }

  function applyPartners(partners) {
    const grid = document.querySelector('.partners-grid');
    if (!grid) return;
    grid.innerHTML = partners.map(p => {
      if (p.logo_path) {
        const wrap = p.website_url
          ? `<a href="${escHtml(p.website_url)}" target="_blank" rel="noopener" class="partner-logo">` : `<div class="partner-logo">`;
        const close = p.website_url ? '</a>' : '</div>';
        return `${wrap}<img src="${escHtml(p.logo_path)}" alt="${escHtml(p.name)}" loading="lazy" width="200" height="80">${close}`;
      }
      return `<div class="partner-logo partner-logo--text">${escHtml(p.name)}</div>`;
    }).join('');
  }

  function applyPageSections(sections) {
    var lang = currentLang();
    var proseEl = document.querySelector('[data-cms-prose]');

    if (proseEl && sections.length) {
      var html = '';
      sections.forEach(function(sec) {
        if (sec.title_tr || sec.title_en) {
          html += '<h2><span data-lang="tr">' + (sec.title_tr || '') + '</span><span data-lang="en">' + (sec.title_en || '') + '</span></h2>';
        }
        if (sec.content_tr || sec.content_en) {
          html += '<div data-lang="tr">' + (sec.content_tr || '') + '</div>';
          html += '<div data-lang="en">' + (sec.content_en || '') + '</div>';
        }
      });
      proseEl.innerHTML = html;
      return;
    }

    sections.forEach(function(sec) {
      var el = document.querySelector('[data-cms-section="' + sec.section_key + '"]');
      if (el) {
        var titleEl = el.querySelector('[data-cms-title]');
        if (titleEl) {
          var trSpan = titleEl.querySelector('[data-lang="tr"]');
          var enSpan = titleEl.querySelector('[data-lang="en"]');
          if (trSpan) trSpan.textContent = sec.title_tr || '';
          if (enSpan) enSpan.textContent = sec.title_en || '';
        }
        var contentEl = el.querySelector('[data-cms-content]');
        if (contentEl) {
          var trC = contentEl.querySelector('[data-lang="tr"]');
          var enC = contentEl.querySelector('[data-lang="en"]');
          if (trC) trC.innerHTML = sec.content_tr || '';
          if (enC) enC.innerHTML = sec.content_en || '';
        }
      }
    });
  }

  function reObserveFadeIns() {
    document.querySelectorAll('.fade-in:not(.is-visible)').forEach(el => {
      if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries, o) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
              o.unobserve(entry.target);
            }
          });
        }, { threshold: 0.12, rootMargin: '0px 0px -50px 0px' });
        obs.observe(el);
      } else {
        el.classList.add('is-visible');
      }
    });
  }

  function applyProgram(days, sessions) {
    const root = document.querySelector('[data-program-schedule]');
    if (!root) return;
    const lang = currentLang();
    const trDays = {0:'Pazar',1:'Pazartesi',2:'Salı',3:'Çarşamba',4:'Perşembe',5:'Cuma',6:'Cumartesi'};
    const enDays = {0:'Sunday',1:'Monday',2:'Tuesday',3:'Wednesday',4:'Thursday',5:'Friday',6:'Saturday'};
    const monthsTr = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
    const monthsEn = ['January','February','March','April','May','June','July','August','September','October','November','December'];

    function formatDay(dateStr) {
      if (!dateStr) return '';
      const parts = String(dateStr).split('-');
      const d = new Date(+parts[0], +parts[1] - 1, +parts[2]);
      if (isNaN(d.getTime())) return dateStr;
      if (lang === 'en') {
        return `${enDays[d.getDay()]} | ${monthsEn[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`;
      }
      return `${d.getDate()} ${monthsTr[d.getMonth()]} ${d.getFullYear()} ${trDays[d.getDay()]}`;
    }

    function fmtTime(t) {
      if (!t) return '';
      const [h, m] = String(t).split(':');
      return `${h}:${m}`;
    }

    function timeRange(s) {
      const a = fmtTime(s.start_time), b = fmtTime(s.end_time);
      if (a && b) return `${a} – ${b}`;
      return a || b || '';
    }

    function typeLabel(type) {
      const mapTr = {keynote:'Keynote',panel:'Panel',break:'Ara',lunch:'Öğle Arası',registration:'Kayıt',online:'Çevrimiçi',other:'Oturum'};
      const mapEn = {keynote:'Keynote',panel:'Panel',break:'Break',lunch:'Lunch',registration:'Registration',online:'Online',other:'Session'};
      return (lang === 'en' ? mapEn : mapTr)[type] || type;
    }

    const byDay = {};
    sessions.forEach(s => { (byDay[s.day_id] = byDay[s.day_id] || []).push(s); });

    const html = days.map(day => {
      const lblTr = day.label_tr || '1. Gün';
      const lblEn = day.label_en || 'Day 1';
      const dayLabel = lang === 'en' ? lblEn : lblTr;
      const dateLabel = formatDay(day.day_date);
      const daySessions = (byDay[day.id] || []).slice().sort((a,b) => {
        const ta = (a.start_time || ''), tb = (b.start_time || '');
        if (ta !== tb) return ta < tb ? -1 : 1;
        return a.sort_order - b.sort_order;
      });

      const sessionHtml = daySessions.map(s => {
        const tRange = timeRange(s);
        const title = lang === 'en' ? (s.title_en || s.title_tr) : s.title_tr;
        const chair = lang === 'en' ? (s.chair_en || s.chair_tr) : s.chair_tr;
        const presenters = lang === 'en' ? (s.presenters_en || s.presenters_tr) : s.presenters_tr;
        const desc = lang === 'en' ? (s.description_en || s.description_tr) : s.description_tr;
        return `<article class="prog-session fade-in">
          <div class="prog-session-time">
            <span class="prog-time">${escHtml(tRange)}</span>
            ${s.room ? `<span class="prog-room">${escHtml(s.room)}</span>` : ''}
          </div>
          <div class="prog-session-body">
            <div class="prog-session-head">
              <span class="prog-type-badge prog-type--${escHtml(s.session_type || 'other')}">${escHtml(typeLabel(s.session_type || 'other'))}</span>
              <h3 class="prog-session-title">${escHtml(title)}</h3>
            </div>
            ${chair ? `<div class="prog-session-meta"><strong>${lang==='en'?'Session Chair:':'Oturum Başkanı:'}</strong> ${escHtml(chair)}</div>` : ''}
            ${presenters ? `<div class="prog-session-meta"><strong>${lang==='en'?'Speakers:':'Konuşmacılar:'}</strong> ${escHtml(presenters)}</div>` : ''}
            ${desc ? `<p class="prog-session-desc">${escHtml(desc)}</p>` : ''}
          </div>
        </article>`;
      }).join('');

      return `<section class="prog-day fade-in">
        <header class="prog-day-head">
          <span class="prog-day-label">${escHtml(dayLabel)}</span>
          <span class="prog-day-date">${escHtml(dateLabel)}</span>
        </header>
        <div class="prog-day-sessions">${sessionHtml || `<p class="prog-empty">${lang==='en'?'No sessions have been announced yet.':'Bu gün için henüz oturum açıklanmadı.'}</p>`}</div>
      </section>`;
    }).join('');

    root.innerHTML = html;
  }

  function applyCommittee(members) {
    const chairGrid     = document.querySelector('[data-committee-grid="duzenleme-chair"]');
    const duzenlemeGrid = document.querySelector('[data-committee-grid="duzenleme"]');
    const bilimGrid     = document.querySelector('[data-committee-grid="bilim"]');
    const allGrid       = document.querySelector('[data-committee-grid="all"]');

    function memberCard(m, featured = false) {
      const photoHtml = m.photo_path
        ? `<img src="${escHtml(m.photo_path)}" alt="${escHtml(m.name)}" loading="lazy" width="88" height="88" onerror="this.parentElement.classList.add('is-fallback');this.remove();">`
        : '';
      const links = [
        m.ror_url   ? `<a href="${escHtml(m.ror_url)}" target="_blank" rel="noopener noreferrer"><svg class="person-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>${escHtml(m.ror_url.replace('https://',''))}</a>` : '',
        m.orcid_url ? `<a href="${escHtml(m.orcid_url)}" target="_blank" rel="noopener noreferrer"><svg class="person-meta-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12a4 4 0 1 0 8 0 4 4 0 0 0-8 0z" fill="white"/></svg>${escHtml(m.orcid_url.replace('https://orcid.org/',''))}</a>` : '',
        m.yok_url   ? `<a href="${escHtml(m.yok_url)}" target="_blank" rel="noopener noreferrer"><svg class="person-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>YÖK Akademik</a>` : '',
        m.email     ? `<a href="mailto:${escHtml(m.email)}"><svg class="person-meta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>${escHtml(m.email)}</a>` : '',
      ].filter(Boolean).join('');
      const roleCountry = [m.role, m.country].filter(Boolean).join(' / ');
      const cls = featured ? 'person-card person-card--featured' : 'person-card fade-in';
      return `<article class="${cls}">
        <div class="person-avatar" data-initials="${escHtml(m.initials || '?')}">${photoHtml}</div>
        <div class="person-body">
          <h3 class="person-name">${escHtml(m.name)}</h3>
          ${roleCountry ? `<p class="person-role">${escHtml(roleCountry)}</p>` : ''}
          ${links ? `<div class="person-meta">${links}</div>` : ''}
        </div>
      </article>`;
    }

    if (chairGrid) {
      const chairs = members.filter(m => m.committee_type === 'duzenleme' && m.is_chair == 1);
      if (chairs.length) chairGrid.innerHTML = chairs.map(m => memberCard(m, true)).join('');
    }
    if (duzenlemeGrid) {
      const filtered = members.filter(m => m.committee_type === 'duzenleme' && m.is_chair != 1);
      if (filtered.length) duzenlemeGrid.innerHTML = filtered.map(m => memberCard(m)).join('');
    }
    if (bilimGrid) {
      const filtered = members.filter(m => m.committee_type === 'bilim');
      if (filtered.length) bilimGrid.innerHTML = filtered.map(m => memberCard(m)).join('');
    }
    if (allGrid) {
      if (members.length) allGrid.innerHTML = members.map(memberCard).join('');
    }
  }

  function applyArchive(books) {
    const grid = document.querySelector('[data-archive-grid]');
    if (!grid) return;
    grid.innerHTML = books.map((b, i) => {
      const delay = i > 0 ? ` fade-in-delay-${Math.min(i,3)}` : '';
      const dlBtn = b.download_url
        ? `<div class="text-center mt-3"><a href="${escHtml(b.download_url)}" class="btn btn--emerald" download><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true" style="margin-right:.4rem;vertical-align:-3px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg><span data-lang="tr">PDF İndir</span><span data-lang="en">Download PDF</span></a></div>` : '';
      return `<article class="archive-card fade-in${delay}">
        <div class="archive-year">${escHtml(String(b.year || ''))}</div>
        <h3 class="archive-title"><span data-lang="tr">${escHtml(b.title_tr || '')}</span><span data-lang="en">${escHtml(b.title_en || b.title_tr || '')}</span></h3>
        ${(b.description_tr || b.description_en) ? `<p class="archive-desc"><span data-lang="tr">${escHtml(b.description_tr || '')}</span><span data-lang="en">${escHtml(b.description_en || b.description_tr || '')}</span></p>` : ''}
        ${b.isbn ? `<div class="archive-meta"><span class="archive-meta-item">ISBN: ${escHtml(b.isbn)}</span></div>` : ''}
        ${dlBtn}
      </article>`;
    }).join('');
  }

  function applyDocLinks(data) {
    const forms = data?.content?.forms;
    if (!forms) return;
    document.querySelectorAll('[data-cms-doc]').forEach(function(el) {
      const key = el.dataset.cmsDoc;
      const url = forms[key]?.['both'] || forms[key]?.['tr'] || forms[key]?.['en'] || null;
      if (url) {
        el.href = '/' + url.replace(/^\/+/, '');
        el.style.opacity = '';
        el.style.pointerEvents = '';
        el.removeAttribute('title');
      } else {
        el.href = '#';
        el.style.opacity = '0.45';
        el.style.pointerEvents = 'none';
        el.title = 'Dosya henüz yüklenmedi';
      }
    });
  }

  function escHtml(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  function init() {
    const page = document.body.dataset.cmsPage || 'index';
    fetchCMS(page).then(data => {
      if (data && !data.error) applyContent(data);
    });

    document.addEventListener('langchange', () => {
      fetchCMS(page).then(data => {
        if (data && !data.error) applyContent(data);
      });
    });
  }

  if (document.readyState !== 'loading') {
    setTimeout(init, 0);
  } else {
    document.addEventListener('DOMContentLoaded', init);
  }
})();
