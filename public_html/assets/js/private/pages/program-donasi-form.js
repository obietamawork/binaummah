/**
 * Program Donasi Form Page Manager (Create/Edit)
 * Features:
 *  - Load kategori
 *  - Prefill for edit (server already injected values; we still sync counters)
 *  - Primary image select/remove with 500KB limit
 *  - Gallery (max 8, each 500KB) with preview + remove
 *  - Aggregate upload (primary + gallery) with per-file & overall progress bars
 *  - Currency formatting for target
 *  - Submit to create/update API endpoints
 */

class ProgramDonasiFormPage {
  constructor() {
    this.base = (window.BASE_URL || '/');
    if (!this.base.endsWith('/')) this.base += '/';
    this.mode = (document.querySelector('[data-module="program-donasi-form"]')?.dataset?.mode) || 'create';
    this.form = document.getElementById('programDonasiForm');
    this.primaryInput = document.getElementById('primaryImageInput');
    this.choosePrimaryBtn = document.getElementById('choosePrimaryBtn');
    this.removePrimaryBtn = document.getElementById('removePrimaryBtn');
    this.primaryPreview = document.getElementById('primaryImagePreview');
    this.primaryPlaceholder = document.getElementById('primaryImagePlaceholder');

    this.galleryInput = document.getElementById('galleryInput');
    this.galleryGrid = document.getElementById('galleryGrid');
    this.galleryCountEl = document.getElementById('galleryCount');

    this.judul = document.getElementById('judul');
    this.judulCounter = document.getElementById('judulCounter');
    this.deskripsi = document.getElementById('deskripsi');
    this.deskripsiCounter = document.getElementById('deskripsiCounter');
    this.targetDonasi = document.getElementById('target_donasi');
    this.tampilBeranda = document.getElementById('tampil_beranda');

    this.overallProgressWrap = document.getElementById('overallProgress');
    this.overallProgressBar = document.getElementById('overallProgressBar');
    this.overallProgressText = document.getElementById('overallProgressText');
    this.uploadFeedback = document.getElementById('uploadFeedback');

    this.programId = this.form?.dataset?.programId || '';
  this.submitBtn = document.getElementById('submitProgramBtn');
  this.submitLabel = this.submitBtn?.querySelector('[data-btn-label]');
  this.submitLoading = this.submitBtn?.querySelector('[data-btn-loading]');

  // Existing gallery rendered server-side? (data-existing-gallery)
  this.existingGalleryContainer = document.querySelector('[data-existing-gallery]');
  this.deletedExisting = new Set();

    this.primaryFile = null;
    this.galleryFiles = []; // File objects
    this.maxPrimary = 500 * 1024; // 500KB
    this.maxGallery = 500 * 1024; // 500KB
    this.maxGalleryCount = 8;
  // Existing gallery data injected (server can embed via global var) optional
  try { this.existingGallery = (window.existingProgramGallery && Array.isArray(window.existingProgramGallery)) ? window.existingProgramGallery : []; } catch(_) { this.existingGallery = []; }

    this.init();
  }

  async init() {
    if (!this.form) return;
    this.bindBasic();
    this.initCounters();
    this.initCurrency();
    await this.loadKategori();
    this.restoreExistingImagesIfAny();
    // Only auto-restore JSON gallery if NOT already server-rendered
    if (!this.existingGalleryContainer) {
      this.restoreExistingGallery();
      // Always attempt fallback fetch in edit mode (handles controller not injecting gallery)
      if (this.mode==='edit' && this.programId) {
        setTimeout(()=>{ if (!this.galleryFiles.length) this.fetchGalleryFallback(); }, 50);
      }
    } else {
      this.bindExistingGalleryDeletion();
    }
  this.form.addEventListener('submit', (e) => this.handleSubmit(e));
  }

  async fetchGalleryFallback() {
    try {
      console.log('[ProgramDonasiForm] Fallback fetch gallery for program', this.programId);
      const statusEl = document.getElementById('galleryStatus');
      if (statusEl) { statusEl.textContent = 'Memuat galeri dari server...'; statusEl.classList.remove('hidden'); }
      const resp = await fetch(`${this.base}api/program/detail.php?id=${encodeURIComponent(this.programId)}`);
      if (!resp.ok) return;
      const json = await resp.json();
      if (!json.success || !json.data) return;
      const imgs = json.data.images || [];
      if (Array.isArray(imgs) && imgs.length) {
        this.galleryFiles = imgs.map(src => ({ __existing: true, src }));
        this.renderGallery();
        if (statusEl) statusEl.classList.add('hidden');
        console.log('[ProgramDonasiForm] Loaded gallery images:', imgs);
      } else {
        if (statusEl) { statusEl.textContent = 'Tidak ada galeri tersimpan.'; statusEl.classList.remove('hidden'); }
      }
    } catch (_) { /* silent */ }
  }

