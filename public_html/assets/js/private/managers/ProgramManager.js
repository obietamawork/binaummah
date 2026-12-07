/**
 * ProgramManager - Manages program donasi page functionality
 * Handles program listing, filtering, CRUD operations, and real-time updates
 * Extends BaseManager for common functionality
 */

import { BaseManager } from './BaseManager.js';
// NOTE: ProgramSSE akan di-load secara dinamis via secure loader
import { formatJakartaDate, formatJakartaHM } from '../utils/time.js';

class ProgramManager extends BaseManager {
    dataTable = null;
    filters = new Map();
    currentPage = 1;
    totalPages = 1;
    pageSize = 10;
    programSSE = null; // SSE manager for real-time updates

    constructor() {
        super();

        console.log('🚀 ProgramManager constructor called');
        console.log('📍 ProgramManager initialized for page: program-donasi');

        // Make this available globally for upload handler
        window.programManager = this;

        // Add global debug functions
        window.debugProgramManager = () => {
            console.log('🔍 Program Manager Debug Info:');
            console.log('📍 Module name:', this.moduleName);
            console.log('📍 Elements:', this.elements);
            console.log('📍 Config:', this.config);
            console.log('📍 Filters:', this.filters);
            console.log('📍 Current page:', this.currentPage);
            console.log('📍 Page size:', this.pageSize);
        };

        window.testProgramTable = () => {
            console.log('🧪 Testing program table...');
            this.loadPrograms();
        };

        // Upload script sudah dimuat di layout.php

        // Dynamic import ProgramSSE via secure loader (graceful fallback)
        (async () => {
            try {
                const url = (window.SECURE_MODULES && window.SECURE_MODULES['sse/ProgramSSE.js']) || null;
                let mod;
                if (url) {
                    mod = await import(url);
                } else {
                    mod = await import('../sse/ProgramSSE.js');
                }
                const ProgramSSEClass = (mod && (mod.default || mod.ProgramSSE)) ? (mod.default || mod.ProgramSSE) : null;
                if (ProgramSSEClass) {
                    this.programSSE = new ProgramSSEClass();
                    console.log('✅ ProgramSSE loaded');
                } else {
                    console.warn('⚠️ ProgramSSE module missing expected export');
                }
            } catch (e) {
                console.error('❌ Failed to dynamically import ProgramSSE:', e);
                this.programSSE = null;
            }
        })();

        this.config = {
            ...this.config,
            apiEndpoints: {
                // Use relative endpoints; BaseManager.api() will prefix with proper base and 'api/'
                list: 'program/list.php',
                detail: 'program/detail.php',
                create: 'program/create.php',
                update: 'program/update.php',
                delete: 'program/delete.php',
                stats: 'program/admin.php?action=stats',
                toggle_status: 'program/toggle-status.php',
                toggle_beranda: 'program/toggle-beranda.php',
                kategori: 'program/admin.php?action=kategori',
                sse: 'sse/admin-program.php'
            },
            pagination: {
                itemsPerPage: 10,
                maxVisiblePages: 5
            },
            filters: {
                status: 'all',
                beranda: 'all',
                dateRange: 'all',
                search: ''
            }
        };

        // Initialize filters with default values
        Object.entries(this.config.filters).forEach(([key, value]) => {
            this.filters.set(key, value);
        });

        // Gallery (multi) image state
        this.selectedImageFiles = [];
        this.newPreviews = [];
        this.existingImages = [];
        this.removeImages = [];

        // Primary image state
        this.existingPrimaryUrl = '';
        this.newPrimaryFile = null;
        this.newPrimaryPreview = '';
        this.removePrimary = false;
    }

    /**
     * UI Helper Methods - Defined early for use in event listeners
     */
    updateCharCount(length) {
        if (this.elements.charCount) {
            const remaining = 3000 - length;
            this.elements.charCount.textContent = remaining;
            this.elements.charCount.style.color = remaining < 20 ? '#ef4444' : '#6b7280';
        }
    }

    /**
     * Create new program via API
     */
    async createProgram(payload) {
        try {
            // Backend expects form-data in $_POST and $_FILES
            const fd = new FormData();
            fd.append('judul', payload.judul || '');
            fd.append('deskripsi', payload.deskripsi || '');
            fd.append('target_donasi', String(payload.target_donasi ?? ''));
            if (payload.tanggal_berakhir) fd.append('tanggal_berakhir', payload.tanggal_berakhir);
            fd.append('kategori', payload.kategori || '');
            if (payload.prioritas) fd.append('prioritas', payload.prioritas);
            // Only append tampil_beranda if checked, since backend uses isset($_POST['tampil_beranda'])
            if (payload.tampil_beranda === 1 || payload.tampil_beranda === true) {
                fd.append('tampil_beranda', '1');
            }
            // Images: primary first, then gallery
            if (window.programManager) {
                const pm = window.programManager;
                const files = Array.isArray(pm.selectedImageFiles) ? pm.selectedImageFiles : [];
                // Primary file (if any)
                if (pm.newPrimaryFile instanceof File) {
                    fd.append('gambar[]', pm.newPrimaryFile);
                }
                // Then gallery files
                files.forEach((f) => { if (f instanceof File) fd.append('gambar[]', f); });
            }

            // Use BaseManager helper to auto-inject Authorization & CSRF
            const data = await this.postForm(this.config.apiEndpoints.create, fd);
            if (data && data.success === false) {
                throw new Error(data.message || 'Gagal membuat program');
            }

            // Reload table after create
            // Add delay to ensure database commit before refresh
            await new Promise(resolve => setTimeout(resolve, 500));
            await this.loadPrograms();
            await this.loadStats();
            console.log('🔄 Program created - table and stats refreshed automatically');
            // Reset multi-image state after successful create
            this.selectedImageFiles = [];
            this.newPreviews = [];
            this.existingImages = [];
            this.removeImages = [];
            // Reset primary state
            this.existingPrimaryUrl = '';
            this.newPrimaryFile = null;
            this.newPrimaryPreview = '';
            this.removePrimary = false;
            return data;
        } catch (err) {
            console.error('❌ createProgram error:', err);
            throw err;
        }
    }

    /**
     * Update program via API
     */
    async updateProgram(id, payload) {
        try {
            // Backend expects form-data with key 'program_id' and optional file 'gambar'
            const fd = new FormData();
            fd.append('program_id', String(id));
            fd.append('judul', payload.judul || '');
            fd.append('deskripsi', payload.deskripsi || '');
            fd.append('target_donasi', String(payload.target_donasi ?? ''));
            if (payload.tanggal_berakhir) fd.append('tanggal_berakhir', payload.tanggal_berakhir);
            fd.append('kategori', payload.kategori || '');
            if (payload.prioritas) fd.append('prioritas', payload.prioritas);
            // Only append tampil_beranda if checked
            if (payload.tampil_beranda === 1 || payload.tampil_beranda === true) {
                fd.append('tampil_beranda', '1');
            }
            // Attach images in correct order and include removal flags
            if (window.programManager) {
                const pm = window.programManager;
                // Primary image
                if (pm.newPrimaryFile instanceof File) {
                    fd.append('gambar[]', pm.newPrimaryFile);
                }
                // Gallery files
                const files = Array.isArray(pm.selectedImageFiles) ? pm.selectedImageFiles : [];
                files.forEach((f) => { if (f instanceof File) fd.append('gambar[]', f); });
                // Removal flags
                if (pm.removePrimary === true) {
                    fd.append('remove_image', '1');
                }
                const toRemove = Array.isArray(pm.removeImages) ? pm.removeImages : [];
                if (toRemove.length > 0) {
                    fd.append('remove_images', JSON.stringify(toRemove));
                }
            }

            // Use BaseManager helper to auto-inject Authorization & CSRF
            const data = await this.postForm(this.config.apiEndpoints.update, fd);
            if (data && data.success === false) {
                throw new Error(data.message || 'Gagal memperbarui program');
            }

            // Reload table after update
            // Add delay to ensure database commit before refresh
            await new Promise(resolve => setTimeout(resolve, 500));
            await this.loadPrograms();
            await this.loadStats();
            console.log('🔄 Program updated - table and stats refreshed automatically');
            // Reset multi-image state after successful update
            this.selectedImageFiles = [];
            this.newPreviews = [];
            this.existingImages = [];
            this.removeImages = [];
            // Reset primary state
            this.existingPrimaryUrl = '';
            this.newPrimaryFile = null;
            this.newPrimaryPreview = '';
            this.removePrimary = false;
            return data;
        } catch (err) {
            console.error('❌ updateProgram error:', err);
            throw err;
        }
    }

