// Admin Dokumentasi Form Page Script
// Handles create/edit form, image preview (max 500KB), YouTube embed preview, submit to API
import { BaseManager } from '../managers/BaseManager.js';

class DokumentasiFormPage extends BaseManager {
  constructor() {
    super();
    this.api = {
      kategori: `${this.BASE}api/kategori/list.php`,
      programList: `${this.BASE}api/program/admin.php?action=list`,
      update: `${this.BASE}api/dokumentasi/update.php`,
      detail: `${this.BASE}api/dokumentasi/detail.php`,
      mediaUpload: `${this.BASE}api/dokumentasi/media-upload.php`,
      mediaLink: `${this.BASE}api/dokumentasi/media-link.php`
    };
    this.maxImageSize = 500 * 1024; // 500KB
    this.pendingImages = []; // {file, objectUrl}
  this.editData = null;
  this.youtubeRows = []; // ensure defined early to avoid push undefined error
  this.existingImages = []; // hold existing media from server
  }

  async init() {
    this.formEl = document.getElementById('dokumentasiForm');
    if (!this.formEl) return;
    this.mode = this.formEl.dataset.mode || 'create';
    this.editId = this.formEl.dataset.id ? parseInt(this.formEl.dataset.id, 10) : null;

    await Promise.all([
      this.loadCategories(),
      this.loadPrograms(),
    ]);

  this.bindInputs(); // inputs first (so pendingImages logic ready)
  this.setupYoutubePreviewSide();
  this.initYoutubeMultiple();
    if (this.mode === 'edit' && this.editId) {
      await this.loadExisting();
    } else {
      // create mode ensure one row
      if (this.youtubeRows.length===0) this.addYoutubeRow('');
    }
    this.bindSubmit();
    this.updateRemainingInfo();
  this.setupProgramCategorySync();
  this.forceYoutubePreviewRefresh?.();
  }

  setupProgramCategorySync(){
    const progSel=document.getElementById('docProgramDonasi');
    const catSel=document.getElementById('docCategory');
    if(!progSel||!catSel) return;
    progSel.addEventListener('change',()=>{
      const val=progSel.value;
      if(!val){return;} // don't overwrite if clearing
      const prog=this.programs?.find(p=>String(p.id)===String(val));
      if(prog && prog.kategori_id){ catSel.value=prog.kategori_id; }
    });
  }
  setupYoutubePreviewSide(){
    this.youtubePreviewFrames=document.getElementById('youtubePreviewFrames');
    this.clearExistingBtn=document.getElementById('btnClearExistingImages');
    this.clearPendingBtn=document.getElementById('btnClearPendingImages');
    if(this.clearExistingBtn){
      this.clearExistingBtn.addEventListener('click',()=>{
        if(!this.existingImages.length) return;
        Swal.fire({title:'Hapus Semua Gambar Saat Ini?',text:'Semua gambar lama akan dihapus permanen.',icon:'warning',showCancelButton:true,confirmButtonText:'Hapus'}).then(async r=>{
          if(!r.isConfirmed) return;
          try {
            for(const img of [...this.existingImages]){ await this.deleteExistingImage(img.id); }
            this.existingImages=[]; this.renderExistingImages(); this.updateRemainingInfo();
          }catch(e){ Swal.fire({icon:'error',title:'Gagal',text:e.message||'Tidak bisa hapus semua'}); }
        });
      });
    }
    if(this.clearPendingBtn){
      this.clearPendingBtn.addEventListener('click',()=>{
        if(!this.pendingImages.length) return;
        Swal.fire({title:'Hapus Semua Gambar Dipilih?',icon:'warning',showCancelButton:true,confirmButtonText:'Hapus'}).then(r=>{
          if(!r.isConfirmed) return;
          this.pendingImages.forEach(p=>URL.revokeObjectURL(p.objectUrl));
          this.pendingImages=[]; this.renderPreviews(); this.updateRemainingInfo();
        });
      });
    }
  }