  bindBasic() {
    if (this.choosePrimaryBtn) this.choosePrimaryBtn.addEventListener('click', () => this.primaryInput?.click());
    if (this.primaryInput) this.primaryInput.addEventListener('change', (e) => this.handlePrimarySelect(e));
    if (this.removePrimaryBtn) this.removePrimaryBtn.addEventListener('click', () => this.removePrimaryImage());
    if (this.galleryInput) this.galleryInput.addEventListener('change', (e) => this.handleGallerySelect(e));

    ['dragenter','dragover'].forEach(evt => {
      this.galleryGrid?.parentElement?.addEventListener(evt, (e) => { e.preventDefault(); e.stopPropagation(); e.currentTarget.classList.add('border-blue-400'); });
    });
    ['dragleave','drop'].forEach(evt => {
      this.galleryGrid?.parentElement?.addEventListener(evt, (e) => { e.preventDefault(); e.stopPropagation(); e.currentTarget.classList.remove('border-blue-400'); });
    });
    this.galleryGrid?.parentElement?.addEventListener('drop', (e) => {
      const files = e.dataTransfer?.files;
      if (files?.length) this.addGalleryFiles(files);
    });
  }

  initCounters() {
    const updateCount = () => {
  if (this.judul && this.judulCounter) this.judulCounter.textContent = `${this.judul.value.length}/150`;
  if (this.deskripsi && this.deskripsiCounter) this.deskripsiCounter.textContent = `${this.deskripsi.value.length}/3000`;
    };
    ['input','change'].forEach(ev => {
      this.judul?.addEventListener(ev, updateCount);
      this.deskripsi?.addEventListener(ev, updateCount);
    });
    updateCount();
  }

  initCurrency() {
    if (!this.targetDonasi) return;
    const fmt = () => {
      let raw = this.targetDonasi.value.replace(/\./g,'').replace(/\D/g,'');
      if (!raw) { this.targetDonasi.dataset.raw = '0'; this.targetDonasi.value=''; return; }
      this.targetDonasi.dataset.raw = raw;
      this.targetDonasi.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };
    this.targetDonasi.addEventListener('input', fmt);
    // Format existing value on load (edit mode)
    fmt();
  }

  async loadKategori() {
    try {
      const sel = document.getElementById('kategori');
      if (!sel) return;
      // fetch categories (assuming endpoint exists): api/program/kategori or reuse global list? fallback static
      // Prefer admin.php?action=kategori (existing list endpoint); fallback to kategori.php legacy
      let resp = await fetch(`${this.base}api/program/admin.php?action=kategori`).catch(()=>null);
      if((!resp || !resp.ok)) {
        resp = await fetch(`${this.base}api/program/kategori.php`).catch(()=>null);
      }
      if (!resp || !resp.ok) { throw new Error('HTTP'); }
      const json = await resp.json();
      if (!json?.success) throw new Error('API');
      const current = sel.getAttribute('data-current') || '';
      sel.innerHTML = '<option value="">Pilih Kategori Program</option>' + json.data.map(k => `<option value="${k.id}" ${current==k.id?'selected':''}>${k.nama_kategori}</option>`).join('');
      if (this.mode==='edit' && this.programId && window.prefillProgramKategoriId) {
        sel.value = String(window.prefillProgramKategoriId);
      }
    } catch (_) {
      // fallback minimal
      const sel = document.getElementById('kategori');
      if (sel && sel.options.length<=1) {
        sel.innerHTML = '<option value="">(Kategori gagal dimuat)</option>';
      }
    }
  }

  restoreExistingImagesIfAny() {
    // Server provided primary image via <img>. If present mark remove button.
    if (this.primaryPreview && !this.primaryPreview.classList.contains('hidden')) {
      this.removePrimaryBtn?.classList.remove('hidden');
    }
  }

