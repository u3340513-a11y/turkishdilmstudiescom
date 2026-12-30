console.log('>>> admin2.js LOADED v2 <<<');
'use strict';

const api = (action, data = {}) => {
  const fd = new FormData();
  fd.append('action', action);
  fd.append('csrf_token', CSRF);
  for (const [k, v] of Object.entries(data)) {
    if (v === null || v === undefined) { fd.append(k, ''); continue; }
    fd.append(k, typeof v === 'number' ? String(v) : v);
  }
  return fetch('api2.php', { method: 'POST', body: fd })
    .then(r => {
      if (r.status === 401) { window.location.href = 'index.php'; return { error: 'Oturum süresi doldu' }; }
      if (!r.ok) {
        return r.text().then(txt => {
          let parsed;
          try { parsed = JSON.parse(txt); } catch { parsed = { error: `HTTP ${r.status}: ${txt.substring(0, 200)}` }; }
          return parsed;
        });
      }
      return r.json();
    })
    .catch(e => ({ error: 'Ağ hatası: ' + e.message }));
};


const apiGet = (action, params = {}) => {
  const qs = new URLSearchParams({ action, ...params });
  return fetch(`api2.php?${qs}`, { headers: { 'X-CSRF-TOKEN': CSRF } })
    .then(r => {
      if (r.status === 401) { window.location.href = 'index.php'; return {}; }
      return r.json();
    })
    .catch(() => ({}));
};

function toast(msg, type = 'ok') {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = msg;
  el.className = `toast ${type} show`;
  clearTimeout(el._t);
  el._t = setTimeout(() => el.classList.remove('show'), 3500);
}

function escHtml(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function cfm(msg) { return window.confirm(msg || 'Bu kaydı silmek istediğinize emin misiniz?'); }

const modal = {
  el: document.getElementById('modal'),
  title: document.getElementById('modal-title'),
  body: document.getElementById('modal-body'),
  _onSave: null,
  open(title, html, onSave) {
    this.title.textContent = title;
    this.body.innerHTML = html;
    this._onSave = onSave;
    this.el.style.display = 'flex';
    setTimeout(() => this.el.querySelector('input,textarea,select')?.focus(), 50);
  },
  close() { this.el.style.display = 'none'; this.body.innerHTML = ''; this._onSave = null; },
  save() { if (this._onSave) this._onSave(); }
};

document.getElementById('modal-close')?.addEventListener('click', () => modal.close());
document.getElementById('modal-cancel')?.addEventListener('click', () => modal.close());
document.getElementById('modal-save')?.addEventListener('click', () => modal.save());
document.querySelector('.modal-backdrop')?.addEventListener('click', () => modal.close());
document.addEventListener('keydown', e => { if (e.key === 'Escape') modal.close(); });

document.getElementById('sidebarToggle')?.addEventListener('click', () => {
  document.getElementById('sidebar')?.classList.toggle('open');
});

function fieldRow(fields) {
  return `<div class="field-row">${fields.map(f => `<div class="field"><label>${f.l}</label>${f.h}</div>`).join('')}</div>`;
}
function fg(title, content) { return `<div class="field-group"><h3 class="field-group-title">${title}</h3>${content}</div>`; }
function inp(n, v = '', t = 'text', ph = '') { return `<input type="${t}" name="${n}" value="${escHtml(v)}" placeholder="${escHtml(ph)}">` }
function ta(n, v = '', rows = 3) { return `<textarea name="${n}" rows="${rows}">${escHtml(v)}</textarea>`; }
function sel(n, opts, sel = '') { return `<select name="${n}">${opts.map(o => `<option value="${o.v}" ${o.v === sel ? 'selected' : ''}>${o.l}</option>`).join('')}</select>`; }
function chk(n, checked = false, lbl = 'Aktif') { return `<div class="checkbox-row"><input type="checkbox" name="${n}" id="${n}" ${checked ? 'checked' : ''}><label for="${n}">${lbl}</label></div>`; }
function val(n) { return (document.querySelector(`[name="${n}"]`)?.value ?? '').trim(); }
function tval(n) { return (document.querySelector(`textarea[name="${n}"]`)?.value ?? ''); }

function imagePicker(selected = '') {
  return `<div class="field" style="margin-top:.75rem">
    <label>Görsel Seç (Yüklenenlerden) veya Sürükle-Bırak</label>
    <div class="mini-drop" id="modalDrop" style="margin-bottom:.5rem">
      <span>📤 Yeni görsel yüklemek için sürükleyin</span>
      <input type="file" accept="image/*" style="display:none">
    </div>
    <div class="image-picker" id="imgPicker"><em style="color:var(--text3);font-size:.8rem">Yükleniyor…</em></div>
    <input type="hidden" id="pickedImage" value="${escHtml(selected)}">
    <small style="color:var(--text3);margin-top:.3rem;display:block">Seçili: <span id="pickedName">${escHtml(selected||'—')}</span></small>
  </div>`;
}

async function loadImagePicker(selected = '') {
  const picker = document.getElementById('imgPicker');
  if (!picker) return;
  try {
    const data = await fetch('../cms-api.php?action=list_images').then(r => r.json());
    const images = data.images || [];
    if (!images.length) { picker.innerHTML = '<em style="color:var(--text3);font-size:.8rem">Henüz görsel yok. Önce Görsel Yönetimi\'nden yükleyin.</em>'; return; }
    picker.innerHTML = images.map(img => `
      <div class="image-picker-item ${selected === img.path ? 'selected' : ''}" data-path="${img.path}" data-name="${img.name}" style="${selected===img.path?'border-color:var(--accent)':''}">
        <img src="../${img.path}" alt="${img.name}" title="${img.name}" loading="lazy">
      </div>`).join('');
    picker.querySelectorAll('.image-picker-item').forEach(item => {
      item.addEventListener('click', () => {
        picker.querySelectorAll('.image-picker-item').forEach(i => i.style.borderColor='transparent');
        item.style.borderColor = 'var(--accent)';
        document.getElementById('pickedImage').value = item.dataset.path;
        document.getElementById('pickedName').textContent = item.dataset.name;
      });
    });
  } catch { picker.innerHTML = '<em style="color:var(--text3);font-size:.8rem">Görsel listesi alınamadı.</em>'; }

  const drop = document.getElementById('modalDrop');
  if (drop) {
    const input = drop.querySelector('input[type=file]');
    drop.addEventListener('click', () => input?.click());
    drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('drag-over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('drag-over'));
    drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('drag-over'); uploadAndPick(e.dataTransfer.files); });
    input?.addEventListener('change', () => uploadAndPick(input.files));
  }
}

