'use strict';

const api = (action, data = {}, method = 'POST') => {
  const fd = new FormData();
  fd.append('action', action);
  fd.append('csrf_token', CSRF);
  for (const [k, v] of Object.entries(data)) fd.append(k, v);
  return fetch('api.php', { method, body: method === 'GET' ? null : fd })
    .then(r => r.json());
};

const apiGet = (action, params = {}) => {
  const qs = new URLSearchParams({ action, ...params });
  return fetch(`api.php?${qs}`).then(r => r.json());
};

function toast(msg, type = 'ok') {
  const el = document.getElementById('toast');
  el.textContent = msg;
  el.className = `toast ${type} show`;
  clearTimeout(el._t);
  el._t = setTimeout(() => el.classList.remove('show'), 3200);
}

function confirm_delete(msg) {
  return window.confirm(msg || 'Bu kaydı silmek istediğinize emin misiniz?');
}

const modal = {
  el:     document.getElementById('modal'),
  title:  document.getElementById('modal-title'),
  body:   document.getElementById('modal-body'),
  saveBtn:document.getElementById('modal-save'),
  _onSave: null,

  open(title, html, onSave) {
    this.title.textContent = title;
    this.body.innerHTML = html;
    this._onSave = onSave;
    this.el.style.display = 'flex';
    this.el.querySelector('input, textarea, select')?.focus();
  },

  close() {
    this.el.style.display = 'none';
    this.body.innerHTML = '';
    this._onSave = null;
  },

  save() {
    if (this._onSave) this._onSave();
  }
};

document.getElementById('modal-close')?.addEventListener('click', () => modal.close());
document.getElementById('modal-cancel')?.addEventListener('click', () => modal.close());
document.getElementById('modal-save')?.addEventListener('click', () => modal.save());
document.querySelector('.modal-backdrop')?.addEventListener('click', () => modal.close());
document.addEventListener('keydown', e => { if (e.key === 'Escape') modal.close(); });

function val(name) {
  return (document.querySelector(`[name="${name}"]`)?.value ?? '').trim();
}

function renderImagePicker(selectedPath = '') {
  return `
    <div class="field" style="margin-top:.75rem">
      <label>Görsel Seç (Yüklenenlerden)</label>
      <div class="image-picker" id="imgPicker">Görseller yükleniyor…</div>
      <input type="hidden" id="pickedImage" value="${selectedPath}">
      <small style="color:var(--text3);margin-top:.3rem;display:block">Seçili: <span id="pickedName">${selectedPath || '—'}</span></small>
    </div>`;
}

async function loadImagePicker(selectedPath = '') {
  const picker = document.getElementById('imgPicker');
  if (!picker) return;
  try {
    const resp = await fetch('../cms-api.php?action=list_images');
    const data = await resp.json();
    const images = data.images || [];
    if (!images.length) { picker.innerHTML = '<em style="color:var(--text3);font-size:.8rem">Henüz görsel yok</em>'; return; }
    picker.innerHTML = images.map(img => `
      <div class="image-picker-item ${selectedPath === img.path ? 'selected' : ''}" data-path="${img.path}" data-name="${img.name}" style="${selectedPath===img.path?'border-color:var(--accent)':''}">
        <img src="../${img.path}" alt="${img.name}" title="${img.name}">
      </div>`).join('');
    picker.querySelectorAll('.image-picker-item').forEach(item => {
      item.addEventListener('click', () => {
        picker.querySelectorAll('.image-picker-item').forEach(i => { i.style.borderColor='transparent'; });
        item.style.borderColor = 'var(--accent)';
        document.getElementById('pickedImage').value = item.dataset.path;
        document.getElementById('pickedName').textContent = item.dataset.name;
      });
    });
  } catch(e) {
    picker.innerHTML = '<em style="color:var(--text3);font-size:.8rem">Görsel listesi alınamadı</em>';
  }
}