  restoreExistingGallery() {
    // Option A: server sets window.existingProgramGallery
    // Option B: parse data attribute from a hidden element (not implemented here)
    if (!this.existingGallery || !Array.isArray(this.existingGallery) || !this.existingGallery.length) return;
    // Represent existing gallery as lightweight objects so removal works uniformly. We can't get File objects; mark as existing.
    this.galleryFiles = this.existingGallery.map(src => ({ __existing: true, src }));
    this.renderGallery();
  }

  showFeedback(msg, type='info') {
    if (!this.uploadFeedback) return;
    this.uploadFeedback.textContent = msg;
    this.uploadFeedback.className = 'mt-2 text-sm ' + (type==='error' ? 'text-red-600' : type==='success' ? 'text-green-600' : 'text-gray-600');
    this.uploadFeedback.classList.remove('hidden');
  }

  clearFeedback() {
    if (this.uploadFeedback) this.uploadFeedback.classList.add('hidden');
  }

  handlePrimarySelect(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    // Type validation (only JPG/PNG)
    const validTypes = ['image/jpeg','image/png'];
    if (!validTypes.includes(file.type)) {
      this.showFeedback('Tipe file tidak diizinkan (hanya JPG & PNG)', 'error');
      e.target.value='';
      return;
    }
    if (file.size > this.maxPrimary) {
      this.showFeedback('Ukuran gambar utama melebihi 500KB', 'error');
      e.target.value = '';
      return;
    }
    this.primaryFile = file;
    const url = URL.createObjectURL(file);
    this.primaryPreview.src = url;
    this.primaryPreview.classList.remove('hidden');
    this.primaryPlaceholder?.classList.add('hidden');
    this.removePrimaryBtn?.classList.remove('hidden');
    // Show size info near placeholder if container exists
    const sizeInfo = document.getElementById('primaryImageSize');
  if (sizeInfo) { sizeInfo.textContent = (Math.round(file.size/1024)) + ' KB'; sizeInfo.classList.remove('hidden'); }
  }

  removePrimaryImage() {
    const doRemove = () => {
      this.primaryFile = null;
      if (this.primaryInput) this.primaryInput.value='';
      this.primaryPreview?.classList.add('hidden');
      this.primaryPreview?.setAttribute('src','');
      this.primaryPlaceholder?.classList.remove('hidden');
      this.removePrimaryBtn?.classList.add('hidden');
    };
    if (window.Swal && typeof Swal.fire==='function' && (this.primaryPreview && !this.primaryPreview.classList.contains('hidden'))) {
      Swal.fire({
        title:'Hapus Gambar Utama?',
        text:'Gambar utama akan dihapus dari form (tidak menghapus yang tersimpan sampai disimpan).',
        icon:'warning',
        showCancelButton:true,
        confirmButtonText:'Hapus',
        confirmButtonColor:'#dc2626'
      }).then(r=>{ if(r.isConfirmed) doRemove(); });
    } else { doRemove(); }
  }

  handleGallerySelect(e) { const files = e.target.files; if (files?.length) this.addGalleryFiles(files); e.target.value=''; }

  addGalleryFiles(fileList) {
    const arr = Array.from(fileList);
    for (const f of arr) {
      if (this.galleryFiles.length >= this.maxGalleryCount) { this.showFeedback('Maksimal 8 gambar galeri.', 'error'); break; }
  // type check
  if (!['image/jpeg','image/png'].includes(f.type)) { this.showFeedback(`File ${f.name} bukan JPG/PNG`, 'error'); continue; }
      if (f.size > this.maxGallery) { this.showFeedback(`File ${f.name} > 500KB dilewati`, 'error'); continue; }
      this.galleryFiles.push(f);
    }
    this.renderGallery();
  }

  bindExistingGalleryDeletion() {
    if (!this.existingGalleryContainer) return;
    this.existingGalleryContainer.addEventListener('click', async (e) => {
      const btn = e.target.closest('[data-existing-gallery-del]');
      if (!btn) return;
      e.preventDefault();
      const name = btn.getAttribute('data-name');
      if (!name) return;
      const proceed = () => {
        this.deletedExisting.add(name);
        const item = btn.closest('[data-existing-item]');
        if (item) item.remove();
      };
      if (window.Swal) {
        const res = await Swal.fire({title:'Hapus Gambar?', text:'Gambar akan dihapus saat Anda menyimpan perubahan.', icon:'warning', showCancelButton:true, confirmButtonText:'Hapus', confirmButtonColor:'#dc2626'});
        if (res.isConfirmed) proceed();
      } else if (confirm('Hapus gambar ini?')) proceed();
    });
  }