  async loadCategories() {
    try {
      const res = await fetch(this.api.kategori);
      const json = await res.json();
      if (!json.success) throw new Error(json.message || 'Gagal memuat kategori');
      const sel = document.getElementById('docCategory');
      if (sel) {
        sel.innerHTML = '<option value="">Pilih Kategori</option>' + (json.data||[]).map(c=>`<option value="${c.id}">${c.nama_kategori}</option>`).join('');
      }
    } catch(e){ console.warn('Kategori warn', e.message); }
  }

  async loadPrograms() {
    try {
      const res = await fetch(this.api.programList);
      const json = await res.json();
      if (!json.success) throw new Error(json.message||'Gagal memuat program');
      this.programs = json.data||[];
      const sel = document.getElementById('docProgramDonasi');
      if (sel) {
        sel.innerHTML = '<option value="">Tanpa Program</option>' + this.programs.map(p=>`<option value="${p.id}">${p.judul || ('Program #'+p.id)}</option>`).join('');
      }
    } catch(e){ console.warn('Program warn', e.message); }
  }

  async loadExisting() {
    try {
      const url = `${this.api.detail}?id=${this.editId}`;
      const res = await fetch(url);
      const json = await res.json();
      if (!json.success) throw new Error('Data tidak ditemukan');
      this.editData = json.data;
      this.populateForm();
    } catch(e){
      console.error('Load existing error', e);
      Swal.fire({icon:'error',title:'Gagal',text:'Tidak bisa memuat data'});
    }
  }

  populateForm() {
    const d = this.editData; if (!d) return;
    const set = (id,val)=>{ const el=document.getElementById(id); if(el) el.value = val==null?'':val; };
    set('docTitle', d.judul);
    set('docCategory', d.kategori_id);
    set('docProgramDonasi', d.program_donasi_id);
    set('docLocation', d.lokasi_kegiatan);
    set('docDate', d.tanggal_kegiatan ? d.tanggal_kegiatan.substr(0,10):'');
    set('docDescription', d.deskripsi);
    set('docBeneficiaries', d.penerima_donasi);
    set('docDonation', d.donasi_disalurkan);
    const st = document.getElementById('docStatus'); if (st) st.value = d.status_publikasi || 'draft';
    const home = document.getElementById('docShowOnHome'); if (home) home.checked = Number(d.tampil_beranda)===1;
  // Multiple YouTube support
  let urls=[];
  if (d.youtube_urls) { try { urls = Array.isArray(d.youtube_urls)? d.youtube_urls: JSON.parse(d.youtube_urls); } catch(_){} }
  else if (d.youtube_url) { urls=[d.youtube_url]; }
  urls.slice(0,4).forEach(u=> this.addYoutubeRow(u));
  // Existing images
  if (Array.isArray(d.media)) {
    this.existingImages = d.media.filter(m=>m.tipe==='gambar');
    this.renderExistingImages();
  }
  this.updateRemainingInfo();
  this.forceYoutubePreviewRefresh?.();
  }

  bindInputs() {
    const drop = document.getElementById('imageDrop');
    const input = document.getElementById('imageInput');
    if (!drop || !input) return;

    drop.addEventListener('click', ()=> input.click());
    drop.addEventListener('dragover', e=>{ e.preventDefault(); drop.classList.add('border-green-500'); });
    drop.addEventListener('dragleave', ()=> drop.classList.remove('border-green-500'));
    drop.addEventListener('drop', e=>{
      e.preventDefault(); drop.classList.remove('border-green-500');
      const files = Array.from(e.dataTransfer.files||[]);
      this.handleFiles(files);
    });
    input.addEventListener('change', e=>{
      const files = Array.from(e.target.files||[]);
      this.handleFiles(files);
      input.value='';
    });

  // YouTube handled per row
  }

  handleFiles(files) {
    const ytCount = (this.youtubeRows||[]).filter(r=>r.input.value.trim()).length;
    const maxImagesAllowed = Math.max(0, 8 - ytCount);
    const currentImages = this.pendingImages.length;
    const remainingSlots = maxImagesAllowed - currentImages;
    if (remainingSlots <= 0) {
      Swal.fire({icon:'warning',title:'Kuota Habis',text:`Total media maks 8. Hapus gambar atau URL YouTube untuk menambah.`});
      return;
    }
    const valid = [];
    for (const f of files) {
      if (!/^image\//i.test(f.type)) {
        Swal.fire({icon:'warning',title:'File Ditolak',text:`${f.name} bukan gambar.`});
        continue;
      }
      if (f.size > this.maxImageSize) {
        Swal.fire({icon:'warning',title:'File Terlalu Besar',text:`${f.name} > 500KB (${(f.size/1024).toFixed(0)}KB)`});
        continue;
      }
      valid.push(f);
    }
  valid.slice(0, remainingSlots).forEach(f=>{
      const url = URL.createObjectURL(f);
      this.pendingImages.push({file:f, objectUrl:url});
    });
    this.renderPreviews();
  this.updateRemainingInfo();
  }

