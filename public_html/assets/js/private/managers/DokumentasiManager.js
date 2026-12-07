// @ts-nocheck
/**
 * DokumentasiManager - Enhanced Version with Full Features
 * Features: Advanced form, media upload, swiper preview, filters, CRUD operations
 */

import { BaseManager } from './BaseManager.js';

export class DokumentasiManager extends BaseManager {

    constructor() {
        super('dokumentasi');
        console.log('🏗️ Enhanced DokumentasiManager constructor called');

        // ... (rest of the code remains the same)
        // Initialize properties
        this.currentDocumentations = [];
        this.currentFilters = {
            search: '',
            category: '',
            status: '',
            featured: ''
        };
        this.uploadedFiles = [];
        this.maxFiles = 8;
        this.swiperInstance = null;
        // Track items to delete (existing media ids) in edit modal
        this.markedForDeletion = [];

        // API endpoints and pagination state
        const B = (this.BASE || '').replace(/\/+$/, '');
        this.api = {
            list: `${B}/api/dokumentasi/list.php`,
            stats: `${B}/api/dokumentasi/stats.php`,
            detail: `${B}/api/dokumentasi/detail.php`,
            update: `${B}/api/dokumentasi/update.php`,
            kategori: `${B}/api/kategori/list.php`,
            programList: `${B}/api/program/admin.php?action=list`,
            mediaUpload: `${B}/api/dokumentasi/media-upload.php`,
            mediaLink: `${B}/api/dokumentasi/media-link.php`,
            mediaDelete: `${B}/api/dokumentasi/media-delete.php`
        };
        // Base path for uploaded media (images/videos)
        // Backend stores under assets/uploads/dokumentasi/
        this.mediaBase = `${B}/assets/uploads/dokumentasi/`;
        this.currentPage = 1;
        this.perPage = 10;
        this.totalRecords = 0;
        this.totalPages = 1;

        // Expose for debugging/console inspection
        try { window.dokMgr = this; } catch {}
    }