  removeGallery(idx) {
    this.galleryFiles.splice(idx,1);
    this.renderGallery();
  }

  renderGallery() {
    if (!this.galleryGrid) return;
    this.galleryGrid.innerHTML = '';
    this.galleryFiles.forEach((file, idx) => {
      const url = file.__existing ? (file.src.startsWith('http') ? file.src : this.base + 'assets/uploads/program-donasi/gambar_program/' + file.src.replace(/^.*[\\\/]/,'')) : URL.createObjectURL(file);
      const wrapper = document.createElement('div');
      wrapper.className = 'border rounded-lg bg-white overflow-hidden shadow-sm';
      const sizeLabel = file.__existing ? '' : `<div class="absolute top-1 left-1 bg-black/60 text-white text-[10px] px-1.5 py-0.5 rounded">${Math.round(file.size/1024)} KB</div>`;
      wrapper.innerHTML = `
        <div class="w-full h-32 bg-gray-100 overflow-hidden relative">
          ${sizeLabel}
          <img src="${url}" class="w-full h-full object-cover" alt="g${idx}">
        </div>
        <button type="button" data-del="${idx}" class="w-full text-[11px] py-1.5 bg-red-50 hover:bg-red-100 text-red-600 font-medium flex items-center justify-center gap-1 border-t border-red-100">
          <i class="fas fa-times"></i><span>Hapus</span>
        </button>`;
      const delBtn = wrapper.querySelector('button[data-del]');
      delBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        e.stopPropagation();
        const proceed = async () => this.removeGallery(idx);
        if (window.Swal && typeof Swal.fire==='function') {
          const res = await Swal.fire({ title:'Hapus Gambar?', text:'Gambar akan dihapus dari galeri form.', icon:'warning', showCancelButton:true, confirmButtonText:'Hapus', confirmButtonColor:'#dc2626' });
          if (res.isConfirmed) proceed();
        } else {
          if (confirm('Hapus gambar ini dari galeri?')) proceed();
        }
      });
      this.galleryGrid.appendChild(wrapper);
    });
    if (this.galleryCountEl) this.galleryCountEl.textContent = `${this.galleryFiles.length}/${this.maxGalleryCount}`;
  }

  validateFormValues() {
    const judul = (this.judul?.value || '').trim();
    const desk = (this.deskripsi?.value || '').trim();
    const targetRaw = this.targetDonasi?.dataset?.raw || '0';
    const target = parseInt(targetRaw,10) || 0;
  // Additional check: ensure all temporary selected images (primary + gallery) are JPG/PNG only
  const invalidPrimary = this.primaryFile && !['image/jpeg','image/png'].includes(this.primaryFile.type);
  if (invalidPrimary) throw new Error('Gambar utama harus JPG/PNG');
  const invalidGallery = this.galleryFiles.some(f => !f.__existing && !['image/jpeg','image/png'].includes(f.type));
  if (invalidGallery) throw new Error('Semua gambar galeri harus JPG/PNG');
    if (!judul) throw new Error('Judul wajib diisi');
    if (judul.length > 150) throw new Error('Judul > 150');
    if (!desk) throw new Error('Deskripsi wajib diisi');
    if (desk.length > 3000) throw new Error('Deskripsi > 3000');
    if (target < 100000) throw new Error('Target minimal 100.000');
    if (!this.primaryFile && this.mode==='create') throw new Error('Gambar utama wajib dipilih');
  }

  buildFormData() {
    const fd = new FormData();
    fd.append('judul', this.judul.value.trim());
    fd.append('deskripsi', this.deskripsi.value.trim());
    const raw = this.targetDonasi.dataset.raw || '0';
    fd.append('target_donasi', raw);
    fd.append('tanggal_berakhir', this.form.querySelector('#tanggal_berakhir')?.value || '');
    fd.append('kategori', document.getElementById('kategori')?.value || '');
    if (this.tampilBeranda?.checked) fd.append('tampil_beranda','1');

    // Mark deleted existing gallery names so backend can remove them
    if (this.deletedExisting.size) {
      fd.append('deleted_gallery', JSON.stringify(Array.from(this.deletedExisting)));
    }

    // Order: primary first, then gallery; API already enforces constraints
    if (this.primaryFile) fd.append('gambar[]', this.primaryFile, this.primaryFile.name);

    const retainedExisting = [];
    this.galleryFiles.forEach(f => {
      // Existing placeholder (not a File object)
      if (f && f.__existing) {
        if (f.src) {
          // Normalize to relative path if possible (strip protocol + host + leading slash)
          let rel = f.src;
          const idx = rel.indexOf('/assets/uploads/program-donasi/');
            if (idx !== -1) {
              rel = rel.substring(idx + 1); // drop leading slash
            }
          // Fallback: just basename for gallery path
          // If path does not include uploads base, treat it as filename only
          if (!rel.startsWith('assets/uploads/program-donasi/')) {
            const baseName = rel.split('?')[0].split('#')[0].split('/').pop();
            rel = 'assets/uploads/program-donasi/gambar_program/' + baseName;
          }
          retainedExisting.push(rel);
        }
        return; // skip appending as file
      }
      // Real File object
      if (f instanceof File) {
        fd.append('gambar[]', f, f.name);
      }
    });

    if (retainedExisting.length) {
      fd.append('existing_gallery', JSON.stringify(retainedExisting));
    }

    if (this.mode==='edit' && this.programId) {
      fd.append('program_id', this.programId);
      fd.append('id', this.programId); // some endpoints rely on id
    }
    return fd;
  }

  async handleSubmit(e) {
    e.preventDefault();
    this.clearFeedback();
    try {
      this.validateFormValues();
    } catch (err) {
      this.showFeedback(err.message || 'Validasi gagal', 'error');
      return;
    }

    const fd = this.buildFormData();
    const endpoint = this.mode==='edit' ? `${this.base}api/program/update.php` : `${this.base}api/program/create.php`;

    // Collect files for progress calculation (primary + gallery)
    const files = [];
    if (this.primaryFile) files.push(this.primaryFile);
    files.push(...this.galleryFiles);
    const totalSize = files.reduce((a,f)=>a+f.size,0) || 1;

    this.overallProgressWrap?.classList.remove('hidden');
  this.overallProgressBar.className = 'progress-bar w-p-0';
    this.overallProgressText.textContent = '0%';

    const xhr = new XMLHttpRequest();

    const setLoading = (state) => {
      if (!this.submitBtn) return;
      if (state) {
        this.submitBtn.disabled = true;
        if (this.submitLabel) this.submitLabel.classList.add('hidden');
        if (this.submitLoading) this.submitLoading.classList.remove('hidden');
      } else {
        this.submitBtn.disabled = false;
        if (this.submitLabel) this.submitLabel.classList.remove('hidden');
        if (this.submitLoading) this.submitLoading.classList.add('hidden');
      }
    };
    setLoading(true);
    xhr.open('POST', endpoint, true);

    xhr.upload.onprogress = (ev) => {
      if (!ev.lengthComputable) return;
      const percent = Math.min(100, Math.round((ev.loaded / ev.total) * 100));
      // Replace previous width class
      const cls = Array.from(this.overallProgressBar.classList).filter(c=>!c.startsWith('w-p-'));
      cls.push('w-p-'+percent);
      this.overallProgressBar.className = cls.join(' ');
      this.overallProgressText.textContent = percent + '%';
    };

    xhr.onload = () => {
      if (xhr.status >= 200 && xhr.status < 300) {
        try {
          const json = JSON.parse(xhr.responseText);
          if (json.success) {
            this.showFeedback('Program berhasil disimpan', 'success');
            setTimeout(()=>{ window.location.href = `${this.base}set/program-donasi`; }, 900);
          } else {
            this.showFeedback(json.message || 'Gagal menyimpan program', 'error');
          }
        } catch (er) {
          this.showFeedback('Response tidak valid', 'error');
        }
      } else {
        this.showFeedback('Gagal menyimpan (HTTP ' + xhr.status + ')', 'error');
      }
      setLoading(false);
    };
    xhr.onerror = () => { this.showFeedback('Kesalahan jaringan saat upload', 'error'); setLoading(false); };

    xhr.send(fd);
  }
}

// Init when DOM ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => new ProgramDonasiFormPage());
} else {
  new ProgramDonasiFormPage();
}