function fieldGroup(title, content) {
  return `<div class="field-group"><h3 class="field-group-title">${title}</h3>${content}</div>`;
}
function fieldRow(fields) {
  return `<div class="field-row">${fields.map(f=>`<div class="field"><label>${f.label}</label>${f.html}</div>`).join('')}</div>`;
}
function inp(name, val='', type='text', placeholder='') {
  return `<input type="${type}" name="${name}" value="${escHtml(val)}" placeholder="${escHtml(placeholder)}">`;
}
function ta(name, val='', rows=3) {
  return `<textarea name="${name}" rows="${rows}">${escHtml(val)}</textarea>`;
}
function sel(name, opts, selected='') {
  return `<select name="${name}">${opts.map(o=>`<option value="${o.v}" ${o.v===selected?'selected':''}>${o.l}</option>`).join('')}</select>`;
}
function chk(name, checked=false, label='Aktif') {
  return `<div class="checkbox-row"><input type="checkbox" name="${name}" id="${name}" ${checked?'checked':''}><label for="${name}">${label}</label></div>`;
}
function escHtml(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

if (typeof TAB !== 'undefined') {

  if (TAB === 'hero' || TAB === 'stats' || TAB === 'about') {
    document.querySelectorAll('[data-save="content"]').forEach(form => {
      form.addEventListener('submit', async e => {
        e.preventDefault();
        const inputs = form.querySelectorAll('[data-page][data-section][data-key]');
        const items = Array.from(inputs).map(el => ({
          page: el.dataset.page,
          section: el.dataset.section,
          key: el.dataset.key,
          lang: el.dataset.lang,
          value: el.value,
        }));
        const res = await api('save_content', { items: JSON.stringify(items) });
        res.ok ? toast(res.message) : toast(res.error, 'err');
      });
    });
  }

  if (TAB === 'topics') {
    document.getElementById('addTopicBtn')?.addEventListener('click', () => {
      const mgr = document.getElementById('topicsManager');
      const row = document.createElement('div');
      row.className = 'topic-row';
      row.dataset.key = 'new_' + Date.now();
      row.innerHTML = `<input type="text" class="topic-tr" placeholder="TR"><input type="text" class="topic-en" placeholder="EN"><button type="button" class="btn btn-danger btn-sm topic-delete">Sil</button>`;
      mgr.appendChild(row);
    });

    document.getElementById('topicsManager')?.addEventListener('click', e => {
      if (e.target.classList.contains('topic-delete')) {
        e.target.closest('.topic-row').remove();
      }
    });

    document.getElementById('saveTopicsBtn')?.addEventListener('click', async () => {
      const rows = document.querySelectorAll('#topicsManager .topic-row');
      const topics = Array.from(rows).map(r => ({
        tr: r.querySelector('.topic-tr').value.trim(),
        en: r.querySelector('.topic-en').value.trim(),
      })).filter(t => t.tr || t.en);
      const res = await api('save_topics', { topics: JSON.stringify(topics) });
      res.ok ? toast(res.message) : toast(res.error, 'err');
    });
  }

  if (TAB === 'speakers') {
    function speakerFormHtml(d = {}) {
      return `
        ${fieldGroup('Temel Bilgiler', fieldRow([
          { label:'Ad Soyad *', html: inp('name', d.name) },
          { label:'Kısaltma (Baş Harfler)', html: inp('initials', d.initials, 'text', 'AY') },
        ]))}
        ${fieldGroup('Rol', fieldRow([
          { label:'Rol TR', html: inp('role_tr', d.role_tr) },
          { label:'Rol EN', html: inp('role_en', d.role_en) },
        ]))}
        ${fieldGroup('Kurum', fieldRow([
          { label:'Kurum TR', html: inp('affiliation_tr', d.affiliation_tr) },
          { label:'Kurum EN', html: inp('affiliation_en', d.affiliation_en) },
        ]))}
        ${fieldGroup('Sunum & Ayarlar', `
          <div class="field"><label>Sunum Başlığı</label>${ta('talk_title', d.talk_title, 2)}</div>
          ${fieldRow([
            { label:'Rozet Türü', html: sel('badge_type',[{v:'keynote',l:'Keynote'},{v:'invited',l:'Davetli'},{v:'panelist',l:'Panelist'}], d.badge_type) },
            { label:'Sıra', html: inp('sort_order', d.sort_order ?? 0, 'number') },
          ])}
          ${chk('is_active', d.is_active !== 0)}
        `)}
        ${renderImagePicker(d.photo_path || '')}
      `;
    }

    async function openSpeakerModal(id = 0) {
      let d = {};
      if (id) { d = await apiGet('get_speaker', { id }); }
      modal.open(id ? 'Konuşmacı Düzenle' : 'Yeni Konuşmacı', speakerFormHtml(d), async () => {
        const imgPath = document.getElementById('pickedImage')?.value || '';
        const res = await api('save_speaker', {
          id, name: val('name'), role_tr: val('role_tr'), role_en: val('role_en'),
          affiliation_tr: val('affiliation_tr'), affiliation_en: val('affiliation_en'),
          talk_title: document.querySelector('[name="talk_title"]')?.value ?? '',
          badge_type: val('badge_type'), initials: val('initials'),
          sort_order: val('sort_order'),
          is_active: document.getElementById('is_active')?.checked ? '1' : '0',
        });
        if (res.ok) {
          if (imgPath && res.id) {
            await api('set_entity_image', { entity: 'speaker', id: res.id, path: imgPath });
          }
          toast(res.message);
          setTimeout(() => location.reload(), 800);
        } else { toast(res.error, 'err'); }
      });
      setTimeout(() => loadImagePicker(d.photo_path || ''), 50);
    }

    document.getElementById('addSpeakerBtn')?.addEventListener('click', () => openSpeakerModal(0));

    document.getElementById('speakersTable')?.addEventListener('click', async e => {
      const editBtn = e.target.closest('[data-type="speaker"]');
      const delBtn  = e.target.closest('[data-type="speaker-delete"]');
      if (editBtn) openSpeakerModal(+editBtn.dataset.id);
      if (delBtn && confirm_delete('Konuşmacıyı silmek istediğinize emin misiniz?')) {
        const res = await api('delete_speaker', { id: delBtn.dataset.id });
        res.ok ? (toast(res.message), setTimeout(() => location.reload(), 800)) : toast(res.error,'err');
      }
    });
  }

  if (TAB === 'news') {
    function newsFormHtml(d = {}) {
      return `
        ${fieldGroup('Başlık', fieldRow([
          { label:'Başlık TR *', html: inp('title_tr', d.title_tr) },
          { label:'Başlık EN', html: inp('title_en', d.title_en) },
        ]))}
        ${fieldGroup('İçerik', fieldRow([
          { label:'İçerik TR', html: ta('body_tr', d.body_tr, 4) },
          { label:'İçerik EN', html: ta('body_en', d.body_en, 4) },
        ]))}
        ${fieldGroup('Kategori & Ayarlar', `
          ${fieldRow([
            { label:'Kategori TR', html: inp('category_tr', d.category_tr || 'Duyuru') },
            { label:'Kategori EN', html: inp('category_en', d.category_en || 'Announcement') },
            { label:'Tarih', html: inp('news_date', d.news_date || '', 'date') },
            { label:'Sıra', html: inp('sort_order', d.sort_order ?? 0, 'number') },
          ])}
          ${chk('is_active', d.is_active !== 0)}
        `)}
        ${renderImagePicker(d.image_path || '')}
      `;
    }

    async function openNewsModal(id = 0) {
      let d = {};
      if (id) { d = await apiGet('get_news', { id }); }
      modal.open(id ? 'Haber Düzenle' : 'Yeni Haber', newsFormHtml(d), async () => {
        const imgPath = document.getElementById('pickedImage')?.value || '';
        const res = await api('save_news', {
          id,
          title_tr: val('title_tr'), title_en: val('title_en'),
          body_tr: document.querySelector('[name="body_tr"]')?.value ?? '',
          body_en: document.querySelector('[name="body_en"]')?.value ?? '',
          category_tr: val('category_tr'), category_en: val('category_en'),
          news_date: val('news_date'), sort_order: val('sort_order'),
          is_active: document.getElementById('is_active')?.checked ? '1' : '0',
        });
        if (res.ok) {
          if (imgPath && res.id) await api('set_entity_image',{entity:'news',id:res.id,path:imgPath});
          toast(res.message); setTimeout(()=>location.reload(),800);
        } else { toast(res.error,'err'); }
      });
      setTimeout(()=>loadImagePicker(d.image_path||''),50);
    }

    document.getElementById('addNewsBtn')?.addEventListener('click', ()=>openNewsModal(0));
    document.getElementById('newsTable')?.addEventListener('click', async e => {
      const ed = e.target.closest('[data-type="news"]');
      const dl = e.target.closest('[data-type="news-delete"]');
      if (ed) openNewsModal(+ed.dataset.id);
      if (dl && confirm_delete('Haberi silmek istiyor musunuz?')) {
        const res = await api('delete_news',{id:dl.dataset.id});
        res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
      }
    });
  }

  if (TAB === 'dates') {
    function dateFormHtml(d = {}) {
      return `
        ${fieldGroup('Tarih', fieldRow([
          { label:'Tarih TR', html: inp('date_tr', d.date_tr, 'text', '1 Ocak 2026') },
          { label:'Tarih EN', html: inp('date_en', d.date_en, 'text', 'January 1, 2026') },
        ]))}
        ${fieldGroup('Başlık', fieldRow([
          { label:'Başlık TR *', html: inp('title_tr', d.title_tr) },
          { label:'Başlık EN', html: inp('title_en', d.title_en) },
        ]))}
        ${fieldGroup('Açıklama', fieldRow([
          { label:'Açıklama TR', html: ta('desc_tr', d.desc_tr, 3) },
          { label:'Açıklama EN', html: ta('desc_en', d.desc_en, 3) },
        ]))}
        ${fieldGroup('Ayarlar', `
          ${fieldRow([{ label:'Sıra', html: inp('sort_order', d.sort_order ?? 0,'number') }])}
          ${chk('is_active', d.is_active !== 0)}
        `)}
      `;
    }

    async function openDateModal(id=0) {
      let d={}; if(id){d=await apiGet('get_date',{id});}
      modal.open(id?'Tarih Düzenle':'Yeni Tarih', dateFormHtml(d), async()=>{
        const res=await api('save_date',{
          id, date_tr:val('date_tr'),date_en:val('date_en'),
          title_tr:val('title_tr'),title_en:val('title_en'),
          desc_tr:document.querySelector('[name="desc_tr"]')?.value??'',
          desc_en:document.querySelector('[name="desc_en"]')?.value??'',
          sort_order:val('sort_order'),
          is_active:document.getElementById('is_active')?.checked?'1':'0',
        });
        res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
      });
    }

    document.getElementById('addDateBtn')?.addEventListener('click',()=>openDateModal(0));

    const datesList = document.getElementById('datesList');
    datesList?.addEventListener('click', async e => {
      const ed = e.target.closest('[data-type="date"]');
      const dl = e.target.closest('[data-type="date-delete"]');
      if (ed) return openDateModal(+ed.dataset.id);
      if (dl && confirm_delete('Bu tarihi silmek istiyor musunuz?')) {
        const res = await api('delete_date', { id: dl.dataset.id });
        res.ok ? (toast(res.message), setTimeout(() => location.reload(), 800)) : toast(res.error, 'err');
      }
    });

    function initDateDragDrop() {
      const list = document.getElementById('datesList');
      if (!list) return;
      const cards = Array.from(list.querySelectorAll('.date-card'));
      let dragId = null;

      cards.forEach(card => {
        card.addEventListener('dragstart', e => {
          dragId = card.dataset.id;
          card.classList.add('is-dragging');
          e.dataTransfer.effectAllowed = 'move';
          try { e.dataTransfer.setData('text/plain', dragId); } catch (_) {}
        });
        card.addEventListener('dragend', () => {
          card.classList.remove('is-dragging');
          cards.forEach(c => c.classList.remove('drop-target-above', 'drop-target-below'));
        });
        card.addEventListener('dragover', e => {
          if (!dragId || card.dataset.id === dragId) return;
          e.preventDefault();
          e.dataTransfer.dropEffect = 'move';
          const rect = card.getBoundingClientRect();
          const above = (e.clientY - rect.top) < rect.height / 2;
          cards.forEach(c => c.classList.remove('drop-target-above', 'drop-target-below'));
          card.classList.add(above ? 'drop-target-above' : 'drop-target-below');
        });
        card.addEventListener('dragleave', () => {
          card.classList.remove('drop-target-above', 'drop-target-below');
        });
        card.addEventListener('drop', async e => {
          e.preventDefault();
          if (!dragId || card.dataset.id === dragId) return;
          const rect = card.getBoundingClientRect();
          const above = (e.clientY - rect.top) < rect.height / 2;
          const dragged = list.querySelector(`.date-card[data-id="${dragId}"]`);
          if (!dragged) return;
          card.classList.remove('drop-target-above', 'drop-target-below');
          if (above) list.insertBefore(dragged, card);
          else card.parentNode.insertBefore(dragged, card.nextSibling);

          const orderedIds = Array.from(list.querySelectorAll('.date-card')).map(c => c.dataset.id);
          const res = await api('reorder_dates', { ids: JSON.stringify(orderedIds) });
          if (res.ok) {
            list.querySelectorAll('.date-card').forEach((c, i) => {
              const statusEl = c.querySelector('.date-status span:last-child');
              if (statusEl) statusEl.textContent = 'Sıra: ' + (i + 1);
            });
            toast(res.message);
          } else {
            toast(res.error, 'err');
            setTimeout(() => location.reload(), 800);
          }
          dragId = null;
        });
      });
    }
    initDateDragDrop();
  }

  if (TAB === 'partners') {
    function partnerFormHtml(d={}) {
      return `
        ${fieldGroup('Destekçi Bilgileri', fieldRow([
          {label:'Kurum Adı *', html:inp('name',d.name)},
          {label:'Website URL', html:inp('website_url',d.website_url,'url','https://')},
          {label:'Sıra', html:inp('sort_order',d.sort_order??0,'number')},
        ]))}
        ${fieldGroup('Ayarlar',chk('is_active',d.is_active!==0))}
        ${renderImagePicker(d.logo_path||'')}
      `;
    }

    async function openPartnerModal(id=0) {
      let d={}; if(id){d=await apiGet('get_partner',{id});}
      modal.open(id?'Destekçi Düzenle':'Yeni Destekçi',partnerFormHtml(d),async()=>{
        const imgPath=document.getElementById('pickedImage')?.value||'';
        const res=await api('save_partner',{
          id,name:val('name'),website_url:val('website_url'),
          sort_order:val('sort_order'),
          is_active:document.getElementById('is_active')?.checked?'1':'0',
        });
        if(res.ok){
          if(imgPath&&res.id) await api('set_entity_image',{entity:'partner',id:res.id,path:imgPath});
          toast(res.message);setTimeout(()=>location.reload(),800);
        } else toast(res.error,'err');
      });
      setTimeout(()=>loadImagePicker(d.logo_path||''),50);
    }

    document.getElementById('addPartnerBtn')?.addEventListener('click',()=>openPartnerModal(0));
    document.getElementById('partnersTable')?.addEventListener('click',async e=>{
      const ed=e.target.closest('[data-type="partner"]');
      const dl=e.target.closest('[data-type="partner-delete"]');
      if(ed) openPartnerModal(+ed.dataset.id);
      if(dl&&confirm_delete('Destekçiyi silmek istiyor musunuz?')){
        const res=await api('delete_partner',{id:dl.dataset.id});
        res.ok?(toast(res.message),setTimeout(()=>location.reload(),800)):toast(res.error,'err');
      }
    });
  }

  if (TAB === 'images') {
    const zone  = document.getElementById('uploadZone');
    const input = document.getElementById('fileInput');
    const prev  = document.getElementById('uploadPreview');

    zone?.addEventListener('click', ()=>input?.click());
    zone?.addEventListener('dragover', e=>{e.preventDefault();zone.classList.add('drag-over');});
    zone?.addEventListener('dragleave', ()=>zone.classList.remove('drag-over'));
    zone?.addEventListener('drop', e=>{
      e.preventDefault(); zone.classList.remove('drag-over');
      uploadFiles(e.dataTransfer.files);
    });
    input?.addEventListener('change', ()=>uploadFiles(input.files));

    async function uploadFiles(files) {
      const fd = new FormData();
      fd.append('csrf_token', CSRF);
      Array.from(files).forEach(f=>fd.append('files[]',f));

      prev.innerHTML = Array.from(files).map(f=>`
        <div class="preview-item" id="prev_${f.name.replace(/\W/g,'_')}">
          <img src="${URL.createObjectURL(f)}" alt="${f.name}">
          <div class="status">Yükleniyor…</div>
        </div>`).join('');

      const res = await fetch('upload.php',{method:'POST',body:fd}).then(r=>r.json());
      res.results?.forEach((r,i)=>{
        const name = files[i]?.name.replace(/\W/g,'_');
        const item = document.getElementById(`prev_${name}`);
        if(item){
          const s=item.querySelector('.status');
          s.textContent = r.ok ? '✓ Yüklendi' : '✗ ' + (r.error||'Hata');
          s.style.background = r.ok ? 'rgba(16,185,129,.8)' : 'rgba(239,68,68,.8)';
        }
      });

      const ok = res.results?.some(r=>r.ok);
      if(ok){ toast('Görseller yüklendi'); setTimeout(()=>location.reload(),1200); }
      else if(res.results?.length) toast(res.results[0].error||'Yükleme başarısız','err');
    }

    document.getElementById('imagesGrid')?.addEventListener('click', async e=>{
      const btn=e.target.closest('[data-img-delete]');
      if(btn && confirm_delete('Görseli silmek istiyor musunuz?')){
        const res=await api('delete_image',{name:btn.dataset.imgDelete});
        res.ok?(toast(res.message),btn.closest('.image-item').remove()):toast(res.error,'err');
      }
    });
  }

  if (TAB === 'settings') {
    document.getElementById('passwordForm')?.addEventListener('submit', async e=>{
      e.preventDefault();
      const form = e.currentTarget;
      const res=await api('change_password',{
        current_password: form.current_password.value,
        new_password:     form.new_password.value,
        confirm_password: form.confirm_password.value,
      });
      if(res.ok){ toast(res.message); form.reset(); }
      else toast(res.error,'err');
    });
  }
}