    /**
     * Delete program via API
     */
    async deleteProgram(id) {
        try {
            const data = await this.postJson(this.config.apiEndpoints.delete, { id });
            if (data && data.success === false) {
                throw new Error(data.message || 'Gagal menghapus program');
            }

            // Reload table after delete
            await this.loadPrograms();
            return data;
        } catch (err) {
            console.error('❌ deleteProgram error:', err);
            throw err;
        }
    }

    updateToggleLabel(checked) {
        if (this.elements.toggleLabel) {
            this.elements.toggleLabel.textContent = checked ? 'Aktif' : 'Tidak Aktif';
            this.elements.toggleLabel.classList.toggle('active', checked);
        }
    }

    /**
     * Initialize program manager
     */
    async init() {
        this.log('🔧 Initializing Program Manager...');

        try {
            // Wait for DOM to be ready
            await this.waitForDOMReady();

            // Setup DOM elements
            this.setupDOMElements();

            // Setup event listeners
            this.setupEventListeners();

            // Initialize data table
            await this.initializeDataTable();

            // Load initial data
            await this.loadPrograms();

            console.log('🔧 Loading stats data...');
            await this.loadStats();

            // Setup real-time updates
            console.log('🔧 Setting up real-time updates...');
            await this.setupRealtimeUpdates();

            this.log('✅ Program Manager initialized successfully');
            console.log('✅ ProgramManager fully initialized');

        } catch (error) {
            this.error('❌ Failed to initialize Program Manager:', error);
            console.error('❌ ProgramManager initialization failed:', error);
            throw error;
        }
    }