  renderPreviews() {
    const wrap = document.getElementById('imagePreview'); if (!wrap) return;
    wrap.innerHTML = '';
    this.pendingImages.forEach((p,idx)=>{
      const el = document.createElement('div');
      el.className = 'group flex flex-col items-stretch';
      el.innerHTML = `
        <div class="relative mb-2">
          <img src="${p.objectUrl}" class="w-full h-32 object-cover rounded-md border shadow-sm" alt="img">
        </div>
        <div class="flex justify-center">
          <button type="button" data-idx="${idx}" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded shadow focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-red-500" title="Hapus gambar">Hapus</button>
        </div>`;
      wrap.appendChild(el);
    });
    wrap.querySelectorAll('button[data-idx]').forEach(btn=>{
      btn.addEventListener('click', e=>{
        const i = parseInt(btn.dataset.idx,10);
        const item = this.pendingImages[i];
        if (item) URL.revokeObjectURL(item.objectUrl);
        this.pendingImages.splice(i,1);
        this.renderPreviews();
  this.updateRemainingInfo();
      });
    });
  if(this.clearPendingBtn){ this.clearPendingBtn.classList.toggle('hidden', this.pendingImages.length===0); }
  }
  renderExistingImages(){
    const box = document.getElementById('existingImages');
    const grid = document.getElementById('existingImagesGrid');
    if (!box || !grid) return;
    grid.innerHTML = '';
    if (!this.existingImages.length) { box.classList.add('hidden'); return; }
    box.classList.remove('hidden');
    this.existingImages.forEach((m,idx)=>{
      const url = this.toImageUrl(m);
      const div = document.createElement('div');
      div.className='group flex flex-col items-stretch';
      div.innerHTML = `
        <div class='relative mb-2'>
          <img src='${url}' class='w-full h-32 object-cover rounded-md border shadow-sm' alt='img'>
        </div>
        <div class='flex justify-center'>
          <button type='button' data-ex='${idx}' class='px-3 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded shadow cursor-pointer focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-red-500' title='Hapus gambar ini'>Hapus</button>
        </div>`;
      grid.appendChild(div);
    });
    grid.querySelectorAll('button[data-ex]').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const i = parseInt(btn.dataset.ex,10);
        const item = this.existingImages[i];
        if (!item) return;
        Swal.fire({title:'Hapus Gambar?',text:'Gambar akan dihapus permanen.',icon:'warning',showCancelButton:true,confirmButtonText:'Hapus'}).then(async r=>{
          if(!r.isConfirmed) return;
          try {
            await this.deleteExistingImage(item.id);
            this.existingImages.splice(i,1);
            this.renderExistingImages();
            this.updateRemainingInfo();
          } catch(e){ Swal.fire({icon:'error',title:'Gagal',text:e.message||'Tidak bisa hapus'}); }
        });
      });
    });
  if(this.clearExistingBtn){ this.clearExistingBtn.classList.toggle('hidden', this.existingImages.length===0); }
  }
  async deleteExistingImage(mediaId){
    try {
      const res = await fetch(`${this.BASE}api/dokumentasi/media-delete.php`, {method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN': this.getCsrfToken()}, body: JSON.stringify({id:mediaId, csrf_token:this.getCsrfToken()})});
      const j = await res.json(); if(!j.success) throw new Error(j.message||'Gagal');
      return true;
    } catch(e){ throw e; }
  }
  toImageUrl(m){
    const n=(m.nama||'').trim(); if(/^https?:\/\//i.test(n)) return n; return `${this.BASE}assets/uploads/dokumentasi/${n}`;
  }

  extractYoutubeId(url) {
    if (!url) return '';
    const m = url.match(/(?:youtu.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?v=|embed\/|v\/|shorts\/))([A-Za-z0-9_-]{11})/);
    return m ? m[1] : '';
  }
  initYoutubeMultiple(){
    if (!this.youtubeRows) this.youtubeRows=[];
    const addBtn = document.getElementById('addYoutubeBtn');
    const list = document.getElementById('youtubeList');
    const tpl = document.getElementById('ytRowTpl');
    if(!addBtn || !list || !tpl) return;
    addBtn.addEventListener('click', ()=>{
  if (this.youtubeRows.length >=4) { Swal.fire({icon:'warning',title:'Maks 4 URL'}); return; }
  const ytCountFilled = this.youtubeRows.filter(r=>r.input.value.trim()).length;
  const imgCount = this.pendingImages.length;
  if ((ytCountFilled+1)+imgCount > 8) { Swal.fire({icon:'warning',title:'Batas Total 8',text:'Menambah URL ini melebihi total 8 media.'}); return; }
  this.addYoutubeRow('');
    });
    // Auto-add first row for immediate typing & instant preview
  if (this.youtubeRows.length===0) { this.addYoutubeRow(''); }
  this.forceYoutubePreviewRefresh?.();
  }
  addYoutubeRow(val){
    const tpl = document.getElementById('ytRowTpl');
    const list = document.getElementById('youtubeList');
    if(!tpl || !list) return;
    const frag = tpl.content.cloneNode(true);
    const row = frag.querySelector('.yt-row');
    const input = row.querySelector('.yt-input');
  // per-row preview removed: only centralized preview area is used now
  input.value = val||'';
  const entry = {row,input};
    this.youtubeRows.push(entry);
    list.appendChild(row);
    const renderSidePreview=()=>{
      if(!this.youtubePreviewFrames) return;
      const urls=(this.youtubeRows||[]).map(r=>r.input.value.trim()).filter(Boolean);
      this.youtubePreviewFrames.innerHTML=urls.map(u=>{const vid=this.extractYoutubeId(u); if(!vid) return ''; return `<div class='group relative rounded-lg overflow-hidden shadow border border-gray-200 bg-black aspect-[16/10]'>
  <iframe class='w-full h-full transition-transform duration-300 group-hover:scale-[1.02]' src='https://www.youtube.com/embed/${vid}' allowfullscreen loading='lazy' referrerpolicy='strict-origin-when-cross-origin'></iframe>
  <div class='absolute inset-0 pointer-events-none group-hover:ring-2 group-hover:ring-red-500/40 rounded-lg transition'></div>
</div>`;}).join('');
    };
  const update=()=>{ this.updateRemainingInfo(); renderSidePreview(); };
    input.addEventListener('input', update); update();
    row.querySelector('.yt-remove').addEventListener('click',()=>{ this.youtubeRows=this.youtubeRows.filter(r=>r!==entry); row.remove(); this.updateRemainingInfo(); renderSidePreview(); });
  }
  forceYoutubePreviewRefresh(){
    if(!this.youtubeRows) return;
    if(!this.youtubePreviewFrames){ this.youtubePreviewFrames=document.getElementById('youtubePreviewFrames'); }
    if(!this.youtubePreviewFrames) return;
    const urls=(this.youtubeRows||[]).map(r=>r.input.value.trim()).filter(Boolean);
    this.youtubePreviewFrames.innerHTML = urls.map(u=>{const vid=this.extractYoutubeId(u); if(!vid) return ''; return `<div class='group relative rounded-lg overflow-hidden shadow border border-gray-200 bg-black aspect-[16/10]'>
  <iframe class='w-full h-full transition-transform duration-300 group-hover:scale-[1.02]' src='https://www.youtube.com/embed/${vid}' allowfullscreen loading='lazy' referrerpolicy='strict-origin-when-cross-origin'></iframe>
  <div class='absolute inset-0 pointer-events-none group-hover:ring-2 group-hover:ring-red-500/40 rounded-lg transition'></div>
</div>`;}).join('');
  }
  updateRemainingInfo(){
    const infoEls = document.querySelectorAll('[data-media-info]');
    const ytCount = (this.youtubeRows||[]).filter(r=>r.input.value.trim()).length;
    const imgCount = this.pendingImages.length;
    const remaining = Math.max(0, 8 - (ytCount+imgCount));
    infoEls.forEach(el=>{ el.textContent = `Media tersisa: ${remaining} (Total 8)`; });
  }

  collectPayload() {
    const get = id=>{ const el=document.getElementById(id); return el ? el.value.trim():''; };
    const payload = {
      judul: get('docTitle'),
      kategori_id: get('docCategory')||null,
      program_donasi_id: get('docProgramDonasi')||null,
      lokasi_kegiatan: get('docLocation'),
      tanggal_kegiatan: get('docDate'),
      deskripsi: get('docDescription'),
      penerima_donasi: get('docBeneficiaries')||null,
      donasi_disalurkan: (get('docDonation').replace(/\./g,'').replace(/\D/g,''))||null,
      status_publikasi: get('docStatus')||'draft',
      tampil_beranda: document.getElementById('docShowOnHome')?.checked ? 1:0,
  youtube_urls: (this.youtubeRows||[]).map(r=>r.input.value.trim()).filter(v=>v),
  csrf_token: this.getCsrfToken()
    };
    // Basic required validation
    const missing = [];
    if (!payload.judul) missing.push('Judul');
    if (!payload.kategori_id) missing.push('Kategori');
    if (!payload.lokasi_kegiatan) missing.push('Lokasi');
    if (!payload.tanggal_kegiatan) missing.push('Tanggal');
    if (missing.length) {
      Swal.fire({icon:'warning',title:'Data belum lengkap',text:'Harap isi: '+missing.join(', ')});
      return null;
    }
    return payload;
  }

  bindSubmit() {
    const btn = document.getElementById('saveDocBtn');
    if (!btn) return;
    btn.addEventListener('click', ()=> this.submit());
  }

  getCsrfToken(){
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  async submit() {
    const payload = this.collectPayload();
    if (!payload) return;

    const isEdit = this.mode === 'edit' && this.editId;
    if (isEdit) payload.id = this.editId;

    const hasImages = this.pendingImages.length>0;
    Swal.fire({
      title: hasImages? 'Menyimpan & Mengunggah...' : 'Menyimpan...',
      allowOutsideClick:false,
      showConfirmButton:false,
      html:`<div class='space-y-3 text-left'>
        <div id='swalStepStatus' class='text-xs font-medium text-gray-600'>Mengirim data utama...</div>
        <div class='w-full h-2 bg-gray-200 rounded overflow-hidden'><div id='swalUploadBar' class='h-full bg-green-600 transition-all duration-200' style='width:0%'></div></div>
        <div id='swalUploadPercent' class='text-[11px] text-right text-gray-600'>0%</div>
        <div id='swalFilesWrapper' class='max-h-44 overflow-auto space-y-2 mt-2 text-[11px]'></div>
      </div>`
    });
    try {
      // 1. Create/Update dokumentasi
  const res = await fetch(this.api.update, {method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN': this.getCsrfToken()}, body: JSON.stringify(payload)});
      const json = await res.json();
      if (!res.ok || !json.success) throw new Error(json.message||'Gagal menyimpan');
      const newId = isEdit ? this.editId : (json.data?.data?.id || json.data?.id || json.id);
      if (!newId) throw new Error('ID tidak ditemukan pada response');

      if (this.pendingImages.length) {
        this.buildSwalFileList();
        const stepStatusEl = document.getElementById('swalStepStatus');
        if(stepStatusEl) stepStatusEl.textContent = `Mengunggah ${this.pendingImages.length} gambar...`;
        await this.uploadPendingImagesWithProgress(newId, !isEdit);
      }
      const stepStatusEl2 = document.getElementById('swalStepStatus');
      if(stepStatusEl2) stepStatusEl2.textContent = 'Selesai';
      Swal.fire({icon:'success',title:'Berhasil',text:`Dokumentasi ${isEdit?'diperbarui':'dibuat'}`}).then(()=>{ window.location.href = `${this.BASE}set/dokumentasi`; });
      return;
    } catch(e){
      Swal.close();
      Swal.fire({icon:'error',title:'Gagal',text:e.message||'Terjadi kesalahan'});
    }
  }

  async uploadPendingImagesWithProgress(dokumentasiId, isCreateBeforeLink){
    const wrap = document.getElementById('uploadProgressWrap');
    const bar = document.getElementById('uploadProgressBar');
    const pct = document.getElementById('uploadProgressPercent');
    if (wrap) wrap.classList.remove('hidden');
    const total = this.pendingImages.length;
    let completed = 0; let uploadedNames = [];

  const uploadSingle = (p, idx)=> new Promise((resolve,reject)=>{
      const fd = new FormData();
      if (!isCreateBeforeLink) fd.append('dokumentasi_id', String(dokumentasiId));
      fd.append('media', p.file, p.file.name);
      fd.append('csrf_token', this.getCsrfToken());
      const xhr = new XMLHttpRequest();
      xhr.open('POST', this.api.mediaUpload, true);
      xhr.setRequestHeader('X-CSRF-TOKEN', this.getCsrfToken());
      xhr.upload.onprogress = (e)=>{
        if (e.lengthComputable) {
          // Per-file progress not aggregated; we'll approximate overall by completed count + fraction of current file
          const perFileFraction = e.loaded / e.total;
          const overall = ((completed + perFileFraction) / total) * 100;
            if (bar) bar.style.width = overall.toFixed(1)+'%';
            if (pct) pct.textContent = overall.toFixed(0)+'%';
      const fBar=document.getElementById('swalFileBar-'+idx);
      const fPct=document.getElementById('swalFilePct-'+idx);
      if(fBar) fBar.style.width=(perFileFraction*100).toFixed(1)+'%';
      if(fPct) fPct.textContent=(perFileFraction*100).toFixed(0)+'%';
        }
      };
      xhr.onreadystatechange = ()=>{
        if (xhr.readyState===4){
          if (xhr.status>=200 && xhr.status<300){
            try {
              const j = JSON.parse(xhr.responseText||'{}');
              if (j.success && j.data && j.data.uploaded) { uploadedNames.push(...j.data.uploaded); }
            } catch(_){}
            completed++; // finalize this file
            const overall = (completed/total)*100;
            if (bar) bar.style.width = overall.toFixed(1)+'%';
            if (pct) pct.textContent = overall.toFixed(0)+'%';
            const fBar=document.getElementById('swalFileBar-'+idx);
            const fPct=document.getElementById('swalFilePct-'+idx);
            if(fBar) fBar.style.width='100%';
            if(fPct) fPct.textContent='100%';
            resolve(true);
          } else {
            reject(new Error('Upload gagal: '+xhr.status));
          }
        }
      };
      xhr.onerror = ()=>reject(new Error('Jaringan error'));
      xhr.send(fd);
    });

    for (let i=0;i<this.pendingImages.length;i++){
      const p=this.pendingImages[i];
      try { await uploadSingle(p,i); } catch(e){ console.warn('Upload gagal', e.message); }
    }

    if (isCreateBeforeLink && uploadedNames.length){
      try {
        await fetch(this.api.mediaLink,{method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN': this.getCsrfToken()}, body: JSON.stringify({dokumentasi_id:dokumentasiId, media_files: uploadedNames, csrf_token: this.getCsrfToken() })});
      } catch(e){ console.warn('Link media gagal', e.message); }
    }
    if (bar) bar.style.width = '100%';
    if (pct) pct.textContent = '100%';
  }

  buildSwalFileList(){
    const wrap=document.getElementById('swalFilesWrapper');
    if(!wrap) return;
    wrap.innerHTML = this.pendingImages.map((p,i)=>{
      return `<div class='space-y-1'>
        <div class='flex justify-between gap-2'><span class='truncate max-w-[160px]'>${p.file.name}</span><span id='swalFilePct-${i}' class='text-[10px] text-gray-500'>0%</span></div>
        <div class='w-full h-1.5 bg-gray-200 rounded overflow-hidden'><div id='swalFileBar-${i}' class='h-full bg-green-500' style='width:0%'></div></div>
      </div>`;
    }).join('');
  }
}

(new DokumentasiFormPage()).initialize();