async function uploadAndPick(files) {
  const fd = new FormData();
  fd.append('csrf_token', CSRF);
  Array.from(files).forEach(f => fd.append('files[]', f));
  const res = await fetch('upload.php', { method: 'POST', body: fd }).then(r => r.json());
  const ok = res.results?.find(r => r.ok);
  if (ok) {
    toast('Görsel yüklendi ve seçildi');
    document.getElementById('pickedImage').value = ok.path;
    document.getElementById('pickedName').textContent = ok.name;
    loadImagePicker(ok.path);
  } else {
    toast(res.results?.[0]?.error || 'Yükleme başarısız', 'err');
  }
}

if (TAB === 'hero' || TAB === 'stats' || TAB === 'about' || TAB === 'page-content') {
  document.querySelectorAll('[data-save="content"]').forEach(form => {
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const inputs = form.querySelectorAll('[data-page][data-section][data-key]');
      const items = Array.from(inputs).map(el => ({ page: el.dataset.page, section: el.dataset.section, key: el.dataset.key, lang: el.dataset.lang, value: el.value }));
      const res = await api('save_content', { items: JSON.stringify(items) });
      res.ok ? toast(res.message) : toast(res.error, 'err');
    });
  });

  if (TAB === 'hero') document.querySelectorAll('.mini-drop').forEach(drop => {
    const input = drop.querySelector('input[type=file]');
    const hiddenInput = drop.nextElementSibling;
    drop.addEventListener('click', () => input?.click());
    drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('drag-over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('drag-over'));
    drop.addEventListener('drop', async e => {
      e.preventDefault(); drop.classList.remove('drag-over');
      await handleInlineUpload(e.dataTransfer.files, drop, hiddenInput);
    });
    input?.addEventListener('change', async () => handleInlineUpload(input.files, drop, hiddenInput));
  });
}

async function handleInlineUpload(files, drop, hiddenInput) {
  const fd = new FormData(); fd.append('csrf_token', CSRF);
  Array.from(files).forEach(f => fd.append('files[]', f));
  drop.querySelector('span').textContent = 'Yükleniyor…';
  const res = await fetch('upload.php', { method: 'POST', body: fd }).then(r => r.json());
  const ok = res.results?.find(r => r.ok);
  if (ok) {
    toast('Görsel yüklendi');
    if (hiddenInput && hiddenInput.type === 'hidden') {
      hiddenInput.value = ok.path;
      const pathSpan = hiddenInput.parentElement?.querySelector('[id$="Path"]') || hiddenInput.nextElementSibling;
      if (pathSpan) pathSpan.textContent = ok.path;
    }
    drop.querySelector('span').textContent = '✓ ' + ok.name;
  } else {
    toast(res.results?.[0]?.error || 'Hata', 'err');
    drop.querySelector('span').textContent = '📤 Sürükle-bırak veya tıkla';
  }
}

if (TAB === 'topics') {
  document.getElementById('addTopicBtn')?.addEventListener('click', () => {
    const mgr = document.getElementById('topicsManager');
    const row = document.createElement('div');
    row.className = 'topic-row'; row.dataset.key = 'new_'+Date.now();
    row.innerHTML = `<input type="text" class="topic-tr" placeholder="TR"><input type="text" class="topic-en" placeholder="EN"><button type="button" class="btn btn-danger btn-sm topic-delete">Sil</button>`;
    mgr.appendChild(row); row.querySelector('.topic-tr').focus();
  });
  document.getElementById('topicsManager')?.addEventListener('click', e => { if (e.target.classList.contains('topic-delete')) e.target.closest('.topic-row').remove(); });
  document.getElementById('saveTopicsBtn')?.addEventListener('click', async () => {
    const rows = document.querySelectorAll('#topicsManager .topic-row');
    const topics = Array.from(rows).map(r => ({ tr: r.querySelector('.topic-tr').value.trim(), en: r.querySelector('.topic-en').value.trim() })).filter(t => t.tr || t.en);
    const res = await api('save_topics', { topics: JSON.stringify(topics) });
    res.ok ? toast(res.message) : toast(res.error, 'err');
  });
}

console.log('[admin2.js] loaded OK, TAB =', TAB, ', PAGE =', typeof PAGE !== 'undefined' ? PAGE : 'N/A');