    // Escape HTML/special chars to keep template literals and attributes safe
    escapeHtml(input) {
        try {
            const s = String(input ?? '');
            return s
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;')
                .replace(/`/g, '&#96;');
        } catch { return String(input ?? ''); }
    }

    // Show non-blocking inline notice inside the current Swal modal content
    notifyInModal(message, type = 'warning') {
        try {
            const container = Swal?.getHtmlContainer?.();
            if (!container) return false;
            let host = container.querySelector('#uploadArea') || container;
            let box = container.querySelector('.inline-modal-notice');
            if (!box) {
                box = document.createElement('div');
                box.className = 'inline-modal-notice text-sm px-3 py-2 rounded mt-2';
                host.prepend(box);
            }
            const color = type === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : (type === 'success' ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-yellow-50 text-yellow-700 border border-yellow-200');
            box.className = `inline-modal-notice text-sm px-3 py-2 rounded mt-2 ${color}`;
            box.textContent = message;
            clearTimeout(this._inlineNoticeTimer);
            this._inlineNoticeTimer = setTimeout(() => { box.remove(); }, 3500);
            return true;
        } catch { return false; }
    }

    /**
     * Pre-check featured quota (max 4 on homepage)
     * Returns true if likely allowed to feature, false if quota reached.
     * If backend doesn't expose an exact count, fall back to true and rely on retry handling.
     */
    async _checkFeaturedQuotaBeforeSave() {
        try {
            // Try stats endpoint first (may include featured_count)
            const url = `${this.api.stats}?featured=1`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const data = json?.data || {};
            const featuredCount = typeof data.featured_count === 'number' ? data.featured_count : (typeof data.total_featured === 'number' ? data.total_featured : null);
            if (featuredCount != null) {
                return featuredCount < 4;
            }
        } catch (e) {
            console.warn('Featured quota stats check failed:', e?.message);
        }
        // Unknown: do not block; let server enforce and our retry path will handle
        return true;
    }

    // Human readable file size
    humanSize(bytes) {
        try {
            const thresh = 1024;
            if (Math.abs(bytes) < thresh) return bytes + ' B';
            const units = ['KB','MB','GB','TB'];
            let u = -1;
            do { bytes /= thresh; ++u; } while (Math.abs(bytes) >= thresh && u < units.length - 1);
            return bytes.toFixed(1) + ' ' + units[u];
        } catch {
            return String(bytes);
        }
    }

    // Ensure up to 4 rows with data-featured="1" are placed at the top of tbody without re-render
    _ensureFeaturedTopThreeDom() {
        try {
            const tbody = document.getElementById('documentationTableBody');
            if (!tbody) return;
            const rows = Array.from(tbody.querySelectorAll('tr'));
            if (rows.length === 0) return;
            const featured = rows.filter(r => r.getAttribute('data-featured') === '1');
            const nonFeatured = rows.filter(r => r.getAttribute('data-featured') !== '1');
            const top = featured.slice(0, 4);
            const rest = [...featured.slice(4), ...nonFeatured];
            const ordered = [...top, ...rest];
            // Re-append in order
            ordered.forEach(r => tbody.appendChild(r));
        } catch (e) {
            console.warn('ensureFeaturedTopThreeDom warn:', e?.message || e);
        }
    }

    // Update only status_publikasi column for a dokumentasi item
    async updateStatus(id, newStatus) {
        try {
            const confirmRes = await Swal.fire({
                icon: 'question',
                title: 'Ubah Status?',
                text: `Set status menjadi "${newStatus}" untuk ID ${id}?`,
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal'
            });
            if (!confirmRes.isConfirmed) return;
            // Prefer BaseManager postJson agar otomatis inject CSRF + Authorization
            let json;
            try {
                if (typeof this.postJson === 'function') {
                    json = await this.postJson(this.api.update, { id, status_publikasi: newStatus });
                } else {
                    // Fallback manual fetch + CSRF meta token
                    const csrf = (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')) || '';
                    const res = await fetch(this.api.update, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
                        body: JSON.stringify({ id, status_publikasi: newStatus, csrf_token: csrf })
                    });
                    json = await res.json().catch(()=>({ success:false, message:'Format respons tidak valid'}));
                    if (!res.ok) throw new Error(json.message || 'Gagal mengubah status');
                }
            } catch(fetchErr){
                throw new Error(fetchErr?.message || 'Gagal mengubah status (network/CSRF)');
            }
            if (!json || json.success === false) {
                throw new Error((json && json.message) || 'Gagal mengubah status');
            }

            // Update in-memory collection
            const idx = this.currentDocumentations.findIndex(d => String(d.id) === String(id));
            if (idx !== -1) {
                this.currentDocumentations[idx].status_publikasi = newStatus;
            }

            // Inline DOM update (no full table reload)
            const row = document.querySelector(`tr[data-row-id="${id}"]`);
            if (row) {
                // Badge
                const badge = row.querySelector('[data-role="status-badge"]');
                if (badge) {
                    const txt = newStatus === 'aktif' ? 'Aktif' : (newStatus === 'nonaktif' ? 'Nonaktif' : 'Draft');
                    const cls = newStatus === 'aktif'
                        ? 'bg-green-100 text-green-700'
                        : (newStatus === 'draft' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-600');
                    // Replace classes after the rounded/text-xs base
                    const base = 'inline-flex items-center px-2 py-1 rounded text-xs ';
                    badge.className = base + cls;
                    badge.innerHTML = `<i class="fas fa-circle mr-1 text-[8px]"></i>${txt}`;
                }

                // Toggle button container
                const togg = row.querySelector('[data-role="status-toggle"]');
                if (togg) {
                    const idStr = String(id);
                    const draftBtn = `<button class="text-gray-500 hover:text-gray-700" title="Set Draft" data-action="status-draft" data-id="${idStr}"><i class="fas fa-file-pen"></i></button>`;
                    const activeBtn = `<button class=\"text-green-600 hover:text-green-800\" title=\"Set Aktif\" data-action=\"status-aktif\" data-id=\"${idStr}\"><i class=\"fas fa-check-circle\"></i></button>`;
                    const nonaktifBtn = `<button class=\"text-red-600 hover:text-red-800\" title=\"Set Nonaktif\" data-action=\"status-nonaktif\" data-id=\"${idStr}\"><i class=\"fas fa-ban\"></i></button>`;
                    togg.innerHTML = draftBtn + (newStatus === 'aktif' ? nonaktifBtn : activeBtn);
                }
            }

            if (window.ToastManager?.success) ToastManager.success(`Status berhasil diubah ke ${newStatus}`);
            // Refresh only stats
            this.loadStatsFromApi();
        } catch (err) {
            console.error('updateStatus error', err);
            if (window.ToastManager?.error) ToastManager.error(String(err.message || err));
            else Swal.fire({ icon: 'error', title: 'Gagal', text: String(err.message || err) });
        }
    }

    // V2: aligned with simple modal flow using uploadedFiles/mediaFiles
    validateAndGetFormDataV2() {
        const title = document.getElementById('docTitle').value.trim();
        const category = document.getElementById('docCategory').value;
        const programDonasiId = /** @type {HTMLSelectElement} */(document.getElementById('docProgramDonasi'))?.value || '';
        const location = document.getElementById('docLocation').value.trim();
        const eventDate = document.getElementById('docDate').value;
        const description = document.getElementById('docDescription').value.trim();
        const donationRaw = document.getElementById('docDonation').value || '';
        const donation = (() => { const s = String(donationRaw).replace(/\./g, '').replace(/\D/g, ''); const n = parseInt(s || '0', 10); return Number.isFinite(n) ? n : 0; })();
        const beneficiaries = parseInt(document.getElementById('docBeneficiaries').value) || 0;
        const status = document.getElementById('docStatus').value;
        const showOnHome = document.getElementById('docShowOnHome').checked;

        if (!title) { Swal.showValidationMessage('Judul dokumentasi harus diisi'); return false; }
        if (!category) { Swal.showValidationMessage('Kategori harus dipilih'); return false; }
        if (!location) { Swal.showValidationMessage('Lokasi harus diisi'); return false; }
        if (!eventDate) { Swal.showValidationMessage('Tanggal kegiatan harus diisi'); return false; }

        // prefer pendingFiles from enhanced modal if available
        const mediaFiles = Array.isArray(this.pendingFiles) && this.pendingFiles.length > 0
            ? this.pendingFiles.map(f => ({ file: f, name: f.name, type: f.type && f.type.startsWith('video/') ? 'video' : 'image' }))
            : this.uploadedFiles;

        return {
            title,
            category,
            programDonasiId,
            location,
            eventDate,
            description,
            donation,
            beneficiaries,
            status,
            showOnHome,
            mediaFiles
        };
    }

    clearFilters() {
        // Reset internal state
        this.currentFilters = { search: '', category: '', status: '', featured: '' };
        this.currentPage = 1;
        // Reset UI controls if present
        const ids = ['searchDocumentation','filterCategory','filterStatus','filterFeatured'];
        ids.forEach(id => { const el = document.getElementById(id); if (el) {
            if (el.tagName === 'SELECT') el.value = '';
            else if (el.tagName === 'INPUT') el.value = '';
        }});
        // Reload
        this.loadStatsFromApi();
        this.loadDocumentations();
    }

    /**
     * Load categories for filters and modal
     */
    async loadCategories() {
        try {
            const url = this.api.kategori;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Gagal memuat kategori');
            this.categories = json.data || [];

            // Populate filter select
            const filterSel = /** @type {HTMLSelectElement} */(document.getElementById('filterCategory'));
            if (filterSel) {
                const current = filterSel.value;
                filterSel.innerHTML = '<option value="">Semua Kategori</option>' + this.categories.map(c => `<option value="${c.id}">${c.nama_kategori}</option>`).join('');
                if (current) filterSel.value = current;
            }
        } catch (e) {
            console.warn('⚠️ loadCategories warning:', e.message);
            this.categories = [];
        }
    }

    getAppRoot() {
        if (this._appRoot) return this._appRoot;
        try {
            let pathname = String(window.location.pathname || '/').replace(/\\/g, '/');
            // Jika berada di area admin "/set/...", base app adalah bagian sebelum "/set/"
            const idxSet = pathname.indexOf('/set/');
            if (idxSet >= 0) {
                const base = pathname.substring(0, idxSet);
                // Jika base kosong, artinya app di root ("/")
                this._appRoot = base || '';
            } else {
                const parts = pathname.split('/').filter(Boolean);
                // Jika di-subfolder, ambil segmen pertama sebagai root app, jika tidak kosong pakai '' (root)
                this._appRoot = parts.length ? ('/' + parts[0]) : '';
            }
        } catch { this._appRoot = ''; }
        return this._appRoot;
    }

    toAbsoluteMediaUrl(rel) {
        if (!rel) return '';
        let p = String(rel).replace(/\\\\/g, '/');
        // Biarkan URL absolut atau data URI apa adanya
        if (/^(https?:)?\/\//i.test(p) || /^data:/i.test(p)) return p;
        // Normalisasi path relatif
        p = p.replace(/^\.<\//, '').replace(/^\/+/, '');
        // Jika bukan mengarah ke assets/, anggap itu nama file di uploads/dokumentasi
        if (!/^assets\//.test(p)) {
            p = `assets/uploads/dokumentasi/${p}`;
        }
        const root = this.getAppRoot();
        // Jika root kosong => app di root, kembalikan "/assets/..."
        const url = `${root ? root : ''}/${p}`.replace(/\/+/g, '/');
        return url;
    }

    /**
     * Sinkronkan kategori dengan program terpilih dan disable select kategori.
     * Jika program dikosongkan, enable kembali kategori.
     * @param {string|number} programId
     */
    _applyCategoryLockFromProgram(programId) {
        try {
            const catSelect = /** @type {HTMLSelectElement} */(document.getElementById('docCategory'));
            if (!catSelect) return;
            const pid = String(programId || '').trim();
            if (!pid) {
                // Tidak ada program => user bebas memilih kategori
                catSelect.disabled = false;
                return;
            }

            const list = Array.isArray(this._programList) ? this._programList : [];
            const found = list.find(p => String(p.id) === pid);
            // Backend mungkin mengembalikan kategori sebagai kategori_id atau kategoriId
            const kId = found ? (found.kategori_id ?? found.kategoriId) : null;
            if (kId != null && kId !== '') {
                catSelect.value = String(kId);
                catSelect.disabled = true;
            } else {
                // Jika program tidak memiliki kategori, jangan kunci
                catSelect.disabled = false;
            }
        } catch (e) {
            console.warn('applyCategoryLock warn:', e?.message || e);
        }
    }

    // V2: save that maps V2 validator output and uploads via 'media'
    async saveDocumentationV2(data, editId = null) {
        console.log('💾 Saving documentation (API):', data);

        const isEdit = editId !== null;
        Swal.fire({ title: 'Menyimpan Dokumentasi...', text: 'Sedang memproses data dan media...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const payload = {
                ...(isEdit ? { id: editId } : {}),
                judul: data.title,
                kategori_id: data.category ? parseInt(data.category, 10) : null,
                program_donasi_id: data.programDonasiId ? parseInt(data.programDonasiId, 10) : null,
                lokasi_kegiatan: data.location,
                tanggal_kegiatan: data.eventDate,
                deskripsi: data.description,
                donasi_disalurkan: (data.donation !== undefined && data.donation !== null && data.donation !== '') ? Number(data.donation) : null,
                penerima_donasi: (data.beneficiaries !== undefined && data.beneficiaries !== null && data.beneficiaries !== '') ? parseInt(data.beneficiaries, 10) : null,
                status_publikasi: data.status,
                tampil_beranda: data.showOnHome ? 1 : 0
            };
            try { console.log('🧾 Payload JSON:', JSON.stringify(payload, null, 2)); } catch {}

            // Pre-check featured (tampil_beranda) quota to avoid backend 400
            if (payload.tampil_beranda === 1) {
                const wasFeatured = isEdit && this._editingDoc && Number(this._editingDoc.tampil_beranda) === 1;
                if (!wasFeatured) {
                    try {
                        const quotaOk = await this._checkFeaturedQuotaBeforeSave();
                        if (!quotaOk) {
                            // Auto-downgrade to non-featured and inform user
                            payload.tampil_beranda = 0;
                            if (typeof Swal !== 'undefined') {
                                await Swal.fire({
                                    icon: 'warning',
                                    title: 'Kuota Beranda Terpenuhi',
                                    text: 'Maksimal 4 dokumentasi dapat tampil di beranda. Item ini akan disimpan tanpa ditampilkan di beranda.',
                                    confirmButtonText: 'Mengerti'
                                });
                            }
                        }
                    } catch (e) {
                        console.warn('Featured pre-check failed:', e?.message);
                    }
                }
            }

            let json = null; let res = null; let downgraded = false;
            try {
                res = await fetch(this.api.update, {
                    method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload)
                });
                json = await res.json().catch(() => null);
                if (!res.ok || !json || json.success === false) throw new Error(json?.message || `Gagal menyimpan dokumentasi (HTTP ${res?.status})`);
            } catch (e) {
                const msg = String(e?.message || '').toLowerCase();
                // Detect any max N quota message from backend, previously "Maksimal 3", now "Maksimal 4"
                const quotaHit = /(maksimal|max)\s*\d+|quota|kuota/i.test(msg);
                if (payload.tampil_beranda === 1 && quotaHit) {
                    // Retry once with tampil_beranda=0 and inform the user afterward
                    payload.tampil_beranda = 0;
                    downgraded = true;
                    res = await fetch(this.api.update, {
                        method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(payload)
                    });
                    json = await res.json().catch(() => null);
                    if (!res.ok || !json || json.success === false) {
                        if (json) console.error('🧩 saveDocumentationV2 DEBUG (retry):', json);
                        throw new Error(json?.message || `Gagal menyimpan dokumentasi (HTTP ${res.status})`);
                    }
                } else {
                    if (json) console.error('🧩 saveDocumentationV2 DEBUG:', json);
                    throw e;
                }
            }

            const dokumentasiId = isEdit ? editId : (json.data?.id || json.id || json.dokumentasi_id);
            if (!dokumentasiId) {
                console.error('❌ Tidak ada ID dokumentasi dalam respons; upload tidak dapat dilanjutkan.');
                console.error('🔍 Response JSON:', json);
                throw new Error('ID dokumentasi tidak ditemukan dalam respons server');
            }

            // Check for files to upload - handle both new docs and edits
            const filesToUpload = (data.mediaFiles || []).filter(f => !!f.file && f.file instanceof File);
            let tempUploadedFiles = []; // Store temporary uploaded files for new docs

            console.debug('📁 Files to upload:', filesToUpload.length, filesToUpload.map(f => ({ name: f.file?.name, size: f.file?.size })));

            // For new documentation, upload files as temporary first (only if files exist)
            if (!isEdit && filesToUpload.length > 0) {
                console.debug('⬆️ Uploading files temporarily for new documentation...');
                for (const fileObj of filesToUpload) {
                    try {
                        if (!fileObj.file || !(fileObj.file instanceof File)) {
                            console.warn('⚠️ Skipping invalid file object:', fileObj);
                            continue;
                        }

                        const form = new FormData();
                        // Don't send dokumentasi_id for temporary uploads
                        form.append('media', fileObj.file, fileObj.name || fileObj.file.name);
                        if (fileObj.type) form.append('tipe', fileObj.type);

                        console.debug('⬆️ Temporary upload:', {
                            name: fileObj.name || fileObj.file.name,
                            type: fileObj.type,
                            size: fileObj.file.size
                        });

                        const upJson = await this.postForm(this.api.mediaUpload, form).catch((err) => {
                            console.error('❌ postForm catch error:', err);
                            return { success: false, message: err.message || 'Network error', error: err };
                        });
                        console.debug('🧾 Temporary upload response:', upJson);

                        if (upJson && upJson.success && upJson.data && upJson.data.uploaded) {
                            tempUploadedFiles.push(...upJson.data.uploaded);
                        } else {
                            const errorMsg = upJson.message || upJson.error || 'Unknown error';
                            console.error('❌ Temporary upload failed:', errorMsg);
                            console.error('❌ Full response:', upJson);

                            // Show detailed error to user
                            if (upJson.debug) {
                                console.error('❌ Debug info:', upJson.debug);
                                const debugInfo = upJson.debug;
                                if (debugInfo.post_max_size || debugInfo.upload_max_filesize) {
                                    const msg = `Upload gagal - kemungkinan file terlalu besar. Limit server: post_max_size=${debugInfo.post_max_size}, upload_max_filesize=${debugInfo.upload_max_filesize}`;
                                    this.notifyInModal(msg, 'error');
                                }
                            }
                        }
                    } catch (e) {
                        console.error('❌ Temporary upload error:', e.message);
                    }
                }
            } else if (!isEdit) {
                console.debug('📝 No files to upload for new documentation - proceeding without media');
            }

            // On edit: only delete media explicitly marked by the user
            if (isEdit && Array.isArray(this.markedForDeletion) && this.markedForDeletion.length > 0) {
                console.debug('🗑️ Deleting media IDs:', this.markedForDeletion);
                for (const id of this.markedForDeletion) {
                    try {
                        let delRes = await fetch(this.api.mediaDelete, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ id })
                        });
                        let delJson = await delRes.json().catch(() => ({}));
                        console.debug('🧾 Delete response(JSON) for', id, ':', delRes.status, delJson);
                        if (!delRes.ok || delJson.success === false) {
                            // Fallback: form-urlencoded
                            const body = new URLSearchParams({ id: String(id) });
                            delRes = await fetch(this.api.mediaDelete, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8', 'Accept': 'application/json' },
                                body: body.toString()
                            });
                            delJson = await delRes.json().catch(() => ({}));
                            console.debug('🧾 Delete response(FORM) for', id, ':', delRes.status, delJson);
                            if (!delRes.ok || delJson.success === false) {
                                console.warn('⚠️ Gagal menghapus media:', id, delJson.message || delRes.status);
                                if (window.ToastManager?.warning) ToastManager.warning(`Gagal hapus media #${id}`);
                            } else {
                                if (window.ToastManager?.success) ToastManager.success(`Media #${id} dihapus`);
                            }
                        } else {
                            if (window.ToastManager?.success) ToastManager.success(`Media #${id} dihapus`);
                        }
                    } catch (e) {
                        console.warn('⚠️ Error hapus media:', id, e.message);
                        if (window.ToastManager?.warning) ToastManager.warning(`Error hapus media #${id}`);
                    }
                }
                if (window.ToastManager?.info) { ToastManager.info(`Menghapus ${this.markedForDeletion.length} media lama`); }
                this.markedForDeletion = [];
            }
            else if (isEdit) {
                console.debug('🗑️ No media to delete or dokumentasiId missing; skipping delete step. markedForDeletion=', this.markedForDeletion, 'dokId=', dokumentasiId);
            }

            // For new documentation, link temporary files to documentation
            if (!isEdit && tempUploadedFiles.length > 0) {
                console.debug('🔗 Linking temporary files to documentation ID:', dokumentasiId);
                try {
                    const linkRes = await fetch(this.api.mediaLink, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({
                            dokumentasi_id: dokumentasiId,
                            media_files: tempUploadedFiles
                        })
                    });
                    const linkJson = await linkRes.json();
                    console.debug('🧾 Link response:', linkJson);

                    if (!linkJson.success) {
                        console.error('❌ Failed to link media files:', linkJson.message);
                        throw new Error(`Gagal menghubungkan file media: ${linkJson.message}`);
                    }
                } catch (e) {
                    console.error('❌ Media linking error:', e.message);
                    throw e;
                }
            }

            // For edit: upload new files directly with dokumentasi_id
            if (isEdit && filesToUpload.length > 0) {
                for (const fileObj of filesToUpload) {
                    try {
                        const form = new FormData();
                        form.append('dokumentasi_id', String(dokumentasiId));
                        form.append('media', fileObj.file, fileObj.name || fileObj.file.name);
                        if (fileObj.type) form.append('tipe', fileObj.type);
                        console.debug('⬆️ Uploading media for edit:', {
                            dokumentasi_id: dokumentasiId,
                            name: fileObj.name || fileObj.file.name,
                            type: fileObj.type,
                            size: fileObj.file.size
                        });
                        const upJson = await this.postForm(this.api.mediaUpload, form).catch(() => ({}));
                        console.debug('🧾 Upload response:', upJson);
                        if (upJson && upJson.success === false) {
                            console.error('❌ Upload media gagal:', upJson.message || fileObj.name);
                            throw new Error(`Upload gagal: ${upJson.message || 'Unknown error'}`);
                        }
                    } catch (e) {
                        console.error('❌ Upload media error:', e.message);
                        throw e;
                    }
                }
            }

            // Add delay to ensure database commit before refresh
            await new Promise(resolve => setTimeout(resolve, 500));
            await this.loadStatsFromApi();
            await this.loadDocumentations();
            Swal.close();
            await Swal.fire({ icon: 'success', title: isEdit ? 'Dokumentasi Berhasil Diperbarui!' : 'Dokumentasi Berhasil Ditambahkan!', text: `"${data.title}" berhasil disimpan`, confirmButtonText: 'OK', confirmButtonColor: '#059669' });
            if (downgraded) {
                await Swal.fire({ icon: 'info', title: 'Tersimpan, Tidak Tampil di Beranda', text: 'Karena yang tampil di beranda sudah 4, item ini otomatis tidak ditampilkan di beranda.', confirmButtonText: 'Mengerti' });
            }
        } catch (error) {
            console.error('❌ Gagal menyimpan dokumentasi (V2):', error);
            Swal.close();
            await Swal.fire({ icon: 'error', title: 'Gagal Menyimpan', text: error.message || 'Terjadi kesalahan saat menyimpan dokumentasi', confirmButtonText: 'Tutup', confirmButtonColor: '#dc2626' });
        }
    }

    /**
     * Initialize documentation system
     */
    async initialize() {
        try {
            console.log('🚀 Enhanced DokumentasiManager initializing...');

            // Find table
            const tableBody = document.querySelector('#documentationTableBody');
            console.log('🔍 Table body found:', !!tableBody);

            // Setup event handlers
            this.setupEventHandlers();

            // Setup filters
            this.setupFilters();

            // Load categories first (for filters and modal)
            await this.loadCategories();

            // Initial load from API
            this.bindRowsPerPage();
            await this.loadStatsFromApi();
            await this.loadDocumentations();

            console.log('✅ Enhanced DokumentasiManager initialized successfully');

        } catch (error) {
            console.error('❌ Failed to initialize Enhanced DokumentasiManager:', error);
        }
    }

    /**
     * Setup event handlers
     */
    setupEventHandlers() {
        console.log('🔧 Setting up event handlers...');

        // Add documentation button
    // Add button now navigates to dedicated create page; modal path removed.

        // Refresh button
        const refreshBtn = document.getElementById('refreshBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                console.log('🔄 Refresh button clicked!');
                this.loadStatsFromApi();
                this.loadDocumentations();
            });
            console.log('✅ Refresh button event listener attached');
        }
    }

    /**
     * Setup filter system
     */
    setupFilters() {
        console.log('🔍 Setting up filters...');

        // Search input with debounce
        const searchInput = document.getElementById('searchDocumentation');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.currentFilters.search = e.target.value.trim();
                    this.currentPage = 1;
                    this.loadStatsFromApi();
                    this.loadDocumentations();
                }, 300);
            });
        }

        // Category filter (populated by loadCategories)
        const categoryFilter = document.getElementById('filterCategory');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', (e) => {
                this.currentFilters.category = e.target.value; // kategori_id or ''
                this.currentPage = 1;
                this.loadStatsFromApi();
                this.loadDocumentations();
            });
        }

        // Status filter
        const statusFilter = document.getElementById('filterStatus');
        if (statusFilter) {
            statusFilter.addEventListener('change', (e) => {
                // Map UI values (ID/EN) to backend expected values
                const raw = String(e.target.value || '').toLowerCase();
                const map = {
                    // Indonesian labels
                    'draft': 'draft',
                    'aktif': 'aktif',
                    'nonaktif': 'nonaktif',
                    // English/legacy
                    'published': 'aktif',
                    'active': 'aktif',
                    'archived': 'nonaktif'
                };
                this.currentFilters.status = map[raw] || raw;
                this.currentPage = 1;
                this.loadStatsFromApi();
                this.loadDocumentations();
            });
        }

        // Featured filter (tampil_beranda: 1=Unggulan, 0=Biasa)
        const featuredFilter = document.getElementById('filterFeatured');
        if (featuredFilter) {
            featuredFilter.addEventListener('change', (e) => {
                const vRaw = String(e.target.value || '').toLowerCase();
                let mapped = '';
                if (vRaw === '') { mapped = ''; }
                else if (vRaw === 'unggulan' || vRaw === 'featured' || vRaw === '1') { mapped = 1; }
                else if (vRaw === 'biasa' || vRaw === 'regular' || vRaw === '0') { mapped = 0; }
                else if (vRaw === 'ya' || vRaw === 'true') { mapped = 1; }
                else if (vRaw === 'tidak' || vRaw === 'false') { mapped = 0; }
                this.currentFilters.featured = mapped;
                this.currentPage = 1;
                this.loadStatsFromApi();
                this.loadDocumentations();
            });
        }

        // Clear filters button
        const clearBtn = document.getElementById('clearFiltersBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                this.clearFilters();
                this.currentPage = 1;
                this.loadStatsFromApi();
                this.loadDocumentations();
            });
        }

        console.log('✅ Filters setup completed');
    }

    /**
     * Bind rows-per-page selector
     */
    bindRowsPerPage() {
        const rowsSelect = document.getElementById('rowsPerPage');
        if (rowsSelect) {
            rowsSelect.value = String(this.perPage);
            rowsSelect.addEventListener('change', (e) => {
                const val = parseInt(e.target.value, 10);
                this.perPage = isNaN(val) ? 10 : val;
                this.currentPage = 1;
                this.loadDocumentations();
            });
        }
    }

    /**
     * Public alias to keep compatibility with legacy calls
     */
    async loadDocumentations() {
        return this.loadDocumentationsFromApi();
    }

    /**
     * Fetch dokumentasi list from API with current filters & pagination
     */
    async loadDocumentationsFromApi() {
        try {
            const params = new URLSearchParams();
            params.set('page', String(this.currentPage));
            params.set('limit', String(this.perPage));
            if (this.currentFilters.search) params.set('search', this.currentFilters.search);
            if (this.currentFilters.category) params.set('kategori', this.currentFilters.category); // kategori_id
            if (this.currentFilters.status) params.set('status', this.currentFilters.status);
            if (this.currentFilters.featured !== '' && this.currentFilters.featured !== undefined) params.set('featured', String(this.currentFilters.featured));

            const url = `${this.api.list}?${params.toString()}`;
            console.log('🔗 Fetching dokumentasi list:', url);

            this.toggleLoading(true);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!json.success) {
                throw new Error(json.message || 'Gagal memuat data');
            }

            const data = json.data || [];
            const pagination = json.pagination || {};
            this.currentDocumentations = data;
            this.currentPage = pagination.current_page || 1;
            this.perPage = pagination.per_page || this.perPage;
            // Kompatibel dengan dua skema: {total_records,total_pages} dan {total,last_page}
            this.totalRecords = (typeof pagination.total_records !== 'undefined') ? pagination.total_records : (pagination.total ?? data.length);
            this.totalPages = (typeof pagination.total_pages !== 'undefined') ? pagination.total_pages : (pagination.last_page ?? 1);

            this.renderTable(data);
            this.updateInfoText();
            this.renderPagination();

        } catch (err) {
            console.error('❌ loadDocumentationsFromApi error:', err);
            this.renderEmptyState(err?.message || 'Gagal memuat data dokumentasi');
        } finally {
            this.toggleLoading(false);
        }
    }

    /**
     * Fetch statistics for cards
     */
    async loadStatsFromApi() {
        try {
            const params = new URLSearchParams();
            if (this.currentFilters.search) params.set('search', this.currentFilters.search);
            if (this.currentFilters.category) params.set('kategori', this.currentFilters.category);
            if (this.currentFilters.status) params.set('status', this.currentFilters.status);
            if (this.currentFilters.featured !== '' && this.currentFilters.featured !== undefined) params.set('featured', String(this.currentFilters.featured));

            const url = `${this.api.stats}?${params.toString()}`;
            console.log('🔗 Fetching dokumentasi stats:', url);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!json.success) return;

            const s = json.data || {};
            // Update cards if elements exist (align with view IDs)
            this.setTextIfExists('#totalDocumentationCount', this.formatNumber(s.total_documentations || 0));
            this.setTextIfExists('#publishedCount', this.formatNumber(s.published_count || 0));
            this.setTextIfExists('#totalBeneficiaries', this.formatNumber(s.total_beneficiaries || 0));
            this.setTextIfExists('#totalMedia', this.formatNumber(s.total_media || 0));
            this.setTextIfExists('#totalAmount', this.formatCurrencyID(s.total_funds || 0));
        } catch (e) {
            console.warn('⚠️ loadStatsFromApi warning:', e.message);
        }
    }

    setTextIfExists(selector, text) {
        const el = document.querySelector(selector);
        if (el) el.textContent = text;
    }

    formatNumber(n) {
        try { return new Intl.NumberFormat('id-ID').format(n ?? 0); } catch { return String(n ?? 0); }
    }

    formatCurrencyID(n) {
        try { return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n ?? 0); } catch { return `Rp ${this.formatNumber(n ?? 0)}`; }
    }

    // Alias: beberapa bagian kode memakai formatCurrency(...)
    formatCurrency(n) {
        try {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n ?? 0);
        } catch {
            return `Rp ${this.formatNumber(n ?? 0)}`;
        }
    }

    /**
     * Render dokumentasi table rows
     */
    renderTable(items) {
        const tbody = document.getElementById('documentationTableBody');
        if (!tbody) return;
        if (!items || items.length === 0) {
            this.renderEmptyState('Tidak ada data dokumentasi');
            return;
        }
        // Ensure up to 3 featured items appear first only on first page
        if (this.currentPage === 1) {
            try {
                const featured = items.filter(it => Number(it.tampil_beranda || 0) === 1);
                const nonFeatured = items.filter(it => Number(it.tampil_beranda || 0) !== 1);
                const top = featured.slice(0, 4);
                const rest = [...featured.slice(4), ...nonFeatured];
                const ordered = [...top, ...rest];
                tbody.innerHTML = ordered.map((item) => this.tableRowTemplate(item)).join('');
            } catch {
                tbody.innerHTML = items.map((item) => this.tableRowTemplate(item)).join('');
            }
        } else {
            tbody.innerHTML = items.map((item) => this.tableRowTemplate(item)).join('');
        }
        this.bindRowActions();
        // As a safeguard, enforce DOM order too (only on first page)
        if (this.currentPage === 1) this._ensureFeaturedTopThreeDom();
    }

    /**
     * Template for a table row (basic fields mapped to DB columns)
     */
    tableRowTemplate(item) {
        const tanggal = item.tanggal_kegiatan || item.tanggal_dibuat;
        const rawStatus = (item.status_publikasi || item.status || 'draft');
        const statusTxt = rawStatus === 'aktif' ? 'Aktif' : rawStatus === 'nonaktif' ? 'Nonaktif' : 'Draft';
        const statusBadgeClass = statusTxt === 'Aktif' ? 'bg-green-100 text-green-700' : statusTxt === 'Draft' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-600';
        // Capitalize helpers
        const capFirst = (s) => {
            if (!s || typeof s !== 'string') return s || '-';
            return s.charAt(0).toUpperCase() + s.slice(1);
        };
        const penerimaNum = Number(item.penerima_donasi || 0);
        const danaNum = Number(item.donasi_disalurkan || 0);
        const tipeDerived = (penerimaNum > 0 && danaNum > 0) ? 'Penyaluran' : 'Umum';
        const penerima = (item.penerima_donasi && Number(item.penerima_donasi) > 0) ? this.formatNumber(item.penerima_donasi) : '-';
        const dana = (item.donasi_disalurkan && Number(item.donasi_disalurkan) > 0) ? this.formatCurrencyID(item.donasi_disalurkan) : '-';
        const photos = Number(item.photos_count || 0);
    // Videos deprecated (YouTube embed via youtube_url); keep 0 for backward compatibility
    const videos = 0;
        const featured = Number(item.tampil_beranda || 0) === 1;
        const homeIcon = featured ? 'fa-home' : 'fa-home';
        const homeColor = featured ? 'text-green-600' : 'text-gray-400';
        const dateOnly = this.formatDateOnly(tanggal);
        const isActiveNow = String(rawStatus).toLowerCase() === 'aktif';
        return `
            <tr class="hover:bg-gray-50" data-row-id="${item.id}" data-featured="${featured ? '1' : '0'}">
                <td class="px-4 py-3">
                    <div class="flex items-center">
                        <div class="h-9 w-9 rounded-lg bg-blue-100 flex items-center justify-center mr-3">
                            <i class="fas fa-file-alt text-blue-600"></i>
                        </div>
                        <div>
                            <div class="text-sm font-medium text-gray-900 line-clamp-1">${item.judul || '-'}</div>
                            <div class="text-xs text-gray-500">ID: ${item.id}</div>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                    <div class="text-sm text-gray-900">${capFirst(item.nama_kategori || '-')}</div>
                    <div class="text-xs text-gray-500">Tipe: ${tipeDerived}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                    <div class="text-sm text-gray-900">${item.lokasi_kegiatan || '-'}</div>
                    <div class="text-xs text-gray-500">${dateOnly}</div>
                </td>
                <td class="px-4 py-3 text-gray-700">
                    <div class="text-sm">Penerima: <span class="font-medium">${penerima}</span></div>
                    <div class="text-xs text-gray-500">Dana: ${dana}</div>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center px-2 py-1 rounded text-xs ${statusBadgeClass}" data-role="status-badge"><i class="fas fa-circle mr-1 text-[8px]"></i>${statusTxt}</span>
                </td>
                <td class="px-4 py-3 text-gray-700">
                    <div class="flex items-center space-x-3">
                        <span title="Foto" class="inline-flex items-center text-blue-600"><i class="fas fa-image mr-1"></i>${photos}</span>
                        <span title="Video" class="inline-flex items-center text-purple-600"><i class="fas fa-video mr-1"></i>${videos}</span>
                    </div>
                </td>
                <td class="px-4 py-3">
                    <div class="flex justify-end space-x-2 text-sm">
                        <button class="${homeColor} hover:text-green-700" title="Tampil di beranda" data-action="feature" data-id="${item.id}" data-featured="${featured ? 1 : 0}"><i class="fas ${homeIcon}"></i></button>
                        <a class="text-blue-600 hover:text-blue-800" title="Lihat" href="${this.BASE}set/dokumentasi/detail/${item.id}"><i class="fas fa-eye"></i></a>
                        <a class="text-yellow-600 hover:text-yellow-800" title="Edit" href="${this.BASE}set/dokumentasi/edit/${item.id}"><i class="fas fa-edit"></i></a>
                        <div class="inline-flex items-center gap-2" data-role="status-toggle">
                            <button class="text-gray-500 hover:text-gray-700" title="Set Draft" data-action="status-draft" data-id="${item.id}">
                                <i class="fas fa-file-pen"></i>
                            </button>
                            ${isActiveNow
                                ? `<button class=\"text-red-600 hover:text-red-800\" title=\"Set Nonaktif\" data-action=\"status-nonaktif\" data-id=\"${item.id}\"><i class=\"fas fa-ban\"></i></button>`
                                : `<button class=\"text-green-600 hover:text-green-800\" title=\"Set Aktif\" data-action=\"status-aktif\" data-id=\"${item.id}\"><i class=\"fas fa-check-circle\"></i></button>`}
                        </div>
                    </div>
                </td>
            </tr>
        `;
    }

    // Delegate row action buttons
    bindRowActions() {
        const tbody = document.getElementById('documentationTableBody');
        if (!tbody || this._rowHandlerBound) return;
        tbody.addEventListener('click', async (e) => {
            const btn = e.target.closest('button[data-action]');
            if (!btn) return;
            const id = btn.getAttribute('data-id');
            const action = btn.getAttribute('data-action');
            if (!id) return;
            // 'detail' and 'edit' modal actions deprecated; navigation now via <a> links.
            if (action === 'feature') {
                const current = Number(btn.getAttribute('data-featured')) === 1;
                await this.toggleFeatured(btn, parseInt(id, 10), !current);
            } else if (action === 'status-draft' || action === 'status-aktif' || action === 'status-nonaktif') {
                const map = { 'status-draft': 'draft', 'status-aktif': 'aktif', 'status-nonaktif': 'nonaktif' };
                await this.updateStatus(parseInt(id, 10), map[action]);
            }
        });
        this._rowHandlerBound = true;
    }

    // Toggle tampil_beranda only (home icon) with inline UI update (no full table reload)
    async toggleFeatured(btn, id, makeFeatured) {
        try {
            const confirmRes = await Swal.fire({
                icon: 'question',
                title: makeFeatured ? 'Tampilkan di Beranda?' : 'Hapus dari Beranda?',
                text: makeFeatured ? 'Item ini akan muncul di beranda (maksimal 4).\nLanjutkan?' : 'Item ini tidak lagi tampil di beranda. Lanjutkan?',
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal'
            });
            if (!confirmRes.isConfirmed) return;

            // Disable while processing
            btn.disabled = true;
            btn.classList.add('opacity-50', 'pointer-events-none');

            // Use BaseManager.postJson to include Authorization and CSRF automatically
            const json = await this.postJson(this.api.update, { id, tampil_beranda: makeFeatured ? 1 : 0 }, { expectedStatuses: [409] });
            const http409 = json && json.__httpStatus === 409;
            const limitReached = http409 || Boolean(json?.limit_reached);
            const msg = (json && json.message) ? String(json.message) : '';
            const quotaMsg = msg && /(maksimal|max)\s*4|quota|kuota/i.test(msg);
            if (limitReached || quotaMsg) {
                await Swal.fire({ icon: 'warning', title: 'Kuota Beranda Terpenuhi', text: msg || 'Maksimal 4 dokumentasi dapat tampil di beranda.', confirmButtonText: 'Mengerti' });
                return; // keep UI unchanged
            }
            if (!json || json.success === false) {
                await Swal.fire({ icon: 'error', title: 'Gagal', text: msg || 'Gagal memperbarui tampil beranda' });
                return;
            }

            // Success: update button UI only
            btn.setAttribute('data-featured', makeFeatured ? '1' : '0');
            const icon = btn.querySelector('i');
            if (icon) {
                // keep same icon, just color
                icon.classList.remove('text-gray-400', 'text-green-600', 'hover:text-green-700');
            }
            btn.classList.remove('text-gray-400');
            if (makeFeatured) {
                btn.classList.add('text-green-600');
                btn.classList.remove('text-gray-400');
            } else {
                btn.classList.remove('text-green-600');
                btn.classList.add('text-gray-400');
            }

            // Update row flag and reorder DOM to keep top-3 featured
            const row = document.querySelector(`tr[data-row-id="${id}"]`);
            if (row) row.setAttribute('data-featured', makeFeatured ? '1' : '0');
            if (this.currentPage === 1) this._ensureFeaturedTopThreeDom();

            if (typeof ToastManager !== 'undefined' && ToastManager && typeof ToastManager.success === 'function') {
                ToastManager.success(makeFeatured ? 'Ditandai tampil di beranda' : 'Dihapus dari beranda');
            }
            // Update stats but avoid full table refresh
            await this.loadStatsFromApi();
        } catch (e) {
            if (typeof ToastManager !== 'undefined' && ToastManager && typeof ToastManager.error === 'function') {
                ToastManager.error(e.message || 'Gagal memperbarui tampil beranda');
            } else {
                console.warn('toggleFeatured error:', e);
            }
        } finally {
            btn.disabled = false;
            btn.classList.remove('opacity-50', 'pointer-events-none');
        }
    }

    // Fetch detail data by ID from API
    async fetchDetail(id) {
        const url = `${this.api.detail}?id=${encodeURIComponent(id)}`;
        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'Gagal mengambil detail');
        return json.data;
    }

    // Show read-only detail modal with Swiper for media
    async showDetailModalFromApi(id) {
        try {
            const data = await this.fetchDetail(id);
            const media = Array.isArray(data.media) ? data.media.slice(0, 8) : [];
            const slides = media.map(m => {
                // Build relative path with robust fallback to nama (filename)
                let rel = m.file_path || m.url || '';
                if (!rel && m.nama) { rel = `assets/uploads/dokumentasi/${m.nama}`; }
                const src = this.toAbsoluteMediaUrl(rel);
                if ((m.tipe || '').toLowerCase() === 'video' || /\.(mp4|webm|mov|m4v)(\?|$)/i.test(src)) {
                    return `<div class="swiper-slide"><div class="w-full h-64 bg-black rounded-lg flex items-center justify-center overflow-hidden"><video src="${src}" controls preload="metadata" class="w-full h-full object-contain"></video></div></div>`;
                }
                return `<div class="swiper-slide"><div class="w-full h-64 bg-gray-100 rounded-lg flex items-center justify-center overflow-hidden"><img src="${src}" alt="media" class="w-full h-full object-contain"/></div></div>`;
            }).join('');

            const hasDana = data.donasi_disalurkan !== null && data.donasi_disalurkan !== undefined && Number(data.donasi_disalurkan) > 0;
            const hasPenerima = data.penerima_donasi !== null && data.penerima_donasi !== undefined && Number(data.penerima_donasi) > 0;

            const danaHtml = hasDana ? `<div><span class="text-gray-500">Donasi Disalurkan:</span> <span class="font-medium">${this.formatCurrency(data.donasi_disalurkan)}</span></div>` : '';
            const penerimaHtml = hasPenerima ? `<div><span class="text-gray-500">Penerima Donasi:</span> <span class="font-medium">${this.formatNumber(data.penerima_donasi)}</span></div>` : '';

            // Conditional pair for Donasi & Penerima
            const pairDanaPenerima = (() => {
                if (hasDana && hasPenerima) {
                    return `
                        <div>
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Donasi Disalurkan</div>
                            <div class="text-gray-800">${this.formatCurrency(data.donasi_disalurkan)}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Penerima Donasi</div>
                            <div class="text-gray-800">${this.formatNumber(data.penerima_donasi)}</div>
                        </div>`;
                }
                if (hasDana && !hasPenerima) {
                    return `
                        <div class="md:col-span-2">
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Donasi Disalurkan</div>
                            <div class="text-gray-800">${this.formatCurrency(data.donasi_disalurkan)}</div>
                        </div>`;
                }
                if (!hasDana && hasPenerima) {
                    return `
                        <div class="md:col-span-2">
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Penerima Donasi</div>
                            <div class="text-gray-800">${this.formatNumber(data.penerima_donasi)}</div>
                        </div>`;
                        }
                    // legacy showDetailModalFromApi removed
                return '';
            })();

            const tipeText = (data.tipe || '-').toString();
            const tipeUpper = tipeText.toUpperCase();

            const html = `
                <div class="space-y-5">
                    <div class="mediaSwiperDetail swiper">
                        <div class="swiper-wrapper">${slides || '<div class="text-gray-500">Tidak ada media</div>'}</div>
                        <div class="swiper-button-next"></div>
                        <div class="swiper-button-prev"></div>
                        <div class="swiper-pagination"></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-[0.925rem]">
                        <div class="md:col-span-2">
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Judul</div>
                            <div class="text-gray-900 font-semibold">${data.judul || '-'}</div>
                        </div>
                async showDetailModalFromApi(id) { return; }
                            <div class="text-gray-800">${data.nama_kategori || '-'}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Tipe</div>
                            <div class="text-gray-800">${tipeUpper}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Lokasi Kegiatan</div>
                            <div class="text-gray-800">${data.lokasi_kegiatan || '-'}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Tanggal Kegiatan</div>
                            <div class="text-gray-800">${this.formatDateOnly(data.tanggal_kegiatan)}</div>
                        </div>
                        ${pairDanaPenerima}
                        <div class="md:col-span-2">
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Tanggal Dibuat</div>
                            <div class="text-gray-800">${this.formatDateOnly(data.tanggal_dibuat)}</div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Deskripsi</div>
                            <div class="text-gray-800 leading-relaxed whitespace-pre-wrap">${(data.deskripsi || '-')}</div>
                        </div>
                    </div>
                </div>`;

            await Swal.fire({
                title: 'Detail Dokumentasi',
                html,
                width: '70rem',
                showConfirmButton: true,
                confirmButtonText: 'Tutup',
                willOpen: () => {
                    // init swiper after popup dom created
                    setTimeout(() => {
                        try {
                            if (this.viewSwiperInstance) this.viewSwiperInstance.destroy(true, true);
                            if (typeof Swiper !== 'undefined') {
                                this.viewSwiperInstance = new Swiper('.mediaSwiperDetail', {
                                    slidesPerView: 1,
                                    spaceBetween: 10,
                                    navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
                                    pagination: { el: '.swiper-pagination', clickable: true },
                                    breakpoints: { 768: { slidesPerView: 2 } },
                                    keyboard: { enabled: true, onlyInViewport: false }
                                });
                                // Keyboard fallback (document-level)
                                this._detailKeydownHandler = (e) => {
                                    if (!this.viewSwiperInstance) return;
                                    if (e.key === 'ArrowRight') { this.viewSwiperInstance.slideNext(); }
                                    if (e.key === 'ArrowLeft') { this.viewSwiperInstance.slidePrev(); }
                                };
                                document.addEventListener('keydown', this._detailKeydownHandler);
                            }
                        } catch (e) { console.warn('init detail swiper error:', e.message); }
                    }, 0);
                },
                willClose: () => {
                    if (this.viewSwiperInstance) this.viewSwiperInstance.destroy(true, true);
                    if (this._detailKeydownHandler) {
                        document.removeEventListener('keydown', this._detailKeydownHandler);
                        this._detailKeydownHandler = null;
                    }
                }
            });
        } catch (e) {
            await Swal.fire({ icon: 'error', title: 'Gagal', text: e.message || 'Gagal memuat detail' });
        }
    }

    formatDateOnly(input) {
        if (!input) return '-';
        try {
            const d = new Date(input);
            if (isNaN(d.getTime())) return String(input);
            const y = d.getFullYear();
            const m = String(d.getMonth()+1).padStart(2,'0');
            const da = String(d.getDate()).padStart(2,'0');
            return `${y}-${m}-${da}`;
        } catch { return String(input); }
    }

    // Build absolute URL for media with dynamic app root (no hardcoded base path)
    toAbsoluteMediaUrl(rel) {
        if (!rel) return '';
        let p = String(rel).replace(/\\\\/g, '/');
        // If already absolute (http/https) or data URI, return as-is
        if (/^(https?:)?\/\//i.test(p) || /^data:/i.test(p)) return p;
        // Normalize leading characters
        p = p.replace(/^\.\//, '').replace(/^\/+/, '');
        // If path already starts with assets/, keep it; otherwise assume filename and point to dokumentasi upload dir
        if (!/^assets\//.test(p)) {
            p = `assets/uploads/dokumentasi/${p}`;
        }
        const root = this.getAppRoot(); // e.g. '/bmtbinaummah' or '/'
        return `${root}/${p}`.replace(/\/+/g, '/');
    }

    // Simple number formatter for counts
    formatNumber(n) {
        const val = Number(n);
        if (!isFinite(val)) return String(n ?? '-');
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(val);
    }

    // (legacy duplicate methods removed)

    async toggleStatusApi(id) {
        try {
            const data = await this.fetchDetail(id);
            const current = data.status_publikasi || data.status || 'draft';
            const next = current === 'aktif' ? 'nonaktif' : 'aktif';
            const ok = await Swal.fire({
                icon: 'question',
                title: 'Ubah Status?',
                text: `Ubah status dari ${current} ke ${next}?`,
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Batal'
            });
            if (!ok.isConfirmed) return;
            const res = await fetch(this.api.update, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ id, status_publikasi: next })
            });
            const j = await res.json();
            if (!j.success) throw new Error(j.message || 'Gagal memperbarui status');
            await this.loadDocumentations();
            await this.loadStatsFromApi();
            await Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Status diperbarui' });
        } catch (e) {
            await Swal.fire({ icon: 'error', title: 'Gagal', text: e?.message || 'Tidak dapat mengubah status' });
        }
    }

    renderEmptyState(message = 'Tidak ada data') {
        const tbody = document.getElementById('documentationTableBody');
        if (!tbody) return;
        tbody.innerHTML = `
            <tr>
                <td class="px-4 py-6 text-center text-gray-500" colspan="8">${message}</td>
            </tr>
        `;
    }

    /**
     * Update info text: "Menampilkan X hingga Y dari Z data"
     */
    updateInfoText() {
        const start = this.totalRecords === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        const end = Math.min(this.currentPage * this.perPage, this.totalRecords);
        this.setTextIfExists('#showingStart', this.formatNumber(start));
        this.setTextIfExists('#showingEnd', this.formatNumber(end));
        this.setTextIfExists('#totalRecords', this.formatNumber(this.totalRecords));
    }

    /**
     * Render pagination buttons
     */
    renderPagination() {
        const container = document.getElementById('pagination');
        if (!container) return;
        container.innerHTML = '';
        if (this.totalPages <= 1) return;

        const mkBtn = (label, page, disabled = false, active = false) => {
            const btn = document.createElement('button');
            btn.textContent = label;
            btn.className = `px-3 py-1.5 rounded border text-sm ${active ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'} ${disabled ? 'opacity-50 cursor-not-allowed' : ''}`;
            if (!disabled && !active) {
                btn.addEventListener('click', () => {
                    this.currentPage = page;
                    this.loadDocumentations();
                });
            }
            return btn;
        };

        // Prev
        container.appendChild(mkBtn('Sebelumnya', Math.max(1, this.currentPage - 1), this.currentPage === 1));

        // Page numbers (compact)
        const maxButtons = 5;
        let start = Math.max(1, this.currentPage - Math.floor(maxButtons / 2));
        let end = Math.min(this.totalPages, start + maxButtons - 1);
        start = Math.max(1, end - maxButtons + 1);
        for (let p = start; p <= end; p++) {
            container.appendChild(mkBtn(String(p), p, false, p === this.currentPage));
        }

        // Next
        container.appendChild(mkBtn('Berikutnya', Math.min(this.totalPages, this.currentPage + 1), this.currentPage === this.totalPages));
    }

    /**
     * Simple loading toggler for the table area
     */
    toggleLoading(isLoading) {
        const tbody = document.getElementById('documentationTableBody');
        if (!tbody) return;
        if (isLoading) {
            tbody.innerHTML = `
                <tr>
                    <td class="px-4 py-6 text-center text-gray-500" colspan="8">Memuat data...</td>
                </tr>
            `;
        }
    }

    /**
     * Show enhanced modal with all features
     */
    async showEnhancedModal(documentation = null) { // deprecated modal path
        if (documentation && documentation.id) {
            window.location.href = `${this.BASE}set/dokumentasi/edit/${documentation.id}`;
        } else {
            window.location.href = `${this.BASE}set/dokumentasi/create`;
        }
    }
    /**
     * Initialize modal UI (counters, inputs, simple handlers)
     */
    initializeModalFeatures(doc = null) {
        // Counters
        const titleEl = document.getElementById('docTitle');
        const titleCounter = document.getElementById('titleCounter');
        if (titleEl && titleCounter) {
            const upd = () => { titleCounter.textContent = String(titleEl.value.length); };
            titleEl.addEventListener('input', upd); upd();
        }
        const descEl = document.getElementById('docDescription');
        const descCounter = document.getElementById('descCounter');
        if (descEl && descCounter) {
            const upd = () => { descCounter.textContent = String(descEl.value.length); };
            descEl.addEventListener('input', upd); upd();
        }

        // Populate categories
        const catSelect = /** @type {HTMLSelectElement} */(document.getElementById('docCategory'));
        if (catSelect && Array.isArray(this.categories)) {
            catSelect.innerHTML = '<option value="">Pilih Kategori</option>' + this.categories.map(c => `<option value="${c.id}">${c.nama_kategori}</option>`).join('');
            if (doc && doc.kategori_id) catSelect.value = String(doc.kategori_id);
        }

        // Populate Program Donasi (async from admin API)
        const progSelect = /** @type {HTMLSelectElement} */(document.getElementById('docProgramDonasi'));
        if (progSelect) {
            progSelect.innerHTML = '<option value="">Memuat...</option>';
            const url = `${this.api.programList}&limit=100&page=1&status=aktif`;
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(j => {
                    const list = Array.isArray(j?.data) ? j.data : [];
                    // Simpan untuk lookup kategori per program
                    this._programList = list;
                    const opts = ['<option value="">Pilih Program Donasi</option>'].concat(
                        list.map(p => `<option value="${p.id}">${p.judul?.toString().replace(/</g,'&lt;').replace(/>/g,'&gt;') || 'Tanpa Judul'}</option>`)
                    );
                    progSelect.innerHTML = opts.join('');
                    if (doc && doc.program_donasi_id != null) {
                        progSelect.value = String(doc.program_donasi_id);
                    }
                    // Terapkan sinkronisasi kategori saat modal dibuka (edit/baru)
                    this._applyCategoryLockFromProgram(progSelect.value);
                    // Pasang listener perubahan
                    progSelect.addEventListener('change', (e) => {
                        const val = /** @type {HTMLSelectElement} */(e.target).value;
                        this._applyCategoryLockFromProgram(val);
                    });
                })
                .catch(() => {
                    progSelect.innerHTML = '<option value="">(Gagal memuat program)</option>';
                });
        }

        // Media upload UI
        // Reset deletion flags on every modal open to avoid stale state
        this.markedForDeletion = Array.isArray(this.markedForDeletion) ? [] : [];
        this.pendingFiles = [];
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = /** @type {HTMLInputElement} */(document.getElementById('fileInput'));
        const currentList = document.getElementById('existingMediaList'); // gunakan area yang sama untuk add/edit

        const openPicker = () => fileInput && fileInput.click();
        if (uploadArea) {
            uploadArea.addEventListener('click', openPicker);
            ;['dragenter','dragover'].forEach(ev => uploadArea.addEventListener(ev, (e) => { e.preventDefault(); e.stopPropagation(); uploadArea.classList.add('border-blue-400'); }));
            ;['dragleave','drop'].forEach(ev => uploadArea.addEventListener(ev, (e) => { e.preventDefault(); e.stopPropagation(); uploadArea.classList.remove('border-blue-400'); }));
            uploadArea.addEventListener('drop', (e) => {
                const dt = /** @type {DragEvent} */(e).dataTransfer;
                const files = dt && dt.files ? Array.from(dt.files) : [];
                console.debug('📥 Drop files:', files.map(f => ({ name: f.name, size: f.size, type: f.type })));
                if (files.length) this.handleSelectedFiles(files);
            });
        }
        if (fileInput) {
            fileInput.addEventListener('change', (e) => {
                const fl = /** @type {HTMLInputElement} */(e.target).files;
                const arr = fl ? Array.from(fl) : [];
                console.debug('📤 File input change:', arr.map(f => ({ name: f.name, size: f.size, type: f.type })));
                if (arr.length) this.handleSelectedFiles(arr);
            });
        }

        // If editing and doc has media list, we could fetch detail and preview.
        // For now, previews focus on newly selected files. Existing media can be viewed via detail view elsewhere.

        // Helper: render unified "Media saat ini" (existing + pending)
        this.renderCurrentMedia = () => {
            if (!currentList) { console.error('❌ Preview container #existingMediaList tidak ditemukan di modal'); return; }
            currentList.className = 'flex flex-wrap gap-3';
            currentList.innerHTML = '';
            const makeThumb = (src, type, onDelete, label = '') => {
                const item = document.createElement('div');
                item.className = 'w-64';
                const mediaBox = document.createElement('div');
                mediaBox.className = 'relative w-64 h-40 rounded overflow-hidden border border-gray-300 bg-gray-100';
                if (type === 'video') {
                    mediaBox.innerHTML = '<video src="' + src + '" controls preload="metadata" class="w-full h-full object-contain bg-black"></video>';
                } else {
                    mediaBox.innerHTML = '<img src="' + src + '" class="w-full h-full object-contain bg-white" alt="media" />';
                }
                item.appendChild(mediaBox);
                const footer = document.createElement('div');
                footer.className = 'mt-2 flex items-center justify-between gap-2';
                const cap = document.createElement('div');
                cap.className = 'text-xs text-gray-700 truncate';
                cap.title = label || '';
                cap.textContent = label || '';
                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'px-2 py-1 text-xs rounded bg-red-600 hover:bg-red-700 text-white whitespace-nowrap';
                del.innerHTML = '<i class="fas fa-trash-alt mr-1"></i>Hapus';
                del.addEventListener('click', onDelete);
                footer.appendChild(cap);
                footer.appendChild(del);
                item.appendChild(footer);
                currentList.appendChild(item);
            };

            // Existing media (edit)
            if (Array.isArray(this.existingMedia) && this.existingMedia.length > 0) {
                console.debug('🧩 Render existing media:', this.existingMedia);
                this.existingMedia.forEach((m) => {
                    let rel = m.file_path || m.url || '';
                    if (!rel && m.nama) { rel = `assets/uploads/dokumentasi/${m.nama}`; }
                    const src = this.toAbsoluteMediaUrl(rel);
                    const label = m.nama ? m.nama : '';
                    makeThumb(src, m.tipe === 'video' ? 'video' : 'image', (e) => {
                        e.preventDefault(); e.stopPropagation();
                        // Langsung tandai untuk dihapus & hilangkan thumbnail sekarang
                        this.markedForDeletion = Array.isArray(this.markedForDeletion) ? this.markedForDeletion : [];
                        if (m.id == null) {
                            console.warn('⚠️ Media item has no id, cannot mark for deletion:', m);
                        } else if (!this.markedForDeletion.includes(m.id)) {
                            this.markedForDeletion.push(m.id);
                        }
                        console.debug('🗑️ Marked for deletion:', this.markedForDeletion);
                        this.existingMedia = (this.existingMedia || []).filter(x => x.id !== m.id);
                        this.renderCurrentMedia();
                        if (window.ToastManager?.success) { ToastManager.success('Media ditandai untuk dihapus'); }
                    }, label);
                });
            }

            // Pending files (additions)
            if (Array.isArray(this.pendingFiles) && this.pendingFiles.length > 0) {
                console.debug('🧩 Render pending files:', this.pendingFiles.map(f => ({ name: f.name, size: f.size, type: f.type })));
                this.pendingFiles.forEach((f, idx) => {
                    const isVid = f.type && f.type.startsWith('video/');
                    const url = URL.createObjectURL(f);
                    const label = `${f.name} - ${this.formatFileSize(f.size)}`;
                    makeThumb(url, isVid ? 'video' : 'image', (e) => {
                        e.preventDefault(); e.stopPropagation();
                        this.pendingFiles.splice(idx, 1);
                        this.renderCurrentMedia();
                    }, label);
                });
            }
        };

        this.handleSelectedFiles = (files) => {
            const maxTotal = this.maxFiles || 8;
            if (!Array.isArray(this.pendingFiles)) this.pendingFiles = [];
            if (!Array.isArray(this.existingMedia)) this.existingMedia = [];
            const existingCount = this.existingMedia.length;

            const allowed = [];
            const skipped = [];
            const IMAGE_MAX = 2 * 1024 * 1024; // 2MB
            const VIDEO_MAX = 10 * 1024 * 1024; // 10MB

            for (const f of files) {
                const currentPending = this.pendingFiles.length + allowed.length;
                if (existingCount + currentPending >= maxTotal) break;

                const type = String(f.type || '');
                const isImg = type.startsWith('image/');
                const isVid = type.startsWith('video/');
                if (!isImg && !isVid) {
                    skipped.push({ name: f.name, reason: 'Tipe file tidak didukung' });
                    continue;
                }

                const max = isImg ? IMAGE_MAX : VIDEO_MAX;
                if (typeof f.size === 'number' && f.size > max) {
                    skipped.push({ name: f.name, reason: isImg ? 'Melebihi batas 2MB (gambar)' : 'Melebihi batas 10MB (video)' });
                    continue;
                }

                allowed.push(f);
            }

            if (allowed.length) this.pendingFiles.push(...allowed);

            console.debug('📦 Files accepted for preview:', allowed.map(f => ({ name: f.name, size: f.size, type: f.type })), 'totalPending=', this.pendingFiles.length);
            this.renderCurrentMedia();

            if (existingCount + this.pendingFiles.length >= maxTotal) {
                const msg = `Maksimal ${maxTotal} media. Batas terpenuhi.`;
                if (!(window.ToastManager?.warning && ToastManager.warning(msg))) {
                    this.notifyInModal(msg, 'warning');
                }
            }

            if (allowed.length < files.length) {
                const head = skipped.slice(0, 3).map(s => `• ${s.name} (${s.reason})`).join('\n');
                const more = skipped.length > 3 ? `\n+ ${skipped.length - 3} file lain ditolak.` : '';
                const msg = skipped.length ? `Sebagian file ditolak:\n${head}${more}` : 'Sebagian file diabaikan karena melebihi batas.';
                if (!(window.ToastManager?.warning && ToastManager.warning(msg))) {
                    this.notifyInModal(msg, 'warning');
                }
            }
        };

        // Initial render
        this.renderCurrentMedia();

        // Formatter ribuan untuk input donasi (docDonation)
        const donationInput = /** @type {HTMLInputElement} */(document.getElementById('docDonation'));
        if (donationInput) {
            const formatWithDots = (digits) => String(digits).replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            const updateDonationFormatted = () => {
                const raw = donationInput.value ?? '';
                const digits = raw.replace(/\D/g, '');
                donationInput.value = digits ? formatWithDots(digits) : '';
            };
            // Prefill saat edit
            updateDonationFormatted();
            donationInput.addEventListener('input', updateDonationFormatted);
            donationInput.addEventListener('blur', updateDonationFormatted);
        }

        // If edit mode, load existing media from API and render
        console.log('🔧 initModal: doc param =', doc);
        if (doc && doc.id) {
            this.existingMedia = [];
            const listEl = document.getElementById('existingMediaList');
            if (listEl) {
                const detailUrl = `${this.api.detail}?id=${encodeURIComponent(doc.id)}`;
                fetch(detailUrl, { headers: { 'Accept': 'application/json' } })
                    .then(r => r.json())
                    .then(j => {
                        if (!j.success || !j.data || !Array.isArray(j.data.media)) { return; }
                        this.existingMedia = j.data.media;
                        console.debug('📡 Loaded existing media from API:', this.existingMedia);
                        this.renderCurrentMedia();
                    })
                    .catch(() => { /* keep list empty on error */ });
            }
        }
    }

    /**
     * Cleanup modal allocations
     */
    cleanupModal() {
        this.uploadedFiles = [];
        this.pendingFiles = [];
        this.existingMedia = [];
        // Destroy add/edit media swiper instance
        if (this._mediaSwiper && typeof this._mediaSwiper.destroy === 'function') {
            try { this._mediaSwiper.destroy(true, true); } catch {}
        }
        this._mediaSwiper = null;
        // Clean detail modal swiper if any lingering
        if (this.viewSwiperInstance && typeof this.viewSwiperInstance.destroy === 'function') {
            try { this.viewSwiperInstance.destroy(true, true); } catch {}
        }
        this.viewSwiperInstance = null;
        if (this._detailKeydownHandler) {
            document.removeEventListener('keydown', this._detailKeydownHandler);
            this._detailKeydownHandler = null;
        }
    }

    /**
     * Validate form and build payload for API
     */
    validateAndGetFormData() {
        const get = (id) => /** @type {HTMLInputElement} */(document.getElementById(id));
        const title = get('docTitle')?.value?.trim();
        const kategoriIdVal = /** @type {HTMLSelectElement} */(document.getElementById('docCategory'))?.value || '';
        const lokasi = get('docLocation')?.value?.trim();
        const tanggal = get('docDate')?.value?.trim();
        const status = /** @type {HTMLSelectElement} */(document.getElementById('docStatus'))?.value || 'draft';
        const deskripsi = /** @type {HTMLTextAreaElement} */(document.getElementById('docDescription'))?.value?.trim() || '';
        const donasiRaw = get('docDonation')?.value || '0';
        const donasi = (() => { const s = String(donasiRaw).replace(/\./g, '').replace(/\D/g, ''); const n = parseInt(s || '0', 10); return Number.isFinite(n) ? n : 0; })();
        const penerima = parseInt(get('docBeneficiaries')?.value || '0', 10) || 0;
        const tampil = /** @type {HTMLInputElement} */(get('docShowOnHome'))?.checked ? 1 : 0;

        if (!title) {
            Swal.showValidationMessage('Judul wajib diisi');
            return false;
        }
        if (!lokasi) {
            Swal.showValidationMessage('Lokasi wajib diisi');
            return false;
        }
        if (!tanggal) {
            Swal.showValidationMessage('Tanggal kegiatan wajib diisi');
            return false;
        }

        return {
            judul: title,
            deskripsi,
            lokasi_kegiatan: lokasi,
            tanggal_kegiatan: tanggal,
            status_publikasi: status,
            penerima_donasi: penerima,
            donasi_disalurkan: donasi,
            kategori_id: kategoriIdVal ? parseInt(kategoriIdVal, 10) : null,
            tampil_beranda: tampil
        };
    }

    /**
     * Save to backend (create or update in future)
     */
    async saveDocumentation(payload, id = null) {
        try {
            const url = this.api.update;
            console.log('💾 Saving documentation (API):', { url, id, payload });
            try { console.log('🧾 Payload JSON:', JSON.stringify(id ? { id, ...payload } : payload, null, 2)); } catch {}
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(id ? { id, ...payload } : payload)
            });
            let json;
            try {
                json = await res.json();
            } catch (parseErr) {
                const txt = await res.text();
                console.error('❌ saveDocumentation: Non-JSON response', { status: res.status, body: txt });
                throw new Error(`Gagal menyimpan dokumentasi (res ${res.status}): ${txt?.slice(0, 300)}`);
            }
            // Treat any non-2xx as error even if JSON parses
            if (!res.ok || !json.success) {
                // Prefer detailed backend error for clarity
                const srvMsg = json && (json.message || json.error) ? `${json.message || ''}${json.error ? ' - ' + json.error : ''}`.trim() : '';
                const detailed = srvMsg || `Gagal menyimpan dokumentasi (HTTP ${res.status})`;
                if (json.debug) console.error('🧩 saveDocumentation DEBUG:', json.debug);
                console.error('❌ saveDocumentation: Backend error', json);
                throw new Error(detailed);
            }

            // Upload media if any selected files (prefer enhanced pendingFiles, fallback to simple uploadedFiles)
            const newId = json.id || id; // backend returns id on create/update
            const isEdit = !!id;

            // On edit: delete explicitly marked media first
            if (isEdit && newId && Array.isArray(this.markedForDeletion) && this.markedForDeletion.length > 0) {
                console.debug('🗑️ Deleting media IDs (legacy save):', this.markedForDeletion);
                for (const mid of this.markedForDeletion) {
                    try {
                        const delRes = await fetch(this.api.mediaDelete, {
                            method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ id: mid })
                        });
                        const delJson = await delRes.json().catch(() => ({}));
                        console.debug('🧾 Delete response for', mid, ':', delRes.status, delJson);
                    } catch (e) {
                        console.warn('⚠️ Error hapus media (legacy save):', mid, e.message);
                    }
                }
            }
            const filesToUpload = (Array.isArray(this.pendingFiles) && this.pendingFiles.length > 0)
                ? this.pendingFiles
                : (Array.isArray(this.uploadedFiles) && this.uploadedFiles.length > 0)
                    ? this.uploadedFiles.map(o => o.file).filter(Boolean)
                    : [];
            if (newId && filesToUpload.length > 0) {
                // Upload one-by-one using 'media' to minimize hitting post_max_size
                for (const f of filesToUpload) {
                    const fd = new FormData();
                    fd.append('dokumentasi_id', String(newId));
                    fd.append('media', f, f.name);
                    const up = await fetch(this.api.mediaUpload, { method: 'POST', body: fd });
                    let upJson;
                    try { upJson = await up.json(); }
                    catch(e){ const t = await up.text(); console.error('❌ media-upload non-JSON', up.status, t); throw new Error('Gagal upload media'); }
                    if (!up.ok || !upJson.success) { console.warn('Media upload failed:', up.status, upJson); }
                }
            }

            // Success flow: notify and reload within try
            await Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Dokumentasi berhasil disimpan' });
            // Reload list & stats
            this.currentPage = 1;
            await this.loadStatsFromApi();
            await this.loadDocumentations();

        } catch (err) {
        console.error('saveDocumentation error:', err);
        await Swal.fire({ icon: 'error', title: 'Gagal', text: err?.message || 'Gagal menyimpan dokumentasi' });
    } finally {
        Swal.close();
    }
}

    /**
     * Get enhanced modal template
     */
    initializeModalFeatures(doc = null) { /* deprecated */ }
    // (legacy modal template & media upload UI removed)

    // (Removed duplicate saveDocumentation(data, editId))

    /**
     * Toggle documentation status
     */
    async toggleStatus(docId) {
        const doc = this.currentDocumentations.find(d => d.id === docId);
        if (!doc) return;
        const cur = (doc.status_publikasi || doc.status || 'draft');
        let newStatus, actionText;
        if (cur === 'draft') { newStatus = 'aktif'; actionText = 'aktifkan'; }
        else if (cur === 'nonaktif' || cur === 'inactive') { newStatus = 'aktif'; actionText = 'aktifkan'; }
        else { newStatus = 'nonaktif'; actionText = 'non-aktifkan'; }

        const { isConfirmed } = await Swal.fire({
            title: `${actionText.charAt(0).toUpperCase() + actionText.slice(1)} Dokumentasi?`,
            text: `Apakah Anda yakin ingin ${actionText} dokumentasi "${doc.judul || doc.title || ''}"?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: `Ya, ${actionText.charAt(0).toUpperCase() + actionText.slice(1)}`,
            cancelButtonText: 'Batal',
            confirmButtonColor: newStatus === 'active' ? '#059669' : '#dc2626',
            cancelButtonColor: '#6b7280'
        });

        if (!isConfirmed) return;

        try {
            Swal.fire({
                title: 'Memperbarui Status...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            const res = await fetch(this.api.update, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ id: docId, status_publikasi: newStatus })
            });
            const json = await res.json();
            if (!json || json.success === false) {
                throw new Error(json?.message || 'Gagal memperbarui status');
            }

            // Reload list and stats to reflect status change
            await this.loadStatsFromApi();
            await this.loadDocumentations();

            Swal.close();
            await Swal.fire({
                icon: 'success',
                title: 'Status Berhasil Diperbarui!',
                text: `Dokumentasi "${doc.judul || doc.title || ''}" berhasil di${actionText}`,
                confirmButtonText: 'OK',
                confirmButtonColor: '#059669'
            });
        } catch (error) {
            console.error('❌ Gagal memperbarui status:', error);
            Swal.close();
            await Swal.fire({
                icon: 'error',
                title: 'Gagal Memperbarui Status',
                text: error.message || 'Terjadi kesalahan saat memperbarui status',
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#dc2626'
            });
        }
    }

    /**
     * Load documentations
     */
    async loadDocumentations() {
        // Delegate to API-based loader
        return this.loadDocumentationsFromApi();
    }

    /**
     * Generate dummy data
     */
    // Dummy generator removed – keep for safety returning empty on accidental call
    generateDummyData() { return []; }

    /**
     * Generate dummy media files
     */
    generateDummyMediaFiles() { return []; }

    /**
     * Update table
     */
    updateTable(documentations = null) {
        // Delegate to standardized renderer
        const docs = documentations || this.currentDocumentations;
        this.renderTable(docs);
        this.updateInfoText();
        this.renderPagination();
    }

    /**
     * Get status badge
     */
    getStatusBadge(status) {
        const badges = {
            'draft': '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800"><i class="fas fa-edit mr-1"></i>Draft</span>',
            'active': '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check mr-1"></i>Aktif</span>',
            'inactive': '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800"><i class="fas fa-ban mr-1"></i>Non-Aktif</span>'
        };
        return badges[status] || badges['draft'];
    }

    /**
     * Update stats
     */
    updateStats() { return this.loadStatsFromApi(); }

    /**
     * Cleanup
     */
    cleanup() {
        console.log('🧹 Cleaning up Enhanced DokumentasiManager...');

        if (this.swiperInstance) {
            this.swiperInstance.destroy(true, true);
        }

        if (this.viewSwiperInstance) {
            this.viewSwiperInstance.destroy(true, true);
        }

        super.cleanup();
    }
}

// Export to window for debugging
if (typeof window !== 'undefined') {
    window.DokumentasiManager = DokumentasiManager;
}