    /**
     * Wait for DOM to be ready
     */
    waitForDOMReady() {
        return new Promise((resolve) => {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', resolve);
            } else {
                // DOM already ready
                setTimeout(resolve, 100); // Small delay to ensure all elements are rendered
            }
        });
    }

    /**
     * Helper function to format date for input[type="date"]
     */
    formatDateForInput(dateString) {
        if (!dateString) return '';

        try {
            // Handle various date formats
            let date;
            if (dateString.includes('-')) {
                // Already in YYYY-MM-DD format
                if (dateString.match(/^\d{4}-\d{2}-\d{2}$/)) {
                    return dateString;
                }
                // Handle datetime format YYYY-MM-DD HH:MM:SS
                date = new Date(dateString);
            } else {
                // Handle other formats
                date = new Date(dateString);
            }

            if (isNaN(date.getTime())) {
                return '';
            }

            // Format to YYYY-MM-DD
            return date.toISOString().split('T')[0];
        } catch (error) {
            console.error('Error formatting date:', error);
            return '';
        }
    }



    /**
     * Remove image preview and reset upload area
     */
    removeImagePreview() {
        const imagePreview = document.getElementById('imagePreview');
        const uploadArea = document.getElementById('uploadArea');
        const imageInput = document.getElementById('imageInput');

        if (imagePreview) imagePreview.classList.add('hidden');
        if (uploadArea) uploadArea.classList.remove('hidden');
        if (imageInput) imageInput.value = '';

        // Clear selected image in program manager
        if (window.programManager) {
            window.programManager.selectedImage = null;
            window.programManager.selectedImageFile = null;
            window.programManager.imageRemoved = 1;
        }

        console.log('🗑️ Image preview removed');
    }

    initImageUpload() {
        console.log('🖼️ OLD UPLOAD METHOD DISABLED - Using simple-upload-fixed.js instead');
        // This method is disabled to prevent conflicts with new upload system
        return;
    }

    // =====================
    // Multi-Image Upload Helpers
    // =====================
    setupMultiUploadHandlers(existingProgram = null, isEdit = false) {
        // Initialize state
        this.selectedImageFiles = [];
        this.newPreviews = [];
        this.removeImages = [];
        // Map existing images (edit mode)
        this.existingImages = [];
        if (isEdit && existingProgram) {
            const imgs = Array.isArray(existingProgram.gambar) ? existingProgram.gambar : [];
            this.existingImages = imgs
                .filter(Boolean)
                .map((src) => {
                    const rel = this.toRelativeImagePath(String(src));
                    return { src: rel, filename: this.getFilenameFromUrl(rel) };
                });
        }

        // Bind input change
        const input = document.getElementById('imageInput');
        if (input) {
            input.addEventListener('change', (e) => this.handleImageInputChange(e));
        }

        // Initial render
        this.renderImagesGrid();
        this.updateImagesCount();
    }

    // Inline feedback helper (shows inside modal under gallery header)
    showUploadFeedback(message = '', type = '') {
        const el = document.getElementById('uploadFeedback');
        if (!el) return;
        if (!message) {
            el.textContent = '';
            el.className = 'hidden mb-3 text-sm';
            return;
        }
        el.textContent = message;
        const base = 'mb-3 text-sm px-3 py-2 rounded-lg ';
        if (type === 'error') {
            el.className = base + 'bg-red-50 text-red-700 border border-red-200';
        } else if (type === 'warning') {
            el.className = base + 'bg-yellow-50 text-yellow-800 border border-yellow-200';
        } else {
            el.className = base + 'bg-blue-50 text-blue-800 border border-blue-200';
        }
    }

    renderImagesGrid() {
        const grid = document.getElementById('imagesGrid');
        if (!grid) return;

        const isView = !!this.isViewMode;

        const existing = (this.existingImages || []).map(({ src, filename }) => {
            const relSrc = String(src || ''); // keep relative path for backend
            const displaySrc = this.getImagePath(relSrc);
            const name = filename || this.getFilenameFromUrl(relSrc);
            const removeBtn = isView ? '' : `
              <button type="button" class="absolute top-1 right-1 bg-red-600 text-white text-xs px-2 py-1 rounded shadow"
                data-action="remove-existing" data-src="${relSrc}">
                Hapus
              </button>`;
            return `
            <div class="relative group border rounded overflow-hidden">
              <img src="${displaySrc}" alt="${name}" class="w-full h-24 object-cover">
              <div class="absolute inset-0 bg-black/40 ${isView ? '' : 'opacity-0 group-hover:opacity-100'} transition"></div>
              ${removeBtn}
            </div>`;
        });

        const news = (this.newPreviews || []).map((url, idx) => {
            const removeBtn = isView ? '' : `
              <button type="button" class="absolute top-1 right-1 bg-red-600 text-white text-xs px-2 py-1 rounded shadow"
                data-action="remove-new" data-index="${idx}">
                Hapus
              </button>`;
            return `
            <div class="relative group border rounded overflow-hidden">
              <img src="${url}" alt="new-${idx}" class="w-full h-24 object-cover">
              <div class="absolute inset-0 bg-black/40 ${isView ? '' : 'opacity-0 group-hover:opacity-100'} transition"></div>
              ${removeBtn}
            </div>`;
        });

        grid.innerHTML = [...existing, ...news].join('');

        if (!isView) {
            // Attach remove handlers
            grid.querySelectorAll('[data-action="remove-existing"]').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    const src = e.currentTarget.getAttribute('data-src');
                    this.removeExistingImage(null, src);
                });
            });
            grid.querySelectorAll('[data-action="remove-new"]').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    const idx = parseInt(e.currentTarget.getAttribute('data-index'), 10);
                    this.removeNewImage(idx);
                });
            });
        }
    }

    handleImageInputChange(event) {
        try {
            const files = Array.from(event?.target?.files || []);
            if (!files.length) return;

            const maxTotal = 8;
            const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            const maxSize = 500 * 1024; // 500KB gallery limit

            // Only count gallery images, not primary
            const galleryExisting = this.existingImages?.length || 0;
            const galleryNew = this.newPreviews?.length || 0;
            const currentCount = galleryExisting + galleryNew;
            if (currentCount >= maxTotal) {
                this.showUploadFeedback('Maksimal 8 gambar galeri tercapai', 'warning');
                return;
            }

            const slots = Math.max(0, maxTotal - currentCount);
            const toProcess = files.slice(0, slots);

            toProcess.forEach((file) => {
                if (!allowed.includes(file.type)) {
                    this.showUploadFeedback('Format harus JPG, PNG, atau GIF', 'error');
                    return;
                }
                if (file.size > maxSize) {
                    this.showUploadFeedback('Ukuran gambar galeri maksimal 500KB', 'error');
                    return;
                }

                let url;
                try {
                    url = URL.createObjectURL(file);
                } catch (e) {
                    // Fallback - very old browsers
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        this.newPreviews.push(ev.target.result);
                        this.selectedImageFiles.push(file);
                        this.renderImagesGrid();
                        this.updateImagesCount();
                        this.showUploadFeedback('', '');
                    };
                    reader.readAsDataURL(file);
                    return;
                }
                this.newPreviews.push(url);
                this.selectedImageFiles.push(file);
            });

            this.renderImagesGrid();
            this.updateImagesCount();
            this.showUploadFeedback('', '');
            // reset input so same files can be selected again if needed
            if (event?.target) event.target.value = '';
        } catch (e) {
            console.error('handleImageInputChange error:', e);
        }
    }

    removeExistingImage(filename, src) {
        try {
            // Always push the full relative path expected by backend to perform deletion
            const rel = String(src || '');
            if (rel) {
                if (!Array.isArray(this.removeImages)) this.removeImages = [];
                if (!this.removeImages.includes(rel)) this.removeImages.push(rel);
            }
            // Remove from current grid by matching src
            this.existingImages = (this.existingImages || []).filter((img) => img.src !== rel);
            this.renderImagesGrid();
            this.updateImagesCount();
        } catch (e) {
            console.error('removeExistingImage error:', e);
        }
    }

    removeNewImage(index) {
        try {
            if (index < 0) return;
            const url = this.newPreviews?.[index];
            if (url) {
                try { URL.revokeObjectURL(url); } catch (_) { /* ignore */ }
            }
            if (Array.isArray(this.newPreviews)) this.newPreviews.splice(index, 1);
            if (Array.isArray(this.selectedImageFiles)) this.selectedImageFiles.splice(index, 1);
            this.renderImagesGrid();
            this.updateImagesCount();
        } catch (e) {
            console.error('removeNewImage error:', e);
        }
    }

    updateImagesCount() {
        const el = document.getElementById('imagesCount');
        if (!el) return;
        // Only count gallery images (separate entity from primary)
        const galleryExisting = this.existingImages?.length || 0;
        const galleryNew = this.newPreviews?.length || 0;
        const total = galleryExisting + galleryNew;
        el.textContent = `${total}/8 gambar`;
    }

    // Render primary image preview in the modal
    renderPrimary(isView = false) {
        const img = document.getElementById('primaryPreview');
        const placeholder = document.getElementById('primaryPlaceholder');
        if (!img || !placeholder) return;

        let src = '';
        if (this.newPrimaryPreview) {
            src = this.newPrimaryPreview;
        } else if (this.existingPrimaryUrl && !this.removePrimary) {
            src = this.existingPrimaryUrl;
        }

        if (src) {
            // Do not transform data/blob URLs
            const isDirectUrl = /^(data:|blob:)/i.test(src);
            const finalSrc = isDirectUrl ? src : this.getImagePath(src);
            img.src = finalSrc;
            img.classList.remove('hidden');
            placeholder.classList.add('hidden');
            this.showUploadFeedback('', '');
        } else {
            img.src = '';
            img.classList.add('hidden');
            placeholder.classList.remove('hidden');
        }

        // In view mode, disable controls
        if (isView) {
            const pInput = document.getElementById('primaryImageInput');
            const rmBtn = document.getElementById('removePrimaryBtn');
            if (pInput) pInput.disabled = true;
            if (rmBtn) rmBtn.disabled = true;
        }
    }

    getFilenameFromUrl(url) {
        try {
            const u = String(url || '');
            const q = u.split('?')[0];
            return q.substring(q.lastIndexOf('/') + 1);
        } catch (_) {
            return '';
        }
    }

    // =====================
    // Primary + Gallery Image Setup
    // =====================
    setupImageHandlers(existingProgram = null, isEdit = false, isView = false) {
        // Track view mode so gallery grid can hide action buttons
        this.isViewMode = !!isView;

        // Reset primary state
        this.removePrimary = false;
        this.newPrimaryFile = null;
        this.newPrimaryPreview = '';

        // Initialize existing primary and gallery for edit/view
        if (existingProgram && (isEdit || isView)) {
            const possiblePrimary = existingProgram.gambar || existingProgram.primary || existingProgram.gambar_utama || existingProgram.image_url;
            this.existingPrimaryUrl = possiblePrimary ? this.toRelativeImagePath(String(possiblePrimary)) : '';

            // Build gallery images from API field `images` (absolute URLs), fallback to other fields if any
            let imgs = [];
            if (Array.isArray(existingProgram.images)) {
                imgs = existingProgram.images.slice();
            } else if (Array.isArray(existingProgram.gambar_lain)) {
                imgs = existingProgram.gambar_lain.slice();
            }

            const primaryRel = this.existingPrimaryUrl || '';
            this.existingImages = (imgs || [])
                .filter(Boolean)
                .map((src) => this.toRelativeImagePath(String(src)))
                .filter((rel) => {
                    if (!primaryRel) return true;
                    return this.getFilenameFromUrl(rel) !== this.getFilenameFromUrl(primaryRel);
                })
                .map((rel) => ({ src: rel, filename: this.getFilenameFromUrl(rel) }));
        } else {
            this.existingPrimaryUrl = '';
            this.existingImages = [];
        }

        // Clear new gallery selections
        this.selectedImageFiles = [];
        this.newPreviews = [];
        this.removeImages = [];

        // Render primary preview
        this.renderPrimary(isView);
        // Clear any lingering feedback on modal open
        this.showUploadFeedback('', '');

        // Bind primary input/remove if not view
        if (!isView) {
            const pInput = document.getElementById('primaryImageInput');
            if (pInput) pInput.addEventListener('change', (e) => this.handlePrimaryChange(e));
            const rmBtn = document.getElementById('removePrimaryBtn');
            if (rmBtn) rmBtn.addEventListener('click', () => this.toggleRemovePrimary());
        }

        // Bind gallery input
        const gInput = document.getElementById('galleryImageInput');
        if (gInput && !isView) {
            gInput.addEventListener('change', (e) => this.handleImageInputChange(e));
        }

        // Initial render for gallery and count
        this.renderImagesGrid();
        this.updateImagesCount();

        // Disable primary controls in view mode
        if (isView) {
            const pInput = document.getElementById('primaryImageInput');
            const rmBtn = document.getElementById('removePrimaryBtn');
            if (pInput) pInput.disabled = true;
            if (rmBtn) rmBtn.disabled = true;
        }
    }

    handlePrimaryChange(event) {
        try {
            const file = (event?.target?.files || [])[0] || null;
            if (!file) return;
            const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            const maxSize = 500 * 1024; // 500KB primary limit
            if (!allowed.includes(file.type)) {
                this.showUploadFeedback('Format harus JPG, PNG, atau GIF', 'error');
                return;
            }
            if (file.size > maxSize) {
                this.showUploadFeedback('Ukuran gambar utama maksimal 500KB', 'error');
                return;
            }
            // Set new primary file
            this.newPrimaryFile = file;
            this.removePrimary = false; // ensure not marked removed
            try {
                this.newPrimaryPreview = URL.createObjectURL(file);
            } catch (_) {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    this.newPrimaryPreview = ev.target.result;
                    this.renderPrimary(false);
                    this.updateImagesCount();
                    this.showUploadFeedback('', '');
                };
                reader.readAsDataURL(file);
                return;
            }
            this.renderPrimary(false);
            this.updateImagesCount();
            this.showUploadFeedback('', '');
            if (event?.target) event.target.value = '';
        } catch (e) {
            console.error('handlePrimaryChange error:', e);
        }
    }

    toggleRemovePrimary() {
        // If there is a new primary file selected, removing should just clear it
        if (this.newPrimaryFile instanceof File) {
            if (this.newPrimaryPreview) { try { URL.revokeObjectURL(this.newPrimaryPreview); } catch (_) {} }
            this.newPrimaryFile = null;
            this.newPrimaryPreview = '';
            // If there was also existing, we don't mark removePrimary yet; keep existing
            this.removePrimary = false;
        } else if (this.existingPrimaryUrl) {
            // Toggle removal of existing primary
            this.removePrimary = !this.removePrimary;
        }
        this.renderPrimary(false);
        this.updateImagesCount();
    }


    /**
     * Setup DOM element references
     */
    setupDOMElements() {
        // Main containers - using correct selectors to match actual HTML
        this.elements = {
            // Table container elements
            container: document.querySelector('[data-table-container="program"]'),
            table: document.querySelector('[data-table="program"]'),
            tableBody: document.getElementById('programTableBody'),
            // Sort buttons in table header
            sortButtons: Array.from(document.querySelectorAll('th button[data-sort]')),

            // Pagination
            pagination: document.getElementById('pagination'),

            // Filter elements - using actual IDs from HTML
            statusFilter: document.getElementById('statusFilter'),
            berandaFilter: document.getElementById('berandaFilter'),
            searchInput: document.getElementById('liveSearch'),
            rowsPerPage: document.getElementById('rowsPerPage'),
            clearFiltersBtn: document.getElementById('clearFilters'),

            // Action buttons
            addBtn: document.getElementById('addProgramBtn'),
            refreshBtn: document.getElementById('refreshBtn'),

            // Stats elements
            totalProgramsCount: document.getElementById('totalProgramsCount'),
            activeProgramsCount: document.getElementById('activeProgramsCount'),
            totalTarget: document.getElementById('totalTarget'),
            totalCollectedAmount: document.getElementById('totalCollectedAmount'),
            completedProgramsCount: document.getElementById('completedProgramsCount'),
            // Stats secondary labels (to replace "Loading...")
            newProgramsInfo: document.querySelector('[data-info="new-programs"]'),
            programHealthStatus: document.querySelector('[data-status="program-health"]'),
            targetDescInfo: document.querySelector('[data-info="target-desc"]'),
            collectionRate: document.querySelector('[data-percentage="collection-rate"]'),
            completionStatus: document.querySelector('[data-status="completion-status"]'),

            // Table info
            showingStart: document.getElementById('showingStart'),
            showingEnd: document.getElementById('showingEnd'),
            totalRows: document.getElementById('totalRows'),

            // Pagination buttons
            prevPageBtn: document.getElementById('prevPage'),
            nextPageBtn: document.getElementById('nextPage')
        };

    // Check for missing critical elements (addBtn no longer critical to avoid noise on route changes)
    const critical = ['tableBody'];
        critical.forEach(key => {
            if (!this.elements[key]) {
                this.warn(`Critical element missing: ${key}`);
                console.error(`❌ CRITICAL: Element ${key} not found!`);
            } else {
                console.log(`✅ FOUND: Element ${key}:`, this.elements[key]);
            }
        });

        this.log('📍 DOM elements mapped');
        console.log('📍 All DOM elements:', this.elements);
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Status filter
        if (this.elements.statusFilter) {
            console.log('📊 Status filter found, setting up listener');
            this.addEventListener(this.elements.statusFilter, 'change', (e) => {
                console.log('🔄 Status filter changed:', e.target.value);
                this.handleFilterChange('status', e.target.value);
            });
        } else {
            console.warn('⚠️ Status filter element not found');
        }

        // Beranda filter
        if (this.elements.berandaFilter) {
            console.log('🏠 Beranda filter found, setting up listener');
            this.addEventListener(this.elements.berandaFilter, 'change', (e) => {
                console.log('🔄 Beranda filter changed:', e.target.value);
                this.handleFilterChange('beranda', e.target.value);
            });
        } else {
            console.warn('⚠️ Beranda filter element not found');
        }

        // Rows per page
        if (this.elements.rowsPerPage) {
            console.log('📄 Rows per page found, setting up listener');
            this.addEventListener(this.elements.rowsPerPage, 'change', (e) => {
                console.log('🔄 Rows per page changed:', e.target.value);
                this.pageSize = parseInt(e.target.value);
                this.currentPage = 1;
                this.loadPrograms();
            });
        } else {
            console.warn('⚠️ Rows per page element not found');
        }

        // Prev/Next page buttons
        if (this.elements.prevPageBtn) {
            this.addEventListener(this.elements.prevPageBtn, 'click', (e) => {
                e.preventDefault();
                if (this.currentPage > 1) {
                    this.currentPage -= 1;
                    this.loadPrograms();
                }
            });
        }
        if (this.elements.nextPageBtn) {
            this.addEventListener(this.elements.nextPageBtn, 'click', (e) => {
                e.preventDefault();
                if (this.currentPage < this.totalPages) {
                    this.currentPage += 1;
                    this.loadPrograms();
                }
            });
        }

        // Numbered pagination buttons (inside pagination container)
        if (this.elements.pagination) {
            this.addEventListener(this.elements.pagination, 'click', (e) => {
                const btn = e.target.closest('button[data-action="page"]');
                if (!btn) return;
                e.preventDefault();
                const page = parseInt(btn.getAttribute('data-page'), 10);
                if (!Number.isNaN(page)) {
                    const target = Math.min(Math.max(page, 1), this.totalPages || 1);
                    if (target !== this.currentPage) {
                        this.currentPage = target;
                        this.loadPrograms();
                    }
                }
            });
        }

        // Search input with debouncing
        if (this.elements.searchInput) {
            console.log('🔍 Search input found, setting up listener');
            const debouncedSearch = this.debounce((e) => {
                console.log('🔄 Search query changed:', e.target.value);
                this.handleSearch(e.target.value);
            }, 300);

            this.addEventListener(this.elements.searchInput, 'input', debouncedSearch);

            // Also handle paste and clear
            this.addEventListener(this.elements.searchInput, 'paste', debouncedSearch);
            this.addEventListener(this.elements.searchInput, 'keyup', (e) => {
                if (e.key === 'Escape') {
                    e.target.value = '';
                    this.handleSearch('');
                }
            });
        } else {
            console.warn('⚠️ Search input element not found');
        }

        // Action buttons
        if (this.elements.addBtn) {
            console.log('🔘 Add button found, adding event listener');
            console.log('🔘 Add button element:', this.elements.addBtn);

            this.addEventListener(this.elements.addBtn, 'click', (e) => {
                console.log('🔘 Add button clicked - event triggered');
                console.log('🔘 Event:', e);
                console.log('🔘 Target:', e.target);
                e.preventDefault();
                this.handleAddProgram();
            });

            // Also add direct test
            window.testAddProgramButton = () => {
                console.log('🧪 Testing add program button directly...');
                if (this.elements.addBtn) {
                    console.log('✅ Button exists:', this.elements.addBtn);
                    this.handleAddProgram();
                } else {
                    console.error('❌ Button not found!');
                }
            };
        } else {
            console.warn('❌ Add button NOT found - check selector');
            console.log('🔍 Available buttons on page:', document.querySelectorAll('button'));
        }

        // Table action handlers - now using onclick handlers instead of delegation
        // No need for table event delegation anymore

        if (this.elements.refreshBtn) {
            this.addEventListener(this.elements.refreshBtn, 'click', (e) => {
                this.handleRefresh();
            });
        }

        if (this.elements.clearFiltersBtn) {
            this.addEventListener(this.elements.clearFiltersBtn, 'click', (e) => {
                this.handleClearFilters();
            });
        }

        // Modal events
        if (this.elements.closeProgramModal) {
            this.addEventListener(this.elements.closeProgramModal, 'click', (e) => {
                this.closeModal();
            });
        }

        if (this.elements.cancelBtn) {
            this.addEventListener(this.elements.cancelBtn, 'click', (e) => {
                this.closeModal();
            });
        }

        if (this.elements.programForm) {
            this.addEventListener(this.elements.programForm, 'submit', (e) => {
                e.preventDefault();
                this.handleFormSubmit();
            });
        }

        // Character counter for description
        if (this.elements.programDescription) {
            this.addEventListener(this.elements.programDescription, 'input', (e) => {
                this.updateCharCount(e.target.value.length);
            });
        }

        // Toggle switch for beranda
        if (this.elements.showOnHome) {
            this.addEventListener(this.elements.showOnHome, 'change', (e) => {
                this.updateToggleLabel(e.target.checked);
            });
        }

        // Image upload handling - DISABLED, using simple-upload-fixed.js instead
        /*
        if (this.elements.uploadBtn) {
            this.addEventListener(this.elements.uploadBtn, 'click', (e) => {
                this.elements.programImage?.click();
            });
        }

        if (this.elements.programImage) {
            this.addEventListener(this.elements.programImage, 'change', (e) => {
                this.handleImageUpload(e.target.files[0]);
            });
        }
        */

        if (this.elements.removeImageBtn) {
            this.addEventListener(this.elements.removeImageBtn, 'click', (e) => {
                this.removeImage();
            });
        }

        // Drag and drop for image
        if (this.elements.dropZone) {
            this.addEventListener(this.elements.dropZone, 'dragover', (e) => {
                e.preventDefault();
                this.elements.dropZone.classList.add('border-blue-400', 'bg-blue-50');
            });

            this.addEventListener(this.elements.dropZone, 'dragleave', (e) => {
                e.preventDefault();
                this.elements.dropZone.classList.remove('border-blue-400', 'bg-blue-50');
            });

            this.addEventListener(this.elements.dropZone, 'drop', (e) => {
                e.preventDefault();
                this.elements.dropZone.classList.remove('border-blue-400', 'bg-blue-50');
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    this.handleImageUpload(files[0]);
                }
            });
        }

        // Close modal when clicking outside
        if (this.elements.programModal) {
            this.addEventListener(this.elements.programModal, 'click', (e) => {
                if (e.target === this.elements.programModal) {
                    this.closeModal();
                }
            });
        }

        // Table row actions (event delegation)
        if (this.elements.tableBody) {
            this.addEventListener(this.elements.tableBody, 'click', (e) => {
                this.handleTableClick(e);
            });
        }

        // Column sorting handlers
        if (this.elements.sortButtons && this.elements.sortButtons.length) {
            this.elements.sortButtons.forEach((btn) => {
                this.addEventListener(btn, 'click', (e) => {
                    e.preventDefault();
                    const col = btn.getAttribute('data-sort');
                    const currentSort = this.filters.get('sort') || 'tanggal_dibuat';
                    let dir = this.filters.get('direction') || 'desc';
                    if (currentSort === col) {
                        dir = (dir === 'asc') ? 'desc' : 'asc';
                    } else {
                        this.filters.set('sort', col);
                        dir = 'asc';
                    }
                    this.filters.set('direction', dir);
                    this.currentPage = 1;
                    this.loadPrograms();
                    this.updateSortIndicators();
                });
            });
            // Initialize indicators on first load
            this.updateSortIndicators();
        }

        this.log('📎 Event listeners setup');
    }

    /**
     * Initialize data table
     */
    async initializeDataTable() {
        if (!this.elements?.tableBody) return;

        this.log('📊 Data table initialized');
    }

    /**
     * Normalize and update a filter, then reload data
     */
    handleFilterChange(key, rawValue) {
        let value = rawValue;
        if (key === 'status') {
            // Map UI values to backend: '', 'aktif', 'nonaktif', 'selesai'
            value = (value || '').toString().trim().toLowerCase();
            if (value === 'semua status' || value === 'all') value = '';
            if (value === 'aktif' || value === 'nonaktif' || value === 'selesai') {
                // ok
            } else if (value === '') {
                // ok
            } else {
                // From UI options: 'Aktif','Nonaktif','Selesai'
                const map = { 'aktif': 'aktif', 'nonaktif': 'nonaktif', 'selesai': 'selesai' };
                value = map[value] || '';
            }
        }
        if (key === 'beranda') {
            // Backend expects 1/0 or empty
            if (value === 'true' || value === true) value = '1';
            else if (value === 'false' || value === false) value = '0';
            else value = '';
        }
        if (key === 'kategori') {
            // Keep as is or empty
            value = value || '';
        }
        this.filters.set(key, value);
        this.currentPage = 1;
        this.loadPrograms();
    }

    /**
     * Handle live search input
     */
    handleSearch(query) {
        const value = (query || '').trim();
        this.filters.set('search', value);
        this.currentPage = 1;
        this.loadPrograms();
    }

    /**
     * Clear all filters
     */
    handleClearFilters() {
        // Reset inputs if present
        if (this.elements.searchInput) this.elements.searchInput.value = '';
        if (this.elements.statusFilter) this.elements.statusFilter.value = '';
        if (this.elements.berandaFilter) this.elements.berandaFilter.value = '';
        if (this.elements.rowsPerPage) this.elements.rowsPerPage.value = String(this.config.pagination.itemsPerPage || 10);

        // Reset internal state
        this.pageSize = this.config.pagination.itemsPerPage || 10;
        this.currentPage = 1;
        this.filters.set('search', '');
        this.filters.set('status', '');
        this.filters.set('beranda', '');
        this.filters.set('kategori', '');

        this.loadPrograms();
    }

    /**
     * Refresh data
     */
    handleRefresh() {
        this.loadPrograms();
        this.loadStats();
    }

    /**
     * Add program handler
     */
    handleAddProgram() {
    window.location.href = `${this.BASE}set/program-donasi/create`;
    }

    /**
     * Handle table click via delegation
     */
    handleTableClick(e) {
        const el = e.target.closest('a[data-action],button[data-action]');
        if (!el) return;
        const action = el.getAttribute('data-action');
        const id = el.getAttribute('data-id');
        if (action && id) {
            // For view/edit let native navigation happen (links) - allow toggles to still use JS
            if (action === 'view' || action === 'edit') return; // anchor handles it
            this.handleTableAction(action, parseInt(id, 10), el);
        }
    }

    /**
     * Fetch detail program dari API
     */
    async fetchProgramDetail(id) {
        const url = `${this.BASE}api/program/detail.php?id=${encodeURIComponent(String(id))}`;
        const resp = await fetch(url);
        if (!resp.ok) throw new Error(`HTTP ${resp.status}: ${resp.statusText}`);
        const json = await resp.json();
        if (!json?.success) throw new Error(json?.message || 'Gagal mengambil detail program');
        return json?.data?.program || json?.data || null;
    }

    /**
     * Helper: ambil program by ID (wrap fetchProgramDetail)
     */
    async getProgramById(id) {
        try {
            return await this.fetchProgramDetail(id);
        } catch (e) {
            console.warn('getProgramById gagal:', e);
            return null;
        }
    }

    /**
     * Load programs data dari database
     */
    async loadPrograms() {
        console.log('🔧 Loading programs...');

        try {
            // Sanitize filter values (convert 'all' to empty)
            const v = (k) => {
                const val = this.filters.get(k);
                return val === 'all' ? '' : (val || '');
            };
            const params = new URLSearchParams({
                page: String(this.currentPage || 1),
                limit: String(this.pageSize || 10),
                search: v('search'),
                status: v('status'),
                beranda: v('beranda'),
                kategori: v('kategori'),
                sort: this.filters.get('sort') || 'tanggal_dibuat',
                dir: this.filters.get('direction') || 'desc'
            });

            const apiUrl = `${this.BASE}api/program/admin.php?action=list&${params}`;

            const response = await fetch(apiUrl);
            const result = await response.json();

            if (result.success) {
                this.renderProgramsFromDatabase(result.data || []);
                this.updateTableInfo(result.pagination || {});
                this.renderPagination(result.pagination || {});
                // Ensure prev/next reflect latest state too
                this.updatePrevNextButtons();
                // Update sort icons to reflect current state
                this.updateSortIndicators();
            } else {
                console.error('❌ API Failed:', result.message);
                this.showToast('error', 'Gagal memuat data program: ' + result.message);
            }

        } catch (error) {
            console.error('❌ Load programs error:', error);
            this.error('Failed to load programs:', error);
            this.showToast('error', 'Gagal memuat data program donasi');
        }
    }

    /**
     * Load program statistics dari database
     */
    async loadStats() {
        try {
            console.log('📊 Loading stats from database...');
            const response = await fetch(`${this.BASE}api/program/admin.php?action=stats`);
            const result = await response.json();

            if (result.success) {
                console.log('📊 Stats loaded:', result.data);
                this.updateStatsFromDatabase(result.data);
            } else {
                console.error('❌ Failed to load stats:', result.message);
                this.showToast('error', 'Gagal memuat statistik: ' + result.message);
            }
        } catch (error) {
            this.error('Failed to load stats:', error);
            this.showToast('error', 'Gagal memuat statistik program');
        }
    }

    /**
     * Render program rows ke tabel dari data database
     * @param {Array<object>} programs
     */
    renderProgramsFromDatabase(programs = []) {
        if (!this.elements?.tableBody) return;

        const rows = programs.map((p) => {
            const id = p.id ?? p.program_id ?? '';
            const judul = p.judul ?? p.nama ?? '-';
            const kategori = p.nama_kategori ?? p.kategori ?? '';
            const target = Number(p.target_donasi ?? p.target ?? p.target_nominal ?? 0);
            const terkumpul = Number(p.total_terkumpul ?? p.donasi_terkumpul ?? p.terkumpul ?? 0);
            const jumlahDonatur = Number(p.jumlah_donatur ?? p.total_donatur ?? p.donatur ?? 0);
            const status = (p.status_program ?? p.status ?? 'aktif')?.toString().toLowerCase();
            const isBeranda = Number(p.is_beranda ?? p.beranda ?? 0) === 1;
            const dibuat = p.tanggal_dibuat ?? p.created_at ?? '';

            const persen = target > 0 ? Math.min(100, Math.round((terkumpul / target) * 100)) : 0;

            const statusBadge = status === 'aktif'
                ? '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Aktif</span>'
                : status === 'selesai'
                    ? '<span class="px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-700">Selesai</span>'
                    : '<span class="px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">Nonaktif</span>';
            const berandaBadge = isBeranda
                ? '<span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">Beranda</span>'
                : '';

            return `
                <tr class="hover:bg-gray-50">
                    <!-- Judul -->
                    <td class="px-6 py-4">
                        <div class="font-medium text-gray-900">${judul}</div>
                        ${kategori ? `<div class="text-xs text-gray-500 mt-1">${kategori}</div>` : ''}
                    </td>
                    <!-- Donasi Terkumpul -->
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${this.formatCurrency(terkumpul)}</td>
                    <!-- Target Donasi -->
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${this.formatCurrency(target)}</td>
                    <!-- Persentase -->
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                        <div class="flex items-center space-x-2">
                            <div class="w-24 h-2 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-2 bg-green-500 progress-bar w-p-${persen}"></div>
                            </div>
                            <span class="text-xs text-gray-600">${persen}%</span>
                        </div>
                    </td>
                    <!-- Jumlah Donatur -->
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${jumlahDonatur}</td>
                    <!-- Tanggal Dibuat -->
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${this.formatDateTime(dibuat)}</td>
                    <!-- Status -->
                    <td class="px-6 py-4 whitespace-nowrap space-x-2">${statusBadge} ${berandaBadge}</td>
                    <!-- Aksi -->
                    <td class="px-6 py-4 whitespace-nowrap text-right space-x-2">
                        <a data-action="view" data-id="${id}" href="${this.BASE}set/program-donasi/detail/${id}" title="Lihat" class="inline-flex items-center p-2 rounded-full text-gray-600 hover:text-gray-800 hover:bg-gray-200"><i class="fas fa-eye"></i></a>
                        <a data-action="edit" data-id="${id}" href="${this.BASE}set/program-donasi/edit/${id}" title="Edit" class="inline-flex items-center p-2 rounded-full bg-yellow-100 text-yellow-700 hover:bg-yellow-200"><i class="fas fa-edit"></i></a>
                        <button data-action="toggle-status" data-id="${id}" title="Ubah Status" class="inline-flex items-center p-2 rounded-full bg-indigo-100 text-indigo-700 hover:bg-indigo-200"><i class="fas fa-power-off"></i></button>
                        <button data-action="toggle-beranda" data-id="${id}" title="${isBeranda ? 'Hapus dari Beranda' : 'Tampilkan di Beranda'}" class="inline-flex items-center p-2 rounded-full bg-blue-100 text-blue-700 hover:bg-blue-200"><i class="fas fa-home"></i></button>
                    </td>
                </tr>
            `;
        }).join('');

        // Jika kosong
        this.elements.tableBody.innerHTML = rows || `
            <tr>
                <td colspan="8" class="px-4 py-6 text-center text-sm text-gray-500">Tidak ada data</td>
            </tr>
        `;
    }

    /**
     * Update statistik kartu dari data database
     * @param {object} stats
     */
    updateStatsFromDatabase(stats = {}) {
        const s = {
            total_programs: stats.total_programs ?? stats.total ?? 0,
            active_programs: stats.active_programs ?? stats.active ?? 0,
            completed_programs: stats.completed_programs ?? stats.completed ?? 0,
            total_target: stats.total_target ?? 0,
            total_collected: stats.total_collected ?? 0,
        };

        if (this.elements?.totalProgramsCount) this.elements.totalProgramsCount.textContent = String(s.total_programs);
        if (this.elements?.activeProgramsCount) this.elements.activeProgramsCount.textContent = String(s.active_programs);
        if (this.elements?.completedProgramsCount) this.elements.completedProgramsCount.textContent = String(s.completed_programs);
        if (this.elements?.totalTarget) this.elements.totalTarget.textContent = this.formatCurrency(Number(s.total_target));
        if (this.elements?.totalCollectedAmount) this.elements.totalCollectedAmount.textContent = this.formatCurrency(Number(s.total_collected));

        // Update secondary labels to avoid persistent "Loading..."
        const targetNum = Number(s.total_target);
        const collectedNum = Number(s.total_collected);
        const rateVal = targetNum > 0 ? (collectedNum / targetNum) * 100 : 0;
        const rateText = rateVal >= 1
            ? `${Math.round(rateVal)}%`
            : (rateVal > 0 ? `${rateVal.toFixed(1)}%` : '0%');
        if (this.elements?.newProgramsInfo) this.elements.newProgramsInfo.textContent = `Terdata ${s.total_programs} program`;
        if (this.elements?.programHealthStatus) this.elements.programHealthStatus.textContent = `${s.active_programs} aktif`;
        if (this.elements?.targetDescInfo) this.elements.targetDescInfo.textContent = 'Total target seluruh program';
        if (this.elements?.collectionRate) this.elements.collectionRate.textContent = rateText;
        if (this.elements?.completionStatus) this.elements.completionStatus.textContent = `${s.completed_programs} selesai`;
    }

    /**
     * Setup realtime updates via SSE (best-effort)
     */
    async setupRealtimeUpdates() {
        try {
            const endpoint = this.config?.apiEndpoints?.sse;
            if (!endpoint) {
                console.warn('SSE endpoint not configured, skipping realtime');
                return;
            }
            // Wait briefly for dynamic import to finish (constructor started it)
            const start = Date.now();
            while (!this.programSSE && Date.now() - start < 2000) {
                await new Promise(r => setTimeout(r, 100));
            }
            if (!this.programSSE) {
                console.warn('ProgramSSE missing after wait, skipping realtime');
                return;
            }
            if (typeof this.programSSE.start === 'function') {
                this.programSSE.start();
            }
            console.log('📡 Realtime updates enabled');
        } catch (e) {
            console.warn('Failed to initialize realtime updates:', e);
        }
    }

    /**
     * Update info tabel (showing X-Y of Z) dan state halaman
     */
    updateTableInfo(pagination = {}) {
        const current = Number(pagination.current_page ?? this.currentPage ?? 1);
        const perPage = Number(pagination.per_page ?? this.pageSize ?? 10);
        const total = Number(
            pagination.total_records ??
            pagination.total_items ??
            pagination.total ??
            0
        );
        const totalPages = Number(pagination.total_pages ?? Math.max(1, Math.ceil(total / (perPage || 1))));

        this.currentPage = current;
        this.totalPages = totalPages;

        const start = total === 0 ? 0 : (current - 1) * perPage + 1;
        const end = total === 0 ? 0 : Math.min(current * perPage, total);

        if (this.elements?.showingStart) this.elements.showingStart.textContent = String(start);
        if (this.elements?.showingEnd) this.elements.showingEnd.textContent = String(end);
        if (this.elements?.totalRows) this.elements.totalRows.textContent = String(total);
    }

    /**
     * Render tombol pagination bernomor di dalam container pagination
     */
    renderPagination(pagination = {}) {
        if (!this.elements?.pagination) return;

        const totalPages = this.totalPages || Number(pagination.total_pages) || 1;
        const current = this.currentPage || Number(pagination.current_page) || 1;
        const maxVisible = this.config?.pagination?.maxVisiblePages || 5;

        const createBtn = (page, active = false) => `
            <button data-action="page" data-page="${page}"
                class="px-3 py-1 rounded ${active ? 'bg-blue-600 text-white' : 'bg-gray-100 hover:bg-gray-200'}">
                ${page}
            </button>`;

        let start = Math.max(1, current - Math.floor(maxVisible / 2));
        let end = Math.min(totalPages, start + maxVisible - 1);
        start = Math.max(1, Math.min(start, end - maxVisible + 1));

        const parts = [];
        for (let p = start; p <= end; p++) {
            parts.push(createBtn(p, p === current));
        }
        this.elements.pagination.innerHTML = parts.join('');

        // Update prev/next state as well
        this.updatePrevNextButtons();
    }

    /**
     * Update ikon indikator sorting pada header tabel
     */
    updateSortIndicators() {
        const buttons = this.elements?.sortButtons || [];
        if (!buttons.length) return;
        const activeCol = this.filters.get('sort') || 'tanggal_dibuat';
        const dir = (this.filters.get('direction') || 'desc').toLowerCase();

        buttons.forEach((btn) => {
            const icon = btn.querySelector('i');
            const col = btn.getAttribute('data-sort');
            if (!icon) return;
            // Reset all icons to neutral
            icon.classList.remove('fa-sort-up', 'fa-sort-down');
            icon.classList.add('fa-sort');
            icon.classList.remove('text-blue-600');
            icon.classList.add('text-gray-400');

            // Set active icon
            if (col === activeCol) {
                icon.classList.remove('fa-sort');
                if (dir === 'asc') {
                    icon.classList.add('fa-sort-up');
                } else {
                    icon.classList.add('fa-sort-down');
                }
                icon.classList.remove('text-gray-400');
                icon.classList.add('text-blue-600');
            }
        });
    }

    /**
     * Enable/disable tombol prev/next sesuai halaman berjalan
     */
    updatePrevNextButtons() {
        const prev = this.elements?.prevPageBtn;
        const next = this.elements?.nextPageBtn;
        if (prev) {
            prev.disabled = this.currentPage <= 1;
            prev.classList.toggle('opacity-50', prev.disabled);
            prev.classList.toggle('cursor-not-allowed', prev.disabled);
        }
        if (next) {
            next.disabled = this.currentPage >= (this.totalPages || 1);
            next.classList.toggle('opacity-50', next.disabled);
            next.classList.toggle('cursor-not-allowed', next.disabled);
        }
    }

    /**
     * Normalisasi path gambar sesuai preferensi (hindari prefix ganda)
     */
    getImagePath(image) {
        if (!image) return '';
        const str = String(image);
        if (/^https?:\/\//i.test(str)) return str;
        // Jika sudah mengandung 'assets/uploads/program-donasi/', pertahankan subfolder lengkap
        if (str.includes('assets/uploads/program-donasi/')) {
            const rel = str.replace(/^\/+/, '');
            return `${this.BASE}${rel}`;
        }
        // Jika diawali slash tapi tanpa marker, buat absolute dari BASE
        if (str.startsWith('/')) {
            return `${this.BASE}${str.replace(/^\/+/, '')}`;
        }
        // Fallback: gunakan filename di folder utama program-donasi
        const filename = str.split('/').pop();
        return `${this.BASE}assets/uploads/program-donasi/${filename}`;
    }

    /**
     * Konversi URL absolut/variasi menjadi path relatif yang backend simpan
     * Contoh input:
     *  - https://host/app/assets/uploads/program-donasi/gambar_program/x.jpg
     *  - /assets/uploads/program-donasi/gambar_program/x.jpg
     *  - assets/uploads/program-donasi/gambar_program/x.jpg
     * Output: 'assets/uploads/program-donasi/gambar_program/x.jpg'
     */
    toRelativeImagePath(url) {
        try {
            if (!url) return '';
            const s = String(url);
            const marker = 'assets/uploads/program-donasi/';
            // Jika sudah relatif dan mengandung marker
            if (s.startsWith(marker)) return s;
            // Jika diawali dengan slash
            if (s.startsWith('/')) {
                const idx = s.indexOf(marker);
                if (idx >= 0) return s.substring(idx);
                // fallback ke basename jika tidak ketemu marker
                return `${marker}${s.split('/').pop()}`;
            }
            // Jika absolut http(s) atau mengandung base
            if (/^https?:\/\//i.test(s)) {
                const idx = s.indexOf('/' + marker);
                if (idx >= 0) return s.substring(idx + 1); // hilangkan leading '/'
                // fallback ke basename
                return `${marker}${s.split('/').pop()}`;
            }
            // Jika string biasa tanpa marker, gunakan basename
            if (s.includes(marker)) {
                return s.substring(s.indexOf(marker));
            }
            return `${marker}${s.split('/').pop()}`;
        } catch (_) {
            return '';
        }
    }

    /**
     * Handle table action buttons
     */
    handleTableAction(action, id, button) {
        switch (action) {
            case 'view':
                this.handleViewProgram(id);
                break;
            case 'edit':
                // Use existing handleEditProgram method
                this.handleEditProgram(id);
                break;
            case 'toggle-status':
                this.handleToggleStatus(id);
                break;
            case 'toggle-beranda':
                this.handleToggleBeranda(id);
                break;
            default:
                console.warn('❌ Unknown action:', action);
        }
    }

    /**
     * Toggle program status (aktif/nonaktif)
     */
    async handleToggleStatus(id) {
        try {
            // Konfirmasi sebelum toggle status
            const confirm = await Swal.fire({
                title: 'Ubah Status Program?',
                text: 'Status program akan diubah (Aktif/Nonaktif). Lanjutkan?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Ubah',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#ef4444'
            });
            if (!confirm.isConfirmed) return;

            const url = this.config?.apiEndpoints?.toggle_status
                || `${this.BASE}api/program/toggle-status.php`;
            const result = await this.postJson(url, { id });
            if (result.success) {
                this.showToast('success', 'Status program berhasil diubah');
                // Efek transisi saja pada tombol (bukan status permanen)
                const btn = document.querySelector(`[data-action="toggle-status"][data-id="${id}"]`);
                if (btn) {
                    btn.classList.add('animate-pulse');
                    btn.classList.add('text-blue-500');
                    setTimeout(() => {
                        btn.classList.remove('animate-pulse');
                        btn.classList.remove('text-blue-500');
                    }, 600);
                }
                // Add delay to ensure database commit before refresh
                await new Promise(resolve => setTimeout(resolve, 500));
                await this.loadPrograms();
                await this.loadStats();
                console.log('🔄 Program table and stats refreshed automatically');
            } else {
                this.showToast('error', result.message || 'Gagal mengubah status program');
            }
        } catch (error) {
            console.error('Error toggling status:', error);
            this.showToast('error', 'Gagal mengubah status program');
        }
    }

    /**
     * Toggle tampil di beranda (on/off)
     */
    async handleToggleBeranda(id) {
        try {
            // Konfirmasi sebelum toggle beranda
            const confirm = await Swal.fire({
                title: 'Tampilkan/Sembunyikan di Beranda?',
                text: 'Perubahan ini akan mempengaruhi tampilan di halaman utama. Lanjutkan?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#ef4444'
            });
            if (!confirm.isConfirmed) return;

            const url = this.config.apiEndpoints.toggle_beranda;
            const result = await this.postJson(url, { id }, { expectedStatuses: [409] });
            if (!result.success) {
                const limitReached = !!(result?.errors && (result.errors.limit_reached === true));
                if (limitReached) {
                    await Swal.fire({
                        icon: 'info',
                        title: 'Batas Beranda Tercapai',
                        text: result.message || 'Maksimal 3 program dapat tampil di beranda. Nonaktifkan salah satu terlebih dahulu.',
                        confirmButtonText: 'Mengerti'
                    });
                    return; // stop further processing
                }
                throw new Error(result.message || 'Gagal toggle beranda');
            }

            // Notifikasi sukses
            this.showToast('success', 'Status beranda berhasil diubah');

            // Efek transisi pada tombol (indikasi sementara)
            const btn = document.querySelector(`[data-action="toggle-beranda"][data-id="${id}"]`);
            if (btn) {
                btn.classList.add('animate-pulse', 'text-yellow-500');
                setTimeout(() => {
                    btn.classList.remove('animate-pulse', 'text-yellow-500');
                }, 600);
            }

            // Muat ulang data untuk menyinkronkan status
            // Add delay to ensure database commit before refresh
            await new Promise(resolve => setTimeout(resolve, 500));
            await this.loadPrograms();
            await this.loadStats();
            console.log('🔄 Program beranda status refreshed automatically');
        } catch (error) {
            console.error('❌ Toggle beranda error:', error);
            // Tangani khusus limit 3 program: BaseManager akan throw dengan status 409
            const status = error?.status;
            const details = error?.details || {};
            const errors = details?.errors || {};
            const limitReached = status === 409 || errors.limit_reached === true || details.limit_reached === true;
            if (limitReached) {
                await Swal.fire({
                    icon: 'info',
                    title: 'Batas Beranda Tercapai',
                    text: error?.message || 'Maksimal 3 program dapat tampil di beranda. Nonaktifkan salah satu terlebih dahulu.',
                    confirmButtonText: 'Mengerti'
                });
                return;
            }
            this.showToast('error', error?.message || 'Gagal mengubah status beranda');
        }
    }

    /**
     * Hitung jumlah program beranda (aktif) untuk validasi limit <= 3
     */
    async checkBerandaCount() {
        try {
            // Build query using relative endpoint so BaseManager.api() prefixes correctly
            const path = `${this.config.apiEndpoints.list}?beranda=1&status=aktif&page=1&limit=1`;
            const data = await this.get(path);
            if (!data || data.success === false) return 0;
            const total = data?.pagination?.total_records ?? (Array.isArray(data?.data) ? data.data.length : 0);
            return Number(total) || 0;
        } catch (e) {
            console.warn('checkBerandaCount gagal:', e);
            return 0;
        }
    }

    /**
     * Tampilkan detail program dalam modal SweetAlert
     */
    async showProgramDetailModal(programId) {
        try {
            const data = await this.fetchProgramDetail(programId);
            const judul = data.judul || data.nama || `Program #${programId}`;
            const deskripsi = data.deskripsi || '-';
            const target = this.formatCurrency(Number(data.target_donasi || data.target || 0));
            const terkumpul = this.formatCurrency(Number(data.total_terkumpul || data.terkumpul || 0));
            const status = (data.status_program || data.status || 'aktif').toString().toLowerCase();
            const dibuat = this.formatDateTime(data.tanggal_dibuat || data.created_at || '');
            const gambar = this.getImagePath(data.gambar || data.image || data.foto || '');

            const statusBadge = status === 'aktif'
                ? '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Aktif</span>'
                : status === 'selesai'
                    ? '<span class="px-2 py-1 text-xs rounded-full bg-indigo-100 text-indigo-700">Selesai</span>'
                    : '<span class="px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">Nonaktif</span>';

            const html = `
                <div class="space-y-5 text-left">
                    ${gambar ? `<div class="rounded-lg overflow-hidden border border-gray-200"><img src="${gambar}" alt="${judul}" class="w-full object-cover max-h-80"></div>` : ''}
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-500">Dibuat: ${dibuat || '-'}</div>
                        <div>${statusBadge}</div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                            <div class="text-xs text-gray-500">Target</div>
                            <div class="text-gray-900 font-medium mt-1">${target}</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                            <div class="text-xs text-gray-500">Terkumpul</div>
                            <div class="text-gray-900 font-medium mt-1">${terkumpul}</div>
                        </div>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-1">Deskripsi</h3>
                        <div class="text-gray-700 whitespace-pre-line leading-relaxed">${deskripsi}</div>
                    </div>
                </div>`;

            await Swal.fire({
                title: judul,
                html,
                width: 700,
                confirmButtonText: 'Tutup',
                focusConfirm: false
            });
        } catch (err) {
            console.error('Gagal menampilkan detail program:', err);
            this.showToast('error', 'Gagal menampilkan detail program');
        }
    }

    /**
     * Edit program: ambil detail lalu buka modal edit
     */
    async handleEditProgram(id) {
        window.location.href = `${this.BASE}set/program-donasi/edit/${id}`;
    }

    /**
     * View program: ambil detail lalu buka modal view (read-only)
     */
    async handleViewProgram(id) {
        window.location.href = `${this.BASE}set/program-donasi/detail/${id}`;
    }

    /**
     * Show program detail in SweetAlert modal
     */
    showProgramDetail(program) {
        this.showProgramDetailModal(program.id);
    }

    /**
     * Handle edit program
     */
    showEditModal(program) {
        // Gunakan existing handleEditProgram method
    window.location.href = `${this.BASE}set/program-donasi/edit/${program?.id || program?.program_id}`;
    }

    /**
     * View program details
     */
    async viewProgram(programId) {
        try {
            console.log('View program:', programId);

            // Use the dedicated detail modal for viewing
            await this.showProgramDetailModal(programId);

        } catch (error) {
            console.error('Error viewing program:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Gagal menampilkan detail program',
                confirmButtonText: 'OK'
            });
        }
    }    /**
     * Cleanup on destroy
     */
    async onDestroy() {
        this.dataTable = null;
        this.filters.clear();
        this.log('✅ Program Manager destroyed');
    }
}

export { ProgramManager };