if (TAB === 'page-content') {
  const _saveBtns = document.querySelectorAll('.section-save-btn');
  console.log('[admin2.js] page-content active, section-save-btn count =', _saveBtns.length);
  document.getElementById('addSectionBtn')?.addEventListener('click', async () => {
    const key = prompt('Section anahtar adı girin (örn: "intro", "rules", "fees"):');
    if (!key) return;
    const res = await api('add_page_section', { page: PAGE, section_key: key });
    res.ok ? (toast(res.message), setTimeout(() => location.reload(), 800)) : toast(res.error, 'err');
  });

  document.querySelectorAll('.section-save-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      const grp = btn.closest('[data-section-id]');
      if (!grp) { toast('Section bulunamadı', 'err'); return; }
      const id = +grp.dataset.sectionId;
      btn.disabled = true;
      btn.textContent = 'Kaydediliyor…';
      try {
        const rteTr = grp.querySelector('[data-rte-for="content_tr"]');
        const rteEn = grp.querySelector('[data-rte-for="content_en"]');
        const taTr = grp.querySelector('[name="content_tr"]');
        const taEn = grp.querySelector('[name="content_en"]');
        const payload = {
          id,
          title_tr: grp.querySelector('[name="title_tr"]')?.value ?? '',
          title_en: grp.querySelector('[name="title_en"]')?.value ?? '',
          content_tr: rteTr ? rteTr.innerHTML : (taTr ? taTr.value : ''),
          content_en: rteEn ? rteEn.innerHTML : (taEn ? taEn.value : ''),
          image_path: grp.querySelector('[name="image_path"]')?.value ?? '',
        };
        console.log('[page-content] save payload', {id, len_tr: payload.content_tr.length, len_en: payload.content_en.length});
        const res = await api('save_page_section', payload);
        console.log('[page-content] save response', res);
        if (res.ok) {
          if (taTr) taTr.value = payload.content_tr;
          if (taEn) taEn.value = payload.content_en;
          toast(res.message || 'Kaydedildi');
        } else {
          toast(res.error || 'Bilinmeyen hata', 'err');
        }
      } catch (e) {
        toast('İstek hatası: ' + e.message, 'err');
        console.error('Save error:', e);
      } finally {
        btn.disabled = false;
        btn.innerHTML = '💾 Kaydet';
      }
    });
  });

  document.querySelectorAll('.section-delete-btn').forEach(btn => {
    btn.addEventListener('click', async () => {
      if (!cfm('Bu section\'ı silmek istiyor musunuz?')) return;
      const res = await api('delete_page_section', { id: btn.dataset.id });
      res.ok ? (toast(res.message), setTimeout(() => location.reload(), 800)) : toast(res.error, 'err');
    });
  });

  document.querySelectorAll('.mini-drop').forEach(drop => {
    const input = drop.querySelector('input[type=file]');
    const grp = drop.closest('[data-section-id]');
    drop.addEventListener('click', () => input?.click());
    drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('drag-over'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('drag-over'));
    const doUpload = async files => {
      const fd = new FormData(); fd.append('csrf_token', CSRF);
      Array.from(files).forEach(f => fd.append('files[]', f));
      const res = await fetch('upload.php',{method:'POST',body:fd}).then(r=>r.json());
      const ok = res.results?.find(r => r.ok);
      if (ok && grp) {
        grp.querySelector('[name="image_path"]').value = ok.path;
        toast('Görsel yüklendi: '+ok.name);
        drop.querySelector('span').textContent = '✓ '+ok.name;
      } else toast(res.results?.[0]?.error||'Hata','err');
    };
    drop.addEventListener('drop', e => { e.preventDefault(); drop.classList.remove('drag-over'); doUpload(e.dataTransfer.files); });
    input?.addEventListener('change', () => doUpload(input.files));
  });
}

function speakerFormHtml(d = {}) {
  return `${fg('Temel Bilgiler', fieldRow([{l:'Ad Soyad *',h:inp('name',d.name)},{l:'Baş Harfler',h:inp('initials',d.initials,'text','AY')}]))}
    ${fg('Rol', fieldRow([{l:'Rol TR',h:inp('role_tr',d.role_tr)},{l:'Rol EN',h:inp('role_en',d.role_en)}]))}
    ${fg('Kurum', fieldRow([{l:'Kurum TR',h:inp('affiliation_tr',d.affiliation_tr)},{l:'Kurum EN',h:inp('affiliation_en',d.affiliation_en)}]))}
    ${fg('Sunum & Ayarlar',`<div class="field"><label>Sunum Başlığı</label>${ta('talk_title',d.talk_title,2)}</div>
      ${fieldRow([{l:'Rozet',h:sel('badge_type',[{v:'keynote',l:'Keynote'},{v:'invited',l:'Davetli'},{v:'panelist',l:'Panelist'}],d.badge_type)},{l:'Sıra',h:inp('sort_order',d.sort_order??0,'number')}])}
      ${chk('is_active',d.is_active!=0)}`)}
    ${imagePicker(d.photo_path||'')}`;
}

if (TAB === 'speakers') {
  async function openSpeakerModal(id = 0) {
    let d = {}; if (id) d = await apiGet('get_speaker', { id });
    modal.open(id?'Konuşmacı Düzenle':'Yeni Konuşmacı', speakerFormHtml(d), async () => {
      const imgPath = document.getElementById('pickedImage')?.value||'';
      const res = await api('save_speaker', { id, name:val('name'), role_tr:val('role_tr'), role_en:val('role_en'), affiliation_tr:val('affiliation_tr'), affiliation_en:val('affiliation_en'), talk_title:tval('talk_title'), badge_type:val('badge_type'), initials:val('initials'), sort_order:val('sort_order'), is_active:document.getElementById('is_active')?.checked?'1':'0' });
      if (res.ok) { if(imgPath&&res.id) await api('set_entity_image',{entity:'speaker',id:res.id,path:imgPath}); toast(res.message); setTimeout(()=>location.reload(),800); } else toast(res.error,'err');
    });
    setTimeout(()=>loadImagePicker(d.photo_path||''),50);
  }
  document.getElementById('addSpeakerBtn')?.addEventListener('click', ()=>openSpeakerModal(0));
  document.getElementById('speakersTable')?.addEventListener('click', async e => {
    const ed=e.target.closest('[data-type="speaker"]'), dl=e.target.closest('[data-type="speaker-delete"]');
    if(ed) openSpeakerModal(+ed.dataset.id);
    if(dl&&cfm('Konuşmacıyı silmek istiyor musunuz?')){ const res=await api('delete_speaker',{id:dl.dataset.id}); res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err'); }
  });
}

function committeeFormHtml(d = {}) {
  return `${fg('Temel Bilgiler', fieldRow([{l:'Ad Soyad *',h:inp('name',d.name)},{l:'Baş Harfler',h:inp('initials',d.initials,'text','AB')}]))}
    ${fg('Kurul & Rol', `${fieldRow([{l:'Kurul',h:sel('committee_type',[{v:'duzenleme',l:'Düzenleme Kurulu'},{v:'bilim',l:'Bilim Kurulu'}],d.committee_type)},{l:'Sıra',h:inp('sort_order',d.sort_order??0,'number')}])}
      <div class="field" style="margin-top:.5rem"><label>Rol/Kurum</label>${inp('role',d.role)}</div>
      <div class="field"><label>Ülke</label>${inp('country',d.country)}</div>
      ${chk('is_chair',d.is_chair==1,'Kurul Başkanı')}&nbsp;&nbsp;${chk('is_active',d.is_active!=0,'Aktif')}`)}
    ${fg('Bağlantılar', fieldRow([{l:'Email',h:inp('email',d.email,'email')},{l:'ORCID URL',h:inp('orcid_url',d.orcid_url,'url')},{l:'ROR URL',h:inp('ror_url',d.ror_url,'url')},{l:'YÖK Akademik URL',h:inp('yok_url',d.yok_url,'url')}]))}
    ${imagePicker(d.photo_path||'')}`;
}

if (TAB === 'committee') {
  async function openCommitteeModal(id = 0) {
    let d = {}; if (id) d = await apiGet('get_committee', { id });
    modal.open(id?'Üye Düzenle':'Yeni Üye', committeeFormHtml(d), async () => {
      const imgPath = document.getElementById('pickedImage')?.value||'';
      const res = await api('save_committee', { id, name:val('name'), committee_type:val('committee_type'), is_chair:document.getElementById('is_chair')?.checked?'1':'0', role:val('role'), country:val('country'), email:val('email'), orcid_url:val('orcid_url'), ror_url:val('ror_url'), yok_url:val('yok_url'), initials:val('initials'), sort_order:val('sort_order'), is_active:document.getElementById('is_active')?.checked?'1':'0' });
      if(res.ok){if(imgPath&&res.id)await api('set_entity_image',{entity:'committee',id:res.id,path:imgPath}); toast(res.message); setTimeout(()=>location.reload(),800);} else toast(res.error,'err');
    });
    setTimeout(()=>loadImagePicker(d.photo_path||''),50);
  }
  document.getElementById('addCommitteeBtn')?.addEventListener('click', ()=>openCommitteeModal(0));
  document.getElementById('committeeTable')?.addEventListener('click', async e => {
    const ed=e.target.closest('[data-type="committee"]'), dl=e.target.closest('[data-type="committee-delete"]');
    if(ed) openCommitteeModal(+ed.dataset.id);
    if(dl&&cfm('Üyeyi silmek istiyor musunuz?')){const res=await api('delete_committee',{id:dl.dataset.id});res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');}
  });
  document.querySelectorAll('.tab-switch-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-switch-btn').forEach(b=>b.classList.remove('active'));
      btn.classList.add('active');
      const f=btn.dataset.filter;
      document.querySelectorAll('#committeeTable tr').forEach(row=>{
        row.style.display=(f==='all'||row.dataset.committee===f)?'':'none';
      });
    });
  });
}

function newsFormHtml(d={}) {
  return `${fg('Başlık',fieldRow([{l:'Başlık TR *',h:inp('title_tr',d.title_tr)},{l:'Başlık EN',h:inp('title_en',d.title_en)}]))}
    ${fg('İçerik',fieldRow([{l:'İçerik TR',h:ta('body_tr',d.body_tr,4)},{l:'İçerik EN',h:ta('body_en',d.body_en,4)}]))}
    ${fg('Ayarlar',`${fieldRow([{l:'Kategori TR',h:inp('category_tr',d.category_tr||'Duyuru')},{l:'Kategori EN',h:inp('category_en',d.category_en||'Announcement')},{l:'Tarih',h:inp('news_date',d.news_date||'','date')},{l:'Sıra',h:inp('sort_order',d.sort_order??0,'number')}])}${chk('is_active',d.is_active!=0)}`)}
    ${imagePicker(d.image_path||'')}`;
}

if (TAB === 'news') {
  async function openNewsModal(id=0) {
    let d={}; if(id) d=await apiGet('get_news',{id});
    modal.open(id?'Haber Düzenle':'Yeni Haber',newsFormHtml(d),async()=>{
      const imgPath=document.getElementById('pickedImage')?.value||'';
      const res=await api('save_news',{id,title_tr:val('title_tr'),title_en:val('title_en'),body_tr:tval('body_tr'),body_en:tval('body_en'),category_tr:val('category_tr'),category_en:val('category_en'),news_date:val('news_date'),sort_order:val('sort_order'),is_active:document.getElementById('is_active')?.checked?'1':'0'});
      if(res.ok){if(imgPath&&res.id)await api('set_entity_image',{entity:'news',id:res.id,path:imgPath});toast(res.message);setTimeout(()=>location.reload(),800);}else toast(res.error,'err');
    });
    setTimeout(()=>loadImagePicker(d.image_path||''),50);
  }
  document.getElementById('addNewsBtn')?.addEventListener('click',()=>openNewsModal(0));
  document.getElementById('newsTable')?.addEventListener('click',async e=>{
    const ed=e.target.closest('[data-type="news"]'),dl=e.target.closest('[data-type="news-delete"]');
    if(ed) openNewsModal(+ed.dataset.id);
    if(dl&&cfm('Haberi silmek istiyor musunuz?')){const res=await api('delete_news',{id:dl.dataset.id});res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');}
  });
}

function dateFormHtml(d={}) {
  return `${fg('Tarih',fieldRow([{l:'Tarih TR',h:inp('date_tr',d.date_tr,'text','1 Ocak 2026')},{l:'Tarih EN',h:inp('date_en',d.date_en,'text','January 1, 2026')}]))}
    ${fg('Başlık',fieldRow([{l:'Başlık TR *',h:inp('title_tr',d.title_tr)},{l:'Başlık EN',h:inp('title_en',d.title_en)}]))}
    ${fg('Açıklama',fieldRow([{l:'TR',h:ta('desc_tr',d.desc_tr,3)},{l:'EN',h:ta('desc_en',d.desc_en,3)}]))}
    ${fg('Ayarlar',`${fieldRow([{l:'Sıra',h:inp('sort_order',d.sort_order??0,'number')}])}${chk('is_active',d.is_active!=0)}`)}`;
}

if (TAB === 'dates') {
  async function openDateModal(id=0){let d={};if(id)d=await apiGet('get_date',{id});
    modal.open(id?'Tarih Düzenle':'Yeni Tarih',dateFormHtml(d),async()=>{
      const res=await api('save_date',{id,date_tr:val('date_tr'),date_en:val('date_en'),title_tr:val('title_tr'),title_en:val('title_en'),desc_tr:tval('desc_tr'),desc_en:tval('desc_en'),sort_order:val('sort_order'),is_active:document.getElementById('is_active')?.checked?'1':'0'});
      res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
    });
  }
  document.getElementById('addDateBtn')?.addEventListener('click',()=>openDateModal(0));
  document.getElementById('datesList')?.addEventListener('click',async e=>{
    const ed=e.target.closest('[data-type="date"]'),dl=e.target.closest('[data-type="date-delete"]');
    if(ed) openDateModal(+ed.dataset.id);
    if(dl&&cfm('Tarihi silmek istiyor musunuz?')){const res=await api('delete_date',{id:dl.dataset.id});res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');}
  });

  (function initDateDragDrop(){
    const list=document.getElementById('datesList');
    if(!list) return;
    const cards=Array.from(list.querySelectorAll('.date-card'));
    let dragId=null;
    cards.forEach(card=>{
      card.addEventListener('dragstart',e=>{
        dragId=card.dataset.id;
        card.classList.add('is-dragging');
        e.dataTransfer.effectAllowed='move';
        try{e.dataTransfer.setData('text/plain',dragId);}catch(_){}
      });
      card.addEventListener('dragend',()=>{
        card.classList.remove('is-dragging');
        cards.forEach(c=>c.classList.remove('drop-target-above','drop-target-below'));
      });
      card.addEventListener('dragover',e=>{
        if(!dragId||card.dataset.id===dragId) return;
        e.preventDefault();
        e.dataTransfer.dropEffect='move';
        const rect=card.getBoundingClientRect();
        const above=(e.clientY-rect.top)<rect.height/2;
        cards.forEach(c=>c.classList.remove('drop-target-above','drop-target-below'));
        card.classList.add(above?'drop-target-above':'drop-target-below');
      });
      card.addEventListener('dragleave',()=>{
        card.classList.remove('drop-target-above','drop-target-below');
      });
      card.addEventListener('drop',async e=>{
        e.preventDefault();
        if(!dragId||card.dataset.id===dragId) return;
        const rect=card.getBoundingClientRect();
        const above=(e.clientY-rect.top)<rect.height/2;
        const dragged=list.querySelector(`.date-card[data-id="${dragId}"]`);
        if(!dragged) return;
        card.classList.remove('drop-target-above','drop-target-below');
        if(above) list.insertBefore(dragged,card);
        else card.parentNode.insertBefore(dragged,card.nextSibling);
        const orderedIds=Array.from(list.querySelectorAll('.date-card')).map(c=>c.dataset.id);
        const res=await api('reorder_dates',{ids:JSON.stringify(orderedIds)});
        if(res.ok){
          list.querySelectorAll('.date-card').forEach((c,i)=>{
            const statusEl=c.querySelector('.date-status span:last-child');
            if(statusEl) statusEl.textContent='Sıra: '+(i+1);
          });
          toast(res.message);
        } else {
          toast(res.error,'err');
          setTimeout(()=>location.reload(),800);
        }
        dragId=null;
      });
    });
  })();
}

function partnerFormHtml(d={}) {
  return `${fg('Destekçi',fieldRow([{l:'Ad *',h:inp('name',d.name)},{l:'Website',h:inp('website_url',d.website_url,'url','https://')},{l:'Sıra',h:inp('sort_order',d.sort_order??0,'number')}]))}
    ${fg('Ayarlar',chk('is_active',d.is_active!=0))}${imagePicker(d.logo_path||'')}`;
}

if (TAB === 'partners') {
  async function openPartnerModal(id=0){let d={};if(id)d=await apiGet('get_partner',{id});
    modal.open(id?'Destekçi Düzenle':'Yeni Destekçi',partnerFormHtml(d),async()=>{
      const imgPath=document.getElementById('pickedImage')?.value||'';
      const res=await api('save_partner',{id,name:val('name'),website_url:val('website_url'),sort_order:val('sort_order'),is_active:document.getElementById('is_active')?.checked?'1':'0'});
      if(res.ok){if(imgPath&&res.id)await api('set_entity_image',{entity:'partner',id:res.id,path:imgPath});toast(res.message);setTimeout(()=>location.reload(),800);}else toast(res.error,'err');
    });
    setTimeout(()=>loadImagePicker(d.logo_path||''),50);
  }
  document.getElementById('addPartnerBtn')?.addEventListener('click',()=>openPartnerModal(0));
  document.getElementById('partnersTable')?.addEventListener('click',async e=>{
    const ed=e.target.closest('[data-type="partner"]'),dl=e.target.closest('[data-type="partner-delete"]');
    if(ed) openPartnerModal(+ed.dataset.id);
    if(dl&&cfm('Destekçiyi silmek istiyor musunuz?')){const res=await api('delete_partner',{id:dl.dataset.id});res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');}
  });
}

if (TAB === 'program') {
  const dayFormHtml = (d={}) => {
    const dayDateField = '<input type="date" name="day_date" value="' + escHtml(d.day_date||'') + '" required>';
    return fg('Gün Bilgileri', fieldRow([
      {l:'Tarih *', h: dayDateField},
      {l:'Sıra', h: inp('sort_order', d.sort_order??0, 'number')},
    ]))
    + fg('Etiket (opsiyonel)', fieldRow([
      {l:'Etiket TR', h: inp('label_tr', d.label_tr, 'text', '1. Gün')},
      {l:'Etiket EN', h: inp('label_en', d.label_en, 'text', 'Day 1')},
    ]))
    + fg('Ayarlar', chk('is_active', d.is_active!=0));
  };

  const typeOpts = [
    {v:'keynote',l:'Keynote / Açılış'},
    {v:'panel',l:'Panel'},
    {v:'break',l:'Ara'},
    {v:'lunch',l:'Öğle Arası'},
    {v:'registration',l:'Kayıt'},
    {v:'online',l:'Çevrimiçi'},
    {v:'other',l:'Diğer'},
  ];

  const sessionFormHtml = (d={}) => {
    const startField = '<input type="time" name="start_time" value="' + escHtml(d.start_time||'') + '">';
    const endField = '<input type="time" name="end_time" value="' + escHtml(d.end_time||'') + '">';
    const dayIdField = '<input type="hidden" name="day_id" value="' + escHtml(d.day_id||'') + '">';
    return fg('Temel Bilgiler', dayIdField
      + '<div class="field"><label>Başlık TR *</label>' + inp('title_tr', d.title_tr) + '</div>'
      + '<div class="field"><label>Başlık EN</label>' + inp('title_en', d.title_en) + '</div>')
    + fg('Zaman ve Yer', fieldRow([
      {l:'Başlangıç', h: startField},
      {l:'Bitiş', h: endField},
      {l:'Salon / Mekan', h: inp('room', d.room, 'text', 'Salon A')},
    ]))
    + fg('Tür', fieldRow([
      {l:'Oturum Türü', h: sel('session_type', typeOpts, d.session_type||'other')},
      {l:'Sıra', h: inp('sort_order', d.sort_order??0, 'number')},
    ]))
    + fg('Kişiler', fieldRow([
      {l:'Oturum Başkanı TR', h: inp('chair_tr', d.chair_tr)},
      {l:'Oturum Başkanı EN', h: inp('chair_en', d.chair_en)},
    ]))
    + fg('Konuşmacılar', fieldRow([
      {l:'Konuşmacılar TR', h: ta('presenters_tr', d.presenters_tr, 3)},
      {l:'Konuşmacılar EN', h: ta('presenters_en', d.presenters_en, 3)},
    ]))
    + fg('Açıklama', fieldRow([
      {l:'Açıklama TR', h: ta('description_tr', d.description_tr, 3)},
      {l:'Açıklama EN', h: ta('description_en', d.description_en, 3)},
    ]))
    + fg('Ayarlar', chk('is_active', d.is_active!=0));
  };

  async function openDayModal(id=0){
    let d={}; if(id) d=await apiGet('get_day',{id});
    modal.open(id?'Gün Düzenle':'Yeni Gün',dayFormHtml(d),async()=>{
      const res=await api('save_day',{
        id,
        day_date:document.querySelector('[name="day_date"]')?.value||'',
        label_tr:val('label_tr'),label_en:val('label_en'),
        sort_order:val('sort_order'),
        is_active:document.getElementById('is_active')?.checked?'1':'0',
      });
      res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
    });
  }

  async function openSessionModal(id=0, dayId=0){
    let d={day_id:dayId}; if(id) d=await apiGet('get_session',{id});
    modal.open(id?'Oturum Düzenle':'Yeni Oturum',sessionFormHtml(d),async()=>{
      const payload={
        id,
        day_id:document.querySelector('[name="day_id"]')?.value||dayId,
        start_time:document.querySelector('[name="start_time"]')?.value||'',
        end_time:document.querySelector('[name="end_time"]')?.value||'',
        title_tr:val('title_tr'),title_en:val('title_en'),
        session_type:val('session_type'),room:val('room'),
        chair_tr:val('chair_tr'),chair_en:val('chair_en'),
        presenters_tr:tval('presenters_tr'),presenters_en:tval('presenters_en'),
        description_tr:tval('description_tr'),description_en:tval('description_en'),
        sort_order:val('sort_order'),
        is_active:document.getElementById('is_active')?.checked?'1':'0',
      };
      const res=await api('save_session',payload);
      res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
    });
  }

  document.getElementById('addDayBtn')?.addEventListener('click',()=>openDayModal(0));

  document.getElementById('daysList')?.addEventListener('click',async e=>{
    const addSess=e.target.closest('[data-action="add-session"]');
    if(addSess){openSessionModal(0,+addSess.dataset.dayId);return;}

    const toggle=e.target.closest('[data-action="toggle-day"]');
    if(toggle){
      const card=toggle.closest('.day-card');
      const wrap=card?.querySelector('.sessions-wrap');
      if(wrap) wrap.hidden=!wrap.hidden;
      toggle.textContent=wrap?.hidden?'Oturumları Göster':'Oturumları Gizle';
      return;
    }

    const ed=e.target.closest('[data-type="day"]');
    if(ed){openDayModal(+ed.dataset.id);return;}

    const dl=e.target.closest('[data-type="day-delete"]');
    if(dl&&cfm('Bu günü ve içindeki TÜM oturumları silmek istiyor musunuz?')){
      const res=await api('delete_day',{id:dl.dataset.id});
      res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
      return;
    }

    const sEd=e.target.closest('[data-type="session"]');
    if(sEd){openSessionModal(+sEd.dataset.id, +sEd.dataset.dayId);return;}

    const sDl=e.target.closest('[data-type="session-delete"]');
    if(sDl&&cfm('Bu oturumu silmek istiyor musunuz?')){
      const res=await api('delete_session',{id:sDl.dataset.id});
      res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
    }
  });

  function wireDragGroup(container, endpoint, itemSelector){
    if(!container) return;
    const items=Array.from(container.querySelectorAll(itemSelector));
    let dragId=null;
    items.forEach(card=>{
      card.addEventListener('dragstart',e=>{
        dragId=card.dataset.id;
        card.classList.add('is-dragging');
        e.dataTransfer.effectAllowed='move';
        try{e.dataTransfer.setData('text/plain',dragId);}catch(_){}
      });
      card.addEventListener('dragend',()=>{
        card.classList.remove('is-dragging');
        items.forEach(c=>c.classList.remove('drop-target-above','drop-target-below'));
        dragId=null;
      });
      card.addEventListener('dragover',e=>{
        if(!dragId||card.dataset.id===dragId) return;
        e.preventDefault();
        e.dataTransfer.dropEffect='move';
        const rect=card.getBoundingClientRect();
        const above=(e.clientY-rect.top)<rect.height/2;
        items.forEach(c=>c.classList.remove('drop-target-above','drop-target-below'));
        card.classList.add(above?'drop-target-above':'drop-target-below');
      });
      card.addEventListener('dragleave',()=>{
        card.classList.remove('drop-target-above','drop-target-below');
      });
      card.addEventListener('drop',async e=>{
        e.preventDefault();
        if(!dragId||card.dataset.id===dragId) return;
        const rect=card.getBoundingClientRect();
        const above=(e.clientY-rect.top)<rect.height/2;
        const dragged=container.querySelector(`${itemSelector}[data-id="${dragId}"]`);
        if(!dragged) return;
        card.classList.remove('drop-target-above','drop-target-below');
        if(above) container.insertBefore(dragged,card);
        else card.parentNode.insertBefore(dragged,card.nextSibling);
        const orderedIds=Array.from(container.querySelectorAll(itemSelector)).map(c=>c.dataset.id);
        const res=await api(endpoint,{ids:JSON.stringify(orderedIds)});
        if(res.ok){
          container.querySelectorAll(itemSelector).forEach((c,i)=>{
            const meta=c.querySelector('.day-meta span:nth-child(3)');
            if(meta && container.classList.contains('program-days')){
              const parts=meta.textContent.split('·');
              if(parts.length>=3){parts[2]=' Sıra: '+(i+1); meta.innerHTML=parts.join('<span>·</span>');}
            }
          });
          toast(res.message);
        } else {
          toast(res.error,'err');
          setTimeout(()=>location.reload(),800);
        }
        dragId=null;
      });
    });
  }

  wireDragGroup(document.getElementById('daysList'),'reorder_days','.day-card');
  document.querySelectorAll('.sessions-list').forEach(list=>{
    wireDragGroup(list,'reorder_sessions','.session-card');
  });
}

function archiveFormHtml(d={}) {
  return `${fg('Kitap Bilgileri',`${fieldRow([{l:'Yıl',h:inp('year',d.year,'number','2025')},{l:'ISBN',h:inp('isbn',d.isbn)}])}
    ${fieldRow([{l:'Başlık TR *',h:inp('title_tr',d.title_tr)},{l:'Başlık EN',h:inp('title_en',d.title_en)}])}
    ${fieldRow([{l:'Açıklama TR',h:ta('description_tr',d.description_tr,3)},{l:'Açıklama EN',h:ta('description_en',d.description_en,3)}])}
    <div class="field"><label>İndirme URL (PDF)</label>${inp('download_url',d.download_url,'url','https://')}</div>
    ${fieldRow([{l:'Sıra',h:inp('sort_order',d.sort_order??0,'number')}])}${chk('is_active',d.is_active!=0)}`)}
    ${imagePicker(d.cover_image||'')}`;
}

if (TAB === 'archive') {
  async function openArchiveModal(id=0){let d={};if(id)d=await apiGet('get_archive',{id});
    modal.open(id?'Arşiv Düzenle':'Yeni Bildiri Kitabı',archiveFormHtml(d),async()=>{
      const imgPath=document.getElementById('pickedImage')?.value||'';
      const res=await api('save_archive',{id,year:val('year'),isbn:val('isbn'),title_tr:val('title_tr'),title_en:val('title_en'),description_tr:tval('description_tr'),description_en:tval('description_en'),download_url:val('download_url'),sort_order:val('sort_order'),is_active:document.getElementById('is_active')?.checked?'1':'0'});
      if(res.ok){if(imgPath&&res.id)await api('set_entity_image',{entity:'archive',id:res.id,path:imgPath});toast(res.message);setTimeout(()=>location.reload(),800);}else toast(res.error,'err');
    });
    setTimeout(()=>loadImagePicker(d.cover_image||''),50);
  }
  document.getElementById('addArchiveBtn')?.addEventListener('click',()=>openArchiveModal(0));
  document.getElementById('archiveTable')?.addEventListener('click',async e=>{
    const ed=e.target.closest('[data-type="archive"]'),dl=e.target.closest('[data-type="archive-delete"]');
    if(ed) openArchiveModal(+ed.dataset.id);
    if(dl&&cfm('Arşiv kaydını silmek istiyor musunuz?')){const res=await api('delete_archive',{id:dl.dataset.id});res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');}
  });
}

if (TAB === 'images') {
  const gZone=document.getElementById('globalDropZone');
  const gInput=document.getElementById('globalFileInput');
  const gPrev=document.getElementById('globalUploadPreview');
  const progress=document.getElementById('globalUploadProgress');
  const fill=document.getElementById('progressFill');
  const ptxt=document.getElementById('progressText');

  if(gZone&&gInput){
    gZone.addEventListener('dragover',e=>{e.preventDefault();gZone.classList.add('drag-over');});
    gZone.addEventListener('dragleave',()=>gZone.classList.remove('drag-over'));
    gZone.addEventListener('drop',e=>{e.preventDefault();gZone.classList.remove('drag-over');doUpload(e.dataTransfer.files);});
    gInput.addEventListener('change',()=>doUpload(gInput.files));
  }

  async function doUpload(files) {
    if(!files.length) return;
    const filesArr=Array.from(files);
    gPrev.innerHTML=filesArr.map(f=>`<div class="preview-item"><img src="${URL.createObjectURL(f)}" alt="${f.name}"><div class="status">Bekliyor…</div></div>`).join('');
    progress.style.display='block'; fill.style.width='10%'; ptxt.textContent=`0 / ${filesArr.length} yüklendi`;
    let done=0;
    for(const [i,f] of filesArr.entries()){
      const fd=new FormData();fd.append('csrf_token',CSRF);fd.append('files[]',f);
      const res=await fetch('upload.php',{method:'POST',body:fd}).then(r=>r.json());
      const r=res.results?.[0]; done++;
      const s=gPrev.children[i]?.querySelector('.status');
      if(s){s.textContent=r?.ok?'✓ Yüklendi':'✗ '+(r?.error||'Hata');s.style.background=r?.ok?'rgba(16,185,129,.8)':'rgba(239,68,68,.8)';}
      fill.style.width=`${(done/filesArr.length)*100}%`;
      ptxt.textContent=`${done} / ${filesArr.length} yüklendi`;
    }
    setTimeout(()=>{progress.style.display='none';location.reload();},1200);
  }

  const search=document.getElementById('imageSearch');
  search?.addEventListener('input',()=>{
    const q=search.value.toLowerCase();
    document.querySelectorAll('.image-item').forEach(el=>{
      el.style.display=el.dataset.name?.includes(q)?'':'none';
    });
  });

  document.getElementById('imagesGrid')?.addEventListener('click',async e=>{
    const delBtn=e.target.closest('.img-delete-btn');
    if(delBtn&&cfm('Görseli silmek istiyor musunuz?')){
      const res=await api('delete_image',{name:delBtn.dataset.name});
      res.ok?(toast(res.message),delBtn.closest('.image-item').remove()):toast(res.error,'err');
    }
    const cpBtn=e.target.closest('.img-copy-btn');
    if(cpBtn){navigator.clipboard.writeText(cpBtn.dataset.path).then(()=>toast('Yol kopyalandı: '+cpBtn.dataset.path));}
    const prBtn=e.target.closest('.img-preview-btn');
    if(prBtn){
      document.getElementById('previewModalImg').src=prBtn.dataset.url;
      document.getElementById('previewModalName').textContent=prBtn.dataset.url.split('/').pop();
      document.getElementById('imagePreviewModal').style.display='flex';
    }
  });

  document.getElementById('closeImgPreview')?.addEventListener('click',()=>document.getElementById('imagePreviewModal').style.display='none');
  document.getElementById('closeImgPreview2')?.addEventListener('click',()=>document.getElementById('imagePreviewModal').style.display='none');
}

if (TAB === 'settings') {
  document.getElementById('passwordForm')?.addEventListener('submit',async e=>{
    e.preventDefault(); const f=e.currentTarget;
    const res=await api('change_password',{current_password:f.current_password.value,new_password:f.new_password.value,confirm_password:f.confirm_password.value});
    if(res.ok){toast(res.message);f.reset();}else toast(res.error,'err');
  });
}

function rteGetSelection(editor) {
  const sel = window.getSelection();
  if (sel.rangeCount === 0) return null;
  const range = sel.getRangeAt(0);
  if (!editor.contains(range.commonAncestorContainer)) return null;
  return range.cloneRange();
}

function rteSetSelection(range) {
  if (!range) return;
  const sel = window.getSelection();
  sel.removeAllRanges();
  sel.addRange(range);
}

function rteGetTagInSelection(range, tagName) {
  tagName = tagName.toLowerCase();
  const walker = document.createTreeWalker(
    range.commonAncestorContainer,
    NodeFilter.SHOW_ELEMENT,
    { acceptNode: (n) => n.tagName && n.tagName.toLowerCase() === tagName ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP }
  );
  let n;
  while ((n = walker.nextNode())) {
    if (range.intersectsNode(n)) return n;
  }
  return null;
}

function rteToggleInline(editor, range, tagName) {
  if (!range || range.collapsed) return false;
  tagName = tagName.toLowerCase();

  const existing = rteGetTagInSelection(range, tagName);
  if (existing) {
    rteSetSelection(range);
    try {
      const sel = window.getSelection();
      if (sel.rangeCount > 0) {
        const r = sel.getRangeAt(0);
        rteUnwrapAll(r, tagName);
      }
    } catch (e) {
      console.warn('unwrap error:', e);
    }
    return true;
  }

  return rteManualWrap(range, tagName);
}

function rteUnwrapAll(range, tagName) {
  tagName = tagName.toLowerCase();
  const walker = document.createTreeWalker(
    range.commonAncestorContainer,
    NodeFilter.SHOW_ELEMENT,
    { acceptNode: (n) => n.tagName && n.tagName.toLowerCase() === tagName ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP }
  );
  const toUnwrap = [];
  let n;
  while ((n = walker.nextNode())) {
    if (range.intersectsNode(n)) toUnwrap.push(n);
  }
  toUnwrap.forEach(el => {
    const parent = el.parentNode;
    while (el.firstChild) parent.insertBefore(el.firstChild, el);
    parent.removeChild(el);
  });
}

function rteManualWrap(range, tagName) {
  try {
    if (range.collapsed) return false;
    const wrapper = document.createElement(tagName);
    const contents = range.extractContents();
    if (!contents.hasChildNodes()) return false;
    const first = contents.firstChild;
    const isSingleText = first.nodeType === 3 && !first.nextSibling;
    if (isSingleText) {
      wrapper.appendChild(first);
      range.insertNode(wrapper);
    } else {
      wrapper.appendChild(contents);
      range.insertNode(wrapper);
    }
    const newRange = document.createRange();
    newRange.selectNodeContents(wrapper);
    rteSetSelection(newRange);
    return true;
  } catch (e) {
    console.warn('rteManualWrap failed:', e);
    return false;
  }
}

document.querySelectorAll('.rte-toolbar').forEach(toolbar => {
  const editor = toolbar.parentElement.querySelector('.rte-editor');
  if (!editor) return;
  editor.contentEditable = 'true';
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (_) {}

  let savedRange = null;
  const saveSelection = () => { savedRange = rteGetSelection(editor); };
  editor.addEventListener('keyup', saveSelection);
  editor.addEventListener('mouseup', saveSelection);
  editor.addEventListener('focus', saveSelection);

  toolbar.querySelectorAll('.rte-btn').forEach(btn => {
    btn.setAttribute('tabindex', '-1');
    btn.addEventListener('mousedown', e => {
      e.preventDefault();
      e.stopPropagation();
      if (!savedRange) savedRange = rteGetSelection(editor);

      editor.focus();
      rteSetSelection(savedRange);

      const cmd = btn.dataset.cmd;
      try {
        if (cmd === 'bold')      { rteToggleInline(editor, savedRange, 'b'); }
        else if (cmd === 'italic')     { rteToggleInline(editor, savedRange, 'i'); }
        else if (cmd === 'underline') { rteToggleInline(editor, savedRange, 'u'); }
        else if (cmd === 'createLink') {
          const url = prompt('Bağlantı URL\'si girin:', 'https://');
          if (url) document.execCommand('createLink', false, url);
        }
        else if (cmd === 'removeFormat') {
          document.execCommand('removeFormat', false, null);
        }
        else {
          document.execCommand(cmd, false, null);
        }
      } catch (err) {
        console.warn('RTE error:', err);
      }
      savedRange = rteGetSelection(editor);
    });
  });

  toolbar.querySelectorAll('.rte-select').forEach(sel => {
    sel.addEventListener('mousedown', e => e.preventDefault());
    sel.addEventListener('change', e => {
      const cmd = sel.dataset.cmd;
      const val = sel.value;
      if (!val) return;
      editor.focus();
      rteSetSelection(savedRange);
      try {
        if (cmd === 'formatBlock') document.execCommand(cmd, false, '<' + val + '>');
        else document.execCommand(cmd, false, val);
      } catch (_) {}
      sel.value = '';
      savedRange = rteGetSelection(editor);
    });
  });
});
