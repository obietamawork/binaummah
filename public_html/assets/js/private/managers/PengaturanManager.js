/**
 * PengaturanManager - ES6 Settings Management
 * Features: Tab navigation, file uploads, toggle switches, form validation
 */

import { BaseManager } from './BaseManager.js?v=20250821_1';

export class PengaturanManager extends BaseManager {

    constructor() {
        super('pengaturan');
        console.log('🔧 PengaturanManager constructor called');

        // Initialize properties
        this.currentTab = 'umum';
        this.settings = {
            umum: {},
            pembayaran: {}
        };
        this.uploadedFiles = {};

        // Hero images placeholder
        this.settings.umum.heroes = {
            hero_1: null,
            hero_2: null,
            hero_3: null
        };
    }

    /**
     * Generic single file upload binder (logo / qris statis)
     */
    setupSingleFileUpload(inputId, previewId, fileNameId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;
        input.addEventListener('change', (e)=>{
            const file = e.target.files?.[0];
            if (file) this.handleFileUpload(file, preview, fileNameId, inputId);
        });
        const uploadArea = input.closest('.upload-area') || preview.closest('.upload-area');
        if (uploadArea) this.setupDragAndDrop(uploadArea, input);
    }

    /**
     * Single hero image upload binder
     */
    setupSingleHeroUpload(inputId, previewId, slot, fileNameId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;
        input.addEventListener('change', (e)=>{
            const file = e.target.files?.[0];
            if (file) this.handleHeroUpload(file, preview, slot, fileNameId, inputId);
        });
        const uploadArea = input.closest('.upload-area') || preview.closest('.upload-area');
        if (uploadArea) this.setupDragAndDrop(uploadArea, input);
    }

    /**
     * Drag & Drop helper (re-added after refactor)
     */
    setupDragAndDrop(uploadArea, input){
        if(!uploadArea||!input) return;
        const over=(e)=>{e.preventDefault(); uploadArea.classList.add('dragover');};
        const leave=()=>uploadArea.classList.remove('dragover');
        const drop=(e)=>{e.preventDefault(); uploadArea.classList.remove('dragover'); const files=e.dataTransfer?.files; if(files&&files.length){ input.files=files; input.dispatchEvent(new Event('change',{bubbles:true})); }};
        ['dragenter','dragover'].forEach(evt=>uploadArea.addEventListener(evt,over));
        ['dragleave','dragend'].forEach(evt=>uploadArea.addEventListener(evt,leave));
        uploadArea.addEventListener('drop',drop);
    }

    /**
     * Initialize settings system
     */
    async initialize() {
        try {
            console.log('🚀 PengaturanManager initializing...');

            // Setup tab navigation
            this.setupTabNavigation();

            // Setup file uploads
            this.setupFileUploads();

            // Setup toggle switches
            this.setupToggleSwitches();

            // Setup form handlers
            this.setupFormHandlers();

            // Load existing settings
            await this.loadSettings();

            // Load categories for Umum tab dropdown
            await this.loadCategories();

            // Bind generic upload area click (CSP-safe replacement of inline onclick)
            this.bindUploadAreaClicks();

            console.log('✅ PengaturanManager initialized successfully');

        } catch (error) {
            console.error('❌ Failed to initialize PengaturanManager:', error);
        }
    }

    bindUploadAreaClicks(){
        try {
            document.querySelectorAll('.upload-area[data-upload-for]').forEach(area => {
                area.addEventListener('click', (e)=>{
                    const targetId = area.getAttribute('data-upload-for');
                    if (!targetId) return;
                    const input = document.getElementById(targetId);
                    if (input) input.click();
                });
            });
        } catch(_) {}
    }

    /**
     * Hitung status enabled dari timestamp terakhir dinyalakan/dimatikan
     * Aktif jika lastOn ada dan (lastOff tidak ada atau lastOn >= lastOff)
     */
    computeEnabledFromTimestamps(lastOn, lastOff) {
        try {
            const onTs = lastOn ? new Date(lastOn).getTime() : null;
            const offTs = lastOff ? new Date(lastOff).getTime() : null;
            if (onTs && !offTs) return true;
            if (!onTs && offTs) return false;
            if (onTs && offTs) return onTs >= offTs;
            return false;
        } catch (e) {
            return false;
        }
    }

    /**
     * Set input value if element exists (try multiple selectors)
     */
    setIfExists(selectors, value) {
        try {
            for (const sel of selectors) {
                const el = document.querySelector(sel);
                if (el) {
                    el.value = value ?? '';
                    break;
                }
            }
        } catch (_) {}
    }

    /**
     * Load settings from API and populate state/UI
     */
    async loadSettings() {
        try {
            const url = `${this.BASE}api/pengaturan/get.php`;
            console.log('[PengaturanManager] GET URL:', url);
            const response = await this.makeRequest(url, { method: 'GET' });
            if (!response || !response.success) throw new Error(response?.error || 'Gagal memuat pengaturan');

            const data = response.data || {};
            this.lastLoadedApiData = data;

            const pengaturan = data.pengaturan || {};
            const qris_statis = data.qris_statis || null;
            const qris_dinamis = data.qris_dinamis || null;
            const bank_methods = Array.isArray(data.bank_methods) ? data.bank_methods : [];

            // Build settings object safely
            this.settings = {
                umum: {
                    logos: {
                        main: pengaturan.logo_utama || null,
                        partner: pengaturan.logo_partner || null
                    },
                    social: {
                        youtube: pengaturan.url_youtube || '',
                        facebook: pengaturan.url_facebook || '',
                        instagram: pengaturan.url_instagram || '',
                        whatsapp: pengaturan.nomor_whatsapp || ''
                    },
                    contact: {
                        address: pengaturan.alamat_lengkap || '',
                        googleMaps: pengaturan.url_google_maps || ''
                    },
                    heroes: {
                        hero_1: pengaturan.hero_1 || null,
                        hero_2: pengaturan.hero_2 || null,
                        hero_3: pengaturan.hero_3 || null
                    }
                },
                pembayaran: {
                    qris_statis: {
                            enabled: (String(qris_statis?.status||'').toLowerCase() === 'aktif') || this.computeEnabledFromTimestamps(qris_statis?.terakhir_dinyalakan, qris_statis?.terakhir_dimatikan),
                        image: qris_statis?.gambar_qris
                            ? (function(img){
                                if (/^https?:\/\//i.test(img)) return img;
                                const looksLikeFileName = !String(img).includes('/');
                                return looksLikeFileName
                                    ? `${this.BASE}assets/uploads/qris-statis/${img}`
                                    : `${this.BASE}${img}`;
                              }).call(this, qris_statis.gambar_qris)
                            : null
                    },
                    qris_dinamis: {
                            enabled: (String(qris_dinamis?.status||'').toLowerCase() === 'aktif') || this.computeEnabledFromTimestamps(qris_dinamis?.terakhir_dinyalakan, qris_dinamis?.terakhir_dimatikan),
                        merchantId: qris_dinamis?.merchant_id || '',
                        terminalId: qris_dinamis?.terminal_id || ''
                    }
                },
                bank_methods
            };
            console.log('[Pengaturan] Initial toggle states from API =>', {
                qris_dinamis_status: qris_dinamis?.status,
                qris_dinamis_terakhir_dinyalakan: qris_dinamis?.terakhir_dinyalakan,
                qris_dinamis_terakhir_dimatikan: qris_dinamis?.terakhir_dimatikan,
                resolved_qris_dinamis_enabled: this.settings.pembayaran.qris_dinamis.enabled,
                qris_statis_status: qris_statis?.status,
                resolved_qris_statis_enabled: this.settings.pembayaran.qris_statis.enabled
            });
            if(!qris_dinamis) {
                console.warn('[Pengaturan] WARNING: qris_dinamis null from API on initial load. Will keep last known client state until refresh/save.');
            }

            // Render daftar bank berbasis metode pembayaran
            this.renderBankList(this.settings.bank_methods || []);

            // Populate other form fields
            this.populateFormFields();

            console.log('✅ Settings loaded');
        } catch (err) {
            console.error('❌ loadSettings error:', err);
            this.showError('Gagal memuat pengaturan');
        }
    }

    /**
     * Get input value from multiple possible selectors
     */
    getFirstValue(selectors) {
        try {
            for (const sel of selectors) {
                const el = document.querySelector(sel);
                if (el) {
                    const v = (el.value ?? '').toString().trim();
                    if (v.length > 0) return v;
                }
            }
        } catch (_) {}
        return '';
    }

    // ====== SAVE METHODS (CLEAN) ======
    async saveAllSettings() {
        await this.saveGeneralSettings(false);
        await this.savePaymentSettings(false);
        this.showSuccess('Semua pengaturan tersimpan');
    }

    async saveGeneralSettings(showToast = true) {
        try {
            const formData = this.collectFormData();
            const updateUrl = `${this.BASE}api/pengaturan/update.php`;
            const payload = {
                url_youtube: formData.umum?.social?.youtube || '',
                url_facebook: formData.umum?.social?.facebook || '',
                url_instagram: formData.umum?.social?.instagram || '',
                url_google_maps: formData.umum?.contact?.googleMaps || '',
                nomor_whatsapp: formData.umum?.social?.whatsapp || '',
                alamat_lengkap: formData.umum?.contact?.address || '',
                // sertakan path logo jika sudah diupload (state di settings.umum.logos)
                logo_utama: this.settings?.umum?.logos?.main || null,
                logo_partner: this.settings?.umum?.logos?.partner || null
            };
            this.showLoading('Menyimpan pengaturan umum...');
            const resp = await this.makeRequest(updateUrl, { method:'POST', body: JSON.stringify(payload) });
            this.hideLoading();
            if (!resp?.success) throw new Error(resp?.message || resp?.error || 'Gagal menyimpan pengaturan umum');
            // Update local state untuk placeholder
            this.settings.umum.social.youtube = payload.url_youtube;
            this.settings.umum.social.facebook = payload.url_facebook;
            this.settings.umum.social.instagram = payload.url_instagram;
            this.settings.umum.social.whatsapp = payload.nomor_whatsapp;
            this.settings.umum.contact.address = payload.alamat_lengkap;
            this.settings.umum.contact.googleMaps = payload.url_google_maps;
            // Terapkan placeholder setelah save
            this.applyPlaceholdersUmum();
            if (showToast) this.showSuccess('Pengaturan umum tersimpan');
        } catch (e) {
            this.hideLoading();
            this.showError('Gagal menyimpan pengaturan umum: ' + (e?.message || e));
        }
    }

    async savePaymentSettings(showToast = true) {
        try {
            // Mutual exclusion: jika dinamis on -> statis off dan sebaliknya
            const dinamisToggle = document.getElementById('qrisDinamisToggle');
            const statisToggle = document.getElementById('qrisStatisToggle');
            if (dinamisToggle && statisToggle) {
                if (dinamisToggle.checked) statisToggle.checked = false;
                else if (statisToggle.checked) dinamisToggle.checked = false;
            }
            this.syncToggleStates();

            const formData = this.collectFormData();
            const bankListPayload = this.collectBankListFromUI();
            const updateUrl = `${this.BASE}api/pengaturan/update.php`;
            const payload = {
                rekening_bank_list: bankListPayload,
                qris_dinamis_enabled: !!formData.pembayaran?.qris_dinamis?.enabled,
                qris_statis_enabled: !!formData.pembayaran?.qris_statis?.enabled
            };
            console.log('[Pengaturan] Saving payment settings payload =>', payload);
            this.showLoading('Menyimpan pengaturan pembayaran...');
            const resp = await this.makeRequest(updateUrl, { method:'POST', body: JSON.stringify(payload) });
            this.hideLoading();
            console.log('[Pengaturan] Server response (payment save) =>', resp);
            if (!resp?.success) throw new Error(resp?.message || resp?.error || 'Gagal menyimpan pengaturan pembayaran');
            // Terapkan hasil server langsung ke state agar tidak hilang jika refreshPaymentToggles gagal ambil qris_dinamis
            try {
                if (resp.data?.qris_dinamis && this.settings?.pembayaran?.qris_dinamis) {
                    this.settings.pembayaran.qris_dinamis.enabled = (String(resp.data.qris_dinamis.status||'').toLowerCase() === 'aktif');
                }
                if (resp.data?.qris_statis && this.settings?.pembayaran?.qris_statis) {
                    this.settings.pembayaran.qris_statis.enabled = (String(resp.data.qris_statis.status||'').toLowerCase() === 'aktif');
                }
                // Update DOM segera
                const din = document.getElementById('qrisDinamisToggle');
                const sta = document.getElementById('qrisStatisToggle');
                if (din) din.checked = !!this.settings.pembayaran.qris_dinamis.enabled;
                if (sta) sta.checked = !!this.settings.pembayaran.qris_statis.enabled;
                this.syncToggleStates();
            } catch(errApply){ console.warn('[Pengaturan] Gagal apply immediate response state:', errApply); }
            if (showToast) this.showSuccess('Pengaturan pembayaran tersimpan');
            // Refresh toggle status from server (tanpa overwrite data umum)
            this.refreshPaymentToggles();
        } catch (e) {
            this.hideLoading();
            this.showError('Gagal menyimpan pengaturan pembayaran: ' + (e?.message || e));
        }
    }

    /**
     * Setup file upload handlers
     */
    setupFileUploads() {
        console.log('📁 Setting up file uploads...');

        // Logo uploads
        this.setupSingleFileUpload('logoMainInput', 'currentLogoMain', 'mainLogoFileName');
        this.setupSingleFileUpload('logoPartnerInput', 'currentLogoPartner', 'partnerLogoFileName');
        this.setupSingleFileUpload('qrCodeInput', 'currentQRCode', 'qrCodeFileName');

        // Hero images uploads
        this.setupSingleHeroUpload('hero1Input', 'currentHero1', 'hero_1', 'hero1FileName');
        this.setupSingleHeroUpload('hero2Input', 'currentHero2', 'hero_2', 'hero2FileName');
        this.setupSingleHeroUpload('hero3Input', 'currentHero3', 'hero_3', 'hero3FileName');

        // Bind delete hero buttons
        document.querySelectorAll('[data-delete-hero]').forEach(btn => {
            btn.addEventListener('click', () => {
                const slot = btn.getAttribute('data-delete-hero');
                this.confirmDeleteHero(slot);
            });
        });

        console.log('✅ File uploads setup completed');
    }

    async confirmDeleteHero(slot) {
        if (!['hero_1','hero_2','hero_3'].includes(slot)) return;
        const confirm = await Swal.fire({
            icon: 'warning',
            title: 'Hapus Gambar?',
            text: `Yakin hapus ${slot.replace('_',' ').toUpperCase()}?`,
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626'
        });
        if (!confirm.isConfirmed) return;
        this.deleteHero(slot);
    }

    async deleteHero(slot) {
        try {
            this.showLoading('Menghapus hero...');
            const resp = await this.makeRequest(`${this.BASE}api/pengaturan/delete-hero.php`, { method:'POST', body: JSON.stringify({ slot }) });
            this.hideLoading();
            console.log('[Pengaturan] deleteHero response =>', resp);
            if (!resp?.success) throw new Error(resp?.error || 'Gagal menghapus');
            if (this.settings?.umum?.heroes) this.settings.umum.heroes[slot] = null;
            const map = { hero_1:'currentHero1', hero_2:'currentHero2', hero_3:'currentHero3' };
            const containerId = map[slot];
            const el = document.getElementById(containerId);
            if (el) {
                el.innerHTML = '<span class="text-xs text-gray-400">Belum ada</span>';
            }
            this.showSuccess('Hero dihapus');
        } catch (e) {
            this.hideLoading();
            this.showError(e.message || 'Gagal menghapus hero');
        }
    }

    /**
     * Setup toggle switches for payment methods
     */
    setupToggleSwitches() {
        const configs = [
            { toggleId: 'qrisDinamisToggle', statusId: 'qrisDinamisStatus', settingsId: 'qrisDinamisSettings' },
            { toggleId: 'qrisStatisToggle', statusId: 'qrisStatisStatus', settingsId: 'qrisStatisSettings' }
        ];

        const applyState = (toggleEl, statusEl, settingsEl) => {
            const enabled = !!toggleEl.checked;
            if (statusEl) {
                statusEl.textContent = enabled ? 'Aktif' : 'Nonaktif';
                statusEl.classList.toggle('text-green-600', enabled);
                statusEl.classList.toggle('text-red-600', !enabled);
            }
            if (settingsEl) {
                settingsEl.style.display = enabled ? '' : 'none';
            }
        };

        configs.forEach(({ toggleId, statusId, settingsId }) => {
            const toggleEl = document.getElementById(toggleId);
            const statusEl = document.getElementById(statusId);
            const settingsEl = document.getElementById(settingsId);
            if (!toggleEl) return;
            applyState(toggleEl, statusEl, settingsEl);
            toggleEl.addEventListener('change', () => {
                if (toggleId === 'qrisDinamisToggle' && toggleEl.checked) {
                    const other = document.getElementById('qrisStatisToggle');
                    if (other) { other.checked = false; applyState(other, document.getElementById('qrisStatisStatus'), document.getElementById('qrisStatisSettings')); }
                } else if (toggleId === 'qrisStatisToggle' && toggleEl.checked) {
                    const other = document.getElementById('qrisDinamisToggle');
                    if (other) { other.checked = false; applyState(other, document.getElementById('qrisDinamisStatus'), document.getElementById('qrisDinamisSettings')); }
                }
                applyState(toggleEl, statusEl, settingsEl);
            });
        });

        console.log('✅ Toggle switches setup completed');
    }

    /**
     * Setup general form handlers (save button, keyboard shortcuts)
     */
    setupFormHandlers() {
        const saveLogo = document.getElementById('saveLogoSection');
        if (saveLogo) {
            saveLogo.addEventListener('click', (e)=>{ e.preventDefault(); this.saveGeneralSettings(); });
        }
        const saveSocial = document.getElementById('saveSocialSection');
        if (saveSocial) {
            saveSocial.addEventListener('click', (e)=>{ e.preventDefault(); this.saveGeneralSettings(); });
        }
        const saveLocation = document.getElementById('saveLocationSection');
        if (saveLocation) {
            saveLocation.addEventListener('click', (e)=>{ e.preventDefault(); this.saveGeneralSettings(); });
        }
        const savePayment = document.getElementById('savePaymentSettings');
        if (savePayment) {
            savePayment.addEventListener('click', (e)=>{ e.preventDefault(); this.savePaymentSettings(); });
        }
        const delLogoUtama = document.getElementById('deleteLogoUtamaBtn');
        if (delLogoUtama) delLogoUtama.addEventListener('click', ()=> this.deleteLogo('utama'));
        const delLogoPartner = document.getElementById('deleteLogoPartnerBtn');
        if (delLogoPartner) delLogoPartner.addEventListener('click', ()=> this.deleteLogo('partner'));
        document.addEventListener('keydown', (e)=>{ if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){ e.preventDefault(); const pembayaranActive=document.getElementById('contentPembayaran')?.classList.contains('active'); if(pembayaranActive) this.savePaymentSettings(); }});
    }

    async deleteLogo(slot){
        try {
            const confirm = await Swal.fire({icon:'warning',title:'Hapus Logo?',text:`Yakin hapus logo ${slot}?`,showCancelButton:true,confirmButtonText:'Hapus',confirmButtonColor:'#dc2626'});
            if(!confirm.isConfirmed) return;
            this.showLoading('Menghapus logo...');
            const resp = await this.makeRequest(`${this.BASE}api/pengaturan/delete-logo.php`,{method:'POST',body:JSON.stringify({slot})});
            this.hideLoading();
            if(!resp?.success) throw new Error(resp?.error||'Gagal hapus');
            if(slot==='utama'&&this.settings?.umum?.logos){this.settings.umum.logos.main=null; const el=document.getElementById('currentLogoMain'); if(el) el.innerHTML='<span class="text-xs text-gray-400">Belum ada</span>';}
            if(slot==='partner'&&this.settings?.umum?.logos){this.settings.umum.logos.partner=null; const el=document.getElementById('currentLogoPartner'); if(el) el.innerHTML='<span class="text-xs text-gray-400">Belum ada</span>';}
            this.showSuccess('Logo dihapus');
        }catch(e){this.hideLoading();this.showError(e.message||'Gagal hapus logo');}
    }

    async handleFileUpload(file, previewElement, fileNameId, inputType) {
        const validation = this.validateFile(file, inputType); if(!validation.valid){ this.showError(validation.error); return; }
        // progress modal
        let progressSwal; let progressBar;
        Swal.fire({title:`Upload ${file.name}`,html:'<div id="upBarContainer" style="width:100%;background:#eee;border-radius:4px;overflow:hidden"><div id="upBar" style="height:10px;width:0;background:#2563eb;transition:width .2s"></div></div><p id="upPct" class="mt-2 text-sm">0%</p>',allowOutsideClick:false,didOpen:()=>{progressBar=document.getElementById('upBar');}});
        try {
            let endpoint='', formField='', logoType=null; if(inputType==='logoMainInput'){endpoint=`${this.BASE}api/pengaturan/upload-logo.php`;formField='logo';logoType='utama';} else if(inputType==='logoPartnerInput'){endpoint=`${this.BASE}api/pengaturan/upload-logo.php`;formField='logo';logoType='partner';} else if(inputType==='qrCodeInput'){endpoint=`${this.BASE}api/pengaturan/upload-qris.php`;formField='qris';}
            const fd=new FormData(); fd.append(formField,file,file.name); if(logoType) fd.append('type',logoType);
            const response = await this.xhrUpload(endpoint, fd, (pct)=>{ if(progressBar){progressBar.style.width=pct+'%'; const pctEl=document.getElementById('upPct'); if(pctEl) pctEl.textContent=pct+'%'; }});
            Swal.close();
            if(!response||!response.success) throw new Error(response?.error||'Upload gagal');
            const returnedPath=response.data?.path; const fullUrl=returnedPath&&!/^https?:\/\//i.test(returnedPath)?`${this.BASE}${returnedPath}`:returnedPath;
            const img=previewElement.querySelector('img')||document.createElement('img'); img.src=fullUrl; img.alt='Preview'; img.className='max-w-full max-h-full object-contain rounded'; if(!previewElement.querySelector('img')){previewElement.innerHTML=''; previewElement.appendChild(img);} if(fileNameId){const fe=document.getElementById(fileNameId); if(fe){fe.textContent=`📁 ${file.name} (${this.formatFileSize(file.size)})`;fe.classList.remove('hidden');}}
            if(!this.settings.umum) this.settings.umum={}; if(!this.settings.umum.logos) this.settings.umum.logos={}; if(inputType==='logoMainInput'){this.settings.umum.logos.main=response.data?.filename||response.data?.path||null;} else if(inputType==='logoPartnerInput'){this.settings.umum.logos.partner=response.data?.filename||response.data?.path||null;} else if(inputType==='qrCodeInput'){ /* qris image */ }
            this.showSuccess('Upload berhasil');
        } catch(err){ Swal.close(); this.showError(err.message||'Upload gagal'); }
    }

    xhrUpload(url, formData, onProgress){
        return new Promise((resolve,reject)=>{ const xhr=new XMLHttpRequest(); xhr.open('POST',url,true); xhr.onreadystatechange=()=>{ if(xhr.readyState===4){ try{ const json=JSON.parse(xhr.responseText); resolve(json);}catch(e){reject(e);} } }; if(xhr.upload&&onProgress){ xhr.upload.onprogress=(e)=>{ if(e.lengthComputable){ const pct=Math.round((e.loaded/e.total)*100); onProgress(pct);} }; } xhr.onerror=()=>reject(new Error('Network error')); xhr.send(formData); });
    }

    /**
     * Get input value from multiple possible selectors
     */
    getFirstValue(selectors) {
        try {
            for (const sel of selectors) {
                const el = document.querySelector(sel);
                if (el) {
                    const v = (el.value ?? '').toString().trim();
                    if (v.length > 0) return v;
                }
            }
        } catch (_) {}
        return '';
    }

    /**
     * Setup tab navigation
     */
    setupTabNavigation() {
        console.log('🔧 Setting up tab navigation...');

        const tabUmum = document.getElementById('tabUmum');
        const tabPembayaran = document.getElementById('tabPembayaran');

        if (tabUmum) {
            tabUmum.addEventListener('click', () => {
                this.switchTab('umum');
            });
        }

        if (tabPembayaran) {
            tabPembayaran.addEventListener('click', () => {
                this.switchTab('pembayaran');
            });
        }

        // Set initial active tab
        this.switchTab('umum');

        console.log('✅ Tab navigation setup completed');
    }

    /**
     * Switch between tabs
     */
    switchTab(tabName) {
        console.log(`🔄 Switching to ${tabName} tab`);

        // Update button states
        const buttons = document.querySelectorAll('.tab-button');
        buttons.forEach(btn => {
            btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
            btn.classList.add('border-transparent', 'text-gray-500');
        });

        const activeButton = document.getElementById(`tab${tabName.charAt(0).toUpperCase() + tabName.slice(1)}`);
        if (activeButton) {
            activeButton.classList.add('active', 'border-blue-500', 'text-blue-600');
            activeButton.classList.remove('border-transparent', 'text-gray-500');
        }

        // Update content visibility
        const contents = document.querySelectorAll('.tab-content');
        contents.forEach(content => {
            content.classList.remove('active');
        });

        const activeContent = document.getElementById(`content${tabName.charAt(0).toUpperCase() + tabName.slice(1)}`);
        if (activeContent) {
            activeContent.classList.add('active');
        }

        this.currentTab = tabName;
    }


    /**
     * Handle hero image upload
     */
    async handleHeroUpload(file, previewEl, slot, fileNameId, inputId) {
        const validation = this.validateFile(file, inputId);
        if (!validation.valid) {
            this.showError(validation.error);
            return;
        }
        Swal.fire({title:`Upload ${slot.replace('_',' ').toUpperCase()}`,html:'<div style="width:100%;background:#eee;border-radius:4px;overflow:hidden"><div id="heroUpBar" style="height:10px;width:0;background:#16a34a;transition:width .2s"></div></div><p id="heroUpPct" class="mt-2 text-sm">0%</p>',allowOutsideClick:false,didOpen:()=>{}});
        const fd = new FormData(); fd.append('hero', file, file.name); fd.append('slot', slot);
        try {
            const resp = await this.xhrUpload(`${this.BASE}api/pengaturan/upload-hero.php`, fd, (pct)=>{ const bar=document.getElementById('heroUpBar'); if(bar) bar.style.width=pct+'%'; const pctEl=document.getElementById('heroUpPct'); if(pctEl) pctEl.textContent=pct+'%'; });
            Swal.close();
            if (!resp?.success) throw new Error(resp?.error || 'Upload gagal');
            if (!this.settings.umum.heroes) this.settings.umum.heroes = {};
            this.settings.umum.heroes[slot] = resp.data?.filename || null;
            const img = previewEl.querySelector('img') || document.createElement('img');
            img.src = `${this.BASE}assets/uploads/hero-images/${this.settings.umum.heroes[slot]}`;
            img.className = 'w-full h-full object-cover';
            if (!previewEl.querySelector('img')) { previewEl.innerHTML=''; previewEl.appendChild(img); }
            if (fileNameId) { const fe=document.getElementById(fileNameId); if(fe){ fe.textContent=`📁 ${file.name} (${this.formatFileSize(file.size)})`; fe.classList.remove('hidden'); } }
            this.showSuccess('Hero berhasil diupload');
        } catch(err){ Swal.close(); this.showError(err.message||'Upload gagal'); }
    }

    /**
     * Set input value helper
     */
    setInputValue(id, value) {
        const element = document.getElementById(id);
        if (element && typeof value !== 'undefined' && value !== null) {
            element.value = String(value);
        }
    }

    /**
     * Set logo preview helper
     */
    setLogoPreview(id, imagePath) {
        const element = document.getElementById(id);
        if (!element || !imagePath) return;
        const isAbsolute = /^https?:\/\//i.test(imagePath) || String(imagePath).startsWith('data:');
        let src;
        if (isAbsolute) {
            src = imagePath;
        } else {
            const looksLikeFileName = !String(imagePath).includes('/');
            src = looksLikeFileName
                ? `${this.BASE}assets/uploads/logo/${imagePath}`
                : `${this.BASE}${imagePath}`;
        }
        const img = element.querySelector('img') || document.createElement('img');
        img.src = src;
        img.alt = 'Logo Preview';
        img.className = 'max-w-full max-h-full object-contain rounded';
        if (!element.querySelector('img')) element.appendChild(img);
    }

    /**
     * Collect form data
     */
    collectFormData() {
        const formData = {
            umum: {
                social: {
                    youtube: this.getInputValue('youtubeUrl'),
                    facebook: this.getInputValue('facebookUrl'),
                    instagram: this.getInputValue('instagramUrl'),
                    whatsapp: this.getInputValue('whatsappNumber')
                },
                contact: {
                    address: this.getInputValue('address'),
                    googleMaps: this.getInputValue('googleMapsUrl')
                }
            },
            pembayaran: {
                qris_dinamis: {
                    enabled: this.getCheckboxValue('qrisDinamisToggle')
                    // merchantId & terminalId removed per requirement cleanup
                },
                qris_statis: {
                    enabled: this.getCheckboxValue('qrisStatisToggle')
                }
            }
        };

        console.log('📊 Collected form data:', formData);
        return formData;
    }

    /**
     * Populate form fields from this.settings and lastLoadedApiData
     */
    populateFormFields() {
        try {
        // General settings
        if (this.settings.umum) {
            this.setInputValue('youtubeUrl', this.settings.umum.social?.youtube);
            this.setInputValue('facebookUrl', this.settings.umum.social?.facebook);
            this.setInputValue('instagramUrl', this.settings.umum.social?.instagram);
            this.setInputValue('whatsappNumber', this.settings.umum.social?.whatsapp);

            this.setInputValue('address', this.settings.umum.contact?.address);
            this.setInputValue('googleMapsUrl', this.settings.umum.contact?.googleMaps);

            this.setLogoPreview('currentLogoMain', this.settings.umum.logos?.main);
            this.setLogoPreview('currentLogoPartner', this.settings.umum.logos?.partner);

            // apply placeholders for existing data
            this.applyPlaceholdersUmum();
        }

        // Payment toggles
        if (this.settings.pembayaran) {
            Object.entries(this.settings.pembayaran).forEach(([kode, settings]) => {
                const toggle = this.getToggleById?.(kode) || document.getElementById(`${kode}Toggle`);
                if (toggle && typeof settings?.enabled !== 'undefined') {
                    toggle.checked = !!settings.enabled;
                }
            });
        }

        // Tidak ada toggle bank global; toggle per item bank dirender dinamis

        // QRIS dinamis fields
        if (this.settings.pembayaran?.qris_dinamis) {
            // Inputs merchant/terminal have been removed; only toggle remains
            const toggle = document.getElementById('qrisDinamisToggle');
            if (toggle) toggle.checked = !!this.settings.pembayaran.qris_dinamis.enabled;
        }

        // QRIS statis toggle
        if (this.settings.pembayaran?.qris_statis) {
            const stToggle = document.getElementById('qrisStatisToggle');
            if (stToggle) stToggle.checked = !!this.settings.pembayaran.qris_statis.enabled;
        }

        // QRIS statis preview from API
        if (this.lastLoadedApiData?.qris_statis?.gambar_qris) {
            const { gambar_qris } = this.lastLoadedApiData.qris_statis;
            const container = document.getElementById('currentQRCode');
            if (container) {
                let src;
                if (/^https?:\/\//i.test(gambar_qris)) {
                    src = gambar_qris;
                } else {
                    const looksLikeFileName = !String(gambar_qris).includes('/');
                    src = looksLikeFileName
                        ? `${this.BASE}assets/uploads/qris-statis/${gambar_qris}`
                        : `${this.BASE}${gambar_qris}`;
                }
                const img = container.querySelector('img') || document.createElement('img');
                img.src = src;
                img.alt = 'QRIS Statis';
                img.className = 'max-w-full max-h-full object-contain rounded';
                if (!container.querySelector('img')) container.appendChild(img);
            }
        }

        // Hero images previews
        const setHero = (id, fileName) => {
            const el = document.getElementById(id);
            if (!el) return;
            if (fileName) {
                const img = el.querySelector('img') || document.createElement('img');
                img.src = `${this.BASE}assets/uploads/hero-images/${fileName}`;
                img.className = 'w-full h-full object-cover';
                if (!el.querySelector('img')) {
                    el.innerHTML = '';
                    el.appendChild(img);
                }
            }
        };
        setHero('currentHero1', this.settings?.umum?.heroes?.hero_1);
        setHero('currentHero2', this.settings?.umum?.heroes?.hero_2);
        setHero('currentHero3', this.settings?.umum?.heroes?.hero_3);

    // Sinkronkan UI status & visibility (langsung dari tabel qris_*)
    this.syncToggleStates();

        console.log('✅ Form fields populated successfully');
        } catch (error) {
            console.error('❌ Failed to populate form fields:', error);
        }
    }

    /**
     * Sinkronkan label status (Aktif/Nonaktif) dan visibility section
     * sesuai posisi toggle saat ini. Dipanggil setelah loadSettings/populate.
     */
    syncToggleStates() {
        const configs = [
            { toggleId: 'qrisDinamisToggle', statusId: 'qrisDinamisStatus', settingsId: 'qrisDinamisSettings' },
            { toggleId: 'qrisStatisToggle', statusId: 'qrisStatisStatus', settingsId: 'qrisStatisSettings' },
            // Toggle rekening bank dikelola per-item saat render
        ];

        configs.forEach(({ toggleId, statusId, settingsId }) => {
            const toggleEl = document.getElementById(toggleId);
            const statusEl = document.getElementById(statusId);
            const settingsEl = document.getElementById(settingsId);
            if (!toggleEl) return;
            const enabled = !!toggleEl.checked;
            if (statusEl) {
                statusEl.textContent = enabled ? 'Aktif' : 'Nonaktif';
                statusEl.classList.toggle('text-green-600', enabled);
                statusEl.classList.toggle('text-red-600', !enabled);
            }
            if (settingsEl) {
                settingsEl.style.display = enabled ? '' : 'none';
            }
        });
    }

    /**
     * Render daftar rekening bank dinamis pada container di view
     */
    renderBankList(list) {
        const container = document.getElementById('bankListContainer');
        if (!container) return;
        container.innerHTML = '';

        const makeItem = (item, index) => {
            const metode_id = item.metode_id ?? '';
            const rekening_id = item.rekening_id ?? '';
            const metode_nama = item.metode_nama ?? item.nama_bank ?? 'Bank';
            const metode_status = (item.metode_status || '').toLowerCase();
            const nama_rekening = item.nama_rekening ?? '';
            const nomor_rekening = item.nomor_rekening ?? '';
            const rekening_status = (item.rekening_status || '').toLowerCase();
            const metodeAktif = metode_status === 'aktif';
            const hasRekening = !!rekening_id;
            // Toggle status rekening kembali ditampilkan, namun hanya aktif bila metode aktif (dua-level)
            let rekeningEnabled = rekening_status === 'aktif';
            if (!hasRekening && metodeAktif) rekeningEnabled = true;

            const wrapper = document.createElement('div');
            wrapper.className = 'p-4 border rounded-md';
            wrapper.dataset.index = String(index);
            wrapper.innerHTML = `
                <input type="hidden" class="metode-id" value="${metode_id}">
                <input type="hidden" class="rekening-id" value="${rekening_id}">
                <input type="hidden" class="metode-status" value="${metode_status}">
                <div class="flex items-center justify-between mb-3">
                    <div class="text-sm font-medium text-gray-800">${metode_nama}</div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs ${metodeAktif ? 'text-green-600' : 'text-red-600'}">Metode: ${metodeAktif ? 'Aktif' : 'Nonaktif'}</span>
                        <label class="toggle-switch ${metodeAktif ? '' : 'opacity-50 cursor-not-allowed'}" title="Status rekening (terkunci jika metode nonaktif)">
                            <input type="checkbox" class="bank-enabled" ${rekeningEnabled ? 'checked' : ''} ${metodeAktif ? '' : 'disabled'}>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Nama Rekening</label>
                        <input type="text" class="nama-rekening block w-full px-3 py-2 border border-gray-300 rounded-md" value="${nama_rekening}" ${metodeAktif ? '' : 'disabled'}>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Nomor Rekening</label>
                        <input type="text" inputmode="numeric" pattern="\\d*" class="nomor-rekening block w-full px-3 py-2 border border-gray-300 rounded-md" value="${nomor_rekening}" ${metodeAktif ? '' : 'disabled'}>
                    </div>
                </div>
            `;
            container.appendChild(wrapper);

            // Enforce numeric-only for nomor rekening
            const nr = wrapper.querySelector('.nomor-rekening');
            if (nr) {
                nr.addEventListener('input', () => {
                    const digits = nr.value.replace(/[^0-9]/g, '');
                    if (nr.value !== digits) nr.value = digits;
                });
                // Prevent paste non-digit
                nr.addEventListener('paste', (e) => {
                    const text = (e.clipboardData || window.clipboardData).getData('text');
                    if (/[^0-9]/.test(text)) {
                        e.preventDefault();
                        const cleaned = text.replace(/[^0-9]/g, '');
                        const start = nr.selectionStart || 0;
                        const end = nr.selectionEnd || 0;
                        nr.value = nr.value.slice(0, start) + cleaned + nr.value.slice(end);
                        nr.setSelectionRange(start + cleaned.length, start + cleaned.length);
                    }
                });
            }
        };

        (list || []).forEach((item, idx) => makeItem(item, idx));
    }

    /**
     * Kumpulkan daftar rekening dari UI menjadi payload
     */
    collectBankListFromUI() {
        const container = document.getElementById('bankListContainer');
        if (!container) return [];
        const items = Array.from(container.querySelectorAll('[data-index]'));
        return items.map(el => {
            const metode_id = el.querySelector('.metode-id')?.value || null;
            const rekening_id = el.querySelector('.rekening-id')?.value || null;
            const metode_status = (el.querySelector('.metode-status')?.value || '').toLowerCase();
            const nama_rekening = el.querySelector('.nama-rekening')?.value?.trim() || '';
            const nomor_rekening = el.querySelector('.nomor-rekening')?.value?.trim() || '';
            const payload = {
                metode_id: metode_id ? parseInt(metode_id) : null,
                rekening_id: rekening_id ? parseInt(rekening_id) : null,
                nama_rekening,
                nomor_rekening
            };
            // Dua-level: hanya kirim enabled jika metode aktif dan toggle tersedia
            if (metode_status === 'aktif') {
                const togg = el.querySelector('.bank-enabled');
                if (togg) payload.enabled = !!togg.checked;
            }
            return payload;
        });
    }

    /**
     * Muat kategori ke dropdown dan bind tombol tambah
     */
    async loadCategories() {
        try {
            const dd = document.getElementById('kategoriDropdown');
            if (!dd) return;
            dd.innerHTML = '<option value="">Memuat...</option>';

            const res = await this.makeRequest(`${this.BASE}api/kategori/list.php`, { method: 'GET' });
            const rows = res?.data || [];
            dd.innerHTML = '<option value="">-- Pilih Kategori --</option>' + rows.map(r => `<option value="${r.id}">${r.nama_kategori}</option>`).join('');

            // Bind add button
            const addBtn = document.getElementById('addKategoriBtn');
            const input = document.getElementById('kategoriBaru');
            if (addBtn && input) {
                addBtn.onclick = async () => {
                    try {
                        const name = input.value.trim();
                        if (!name) {
                            this.showError('Nama kategori tidak boleh kosong');
                            return;
                        }
                        const resp = await this.makeRequest(`${this.BASE}api/kategori/create.php`, {
                            method: 'POST',
                            body: JSON.stringify({ nama_kategori: name })
                        });
                        if (!resp?.success) throw new Error(resp?.message || 'Gagal menambah kategori');
                        input.value = '';
                        this.showSuccess('Kategori ditambahkan');
                        await this.loadCategories();
                    } catch (e) {
                        this.showError(e.message || 'Gagal menambah kategori');
                    }
                };
            }

            // Bind delete button
            const delBtn = document.getElementById('deleteKategoriBtn');
            if (delBtn) {
                delBtn.onclick = async () => {
                    try {
                        const id = dd.value;
                        const text = dd.options && dd.selectedIndex > -1 ? dd.options[dd.selectedIndex].text : '';
                        if (!id) {
                            this.showInfo('Silakan pilih kategori yang akan dihapus');
                            return;
                        }
                        const confirm = await Swal.fire({
                            icon: 'warning',
                            title: 'Hapus Kategori?',
                            html: `Anda yakin ingin menghapus kategori <b>${text}</b>? Tindakan ini tidak dapat dibatalkan.`,
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Hapus',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#dc2626'
                        });
                        if (!confirm.isConfirmed) return;

                        this.showLoading('Menghapus kategori...');
                        let resp;
                        try {
                            resp = await this.makeRequest(`${this.BASE}api/kategori/delete.php`, {
                                method: 'DELETE',
                                body: JSON.stringify({ id: parseInt(id, 10) })
                            });
                        } catch (_) {
                            resp = await this.makeRequest(`${this.BASE}api/kategori/delete.php`, {
                                method: 'POST',
                                body: JSON.stringify({ id: parseInt(id, 10), _method: 'DELETE' })
                            });
                        }
                        this.hideLoading();
                        if (!resp?.success) throw new Error(resp?.message || 'Gagal menghapus kategori');
                        this.showSuccess('Kategori dihapus');
                        await this.loadCategories();
                    } catch (e) {
                        this.hideLoading();
                        this.showError(e?.message || 'Gagal menghapus kategori');
                    }
                };
            }
        } catch (e) {
            console.error('loadCategories error', e);
        }
    }

    /**
     * Simpan semua pengaturan ke database
     */
    // Old monolithic saveAllSettings removed (per-tab saves used). Keep thin wrapper if some code still calls it.
    async saveAllSettings() { return this.saveGeneralSettings(false).then(()=> this.savePaymentSettings(false)); }

    // Terapkan placeholder untuk tab umum (gunakan attribute placeholder agar user lihat data lama tanpa mengisi ulang)
    applyPlaceholdersUmum() {
        const map = [
            { id: 'youtubeUrl', val: this.settings?.umum?.social?.youtube },
            { id: 'facebookUrl', val: this.settings?.umum?.social?.facebook },
            { id: 'instagramUrl', val: this.settings?.umum?.social?.instagram },
            { id: 'whatsappNumber', val: this.settings?.umum?.social?.whatsapp },
            { id: 'address', val: this.settings?.umum?.contact?.address },
            { id: 'googleMapsUrl', val: this.settings?.umum?.contact?.googleMaps }
        ];
        map.forEach(({id,val}) => {
            const el = document.getElementById(id);
            if (el && val) {
                // Jangan timpa value kalau user sedang edit; hanya set placeholder jika field kosong
                if (!el.value) el.value = '';
                el.setAttribute('placeholder', val);
            }
        });
    }

    /**
     * Validate upload file by type (images only, 2MB limit)
     */
    validateFile(file, inputType) {
        if (!file) return { valid: false, error: 'File tidak ditemukan' };
        const maxSize = 2 * 1024 * 1024; // 2MB
        if (file.size > maxSize) {
            return { valid: false, error: 'Ukuran file terlalu besar (maks 2MB)' };
        }
        const allowed = ['jpg','jpeg','png','gif','svg','webp'];
        const ext = String(file.name).split('.').pop().toLowerCase();
        if (!allowed.includes(ext)) {
            return { valid: false, error: 'Format file tidak didukung' };
        }
        return { valid: true };
    }

    /**
     * Get input value
     */
    getInputValue(id) {
        const element = document.getElementById(id);
        return element ? element.value.trim() : '';
    }

    /**
     * Get checkbox value
     */
    getCheckboxValue(id) {
        const element = document.getElementById(id);
        return element ? element.checked : false;
    }

    /**
     * Format file size
     */
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    /**
     * Extract filename from a URL or path
     */
    getFileNameFromUrl(url) {
        if (!url) return null;
        try {
            // Remove BASE prefix if exists
            const base = this.BASE || '';
            let cleaned = url;
            if (base && cleaned.startsWith(base)) cleaned = cleaned.slice(base.length);
            // If it's a full URL, new URL() will work
            try {
                const u = new URL(cleaned, window.location.origin);
                cleaned = u.pathname;
            } catch (_) {}
            const parts = cleaned.split('/').filter(Boolean);
            return parts.length ? parts[parts.length - 1] : cleaned;
        } catch (_) {
            const parts = String(url).split('/').filter(Boolean);
            return parts.length ? parts[parts.length - 1] : String(url);
        }
    }

    /**
     * Show loading state
     */
    showLoading(message = 'Memproses...') {
        Swal.fire({
            title: message,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    }

    /**
     * Hide loading state
     */
    hideLoading() {
        Swal.close();
    }

    /**
     * Show success notification
     */
    showSuccess(message) {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: message,
            timer: 3000,
            showConfirmButton: false
        });
    }

    /**
     * Show error notification
     */
    showError(message) {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: message,
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc2626'
        });
    }

    /**
     * Show info notification
     */
    showInfo(message) {
        Swal.fire({
            icon: 'info',
            title: 'Info',
            text: message,
            timer: 2000,
            showConfirmButton: false
        });
    }

    // Refresh only payment toggles (dinamis/statis) from server, preserving umum form edits
    async refreshPaymentToggles() {
        try {
            const resp = await this.makeRequest(`${this.BASE}api/pengaturan/get.php`, { method: 'GET' });
            if (!resp?.success) return;
            const qd = resp.data?.qris_dinamis;
            const qs = resp.data?.qris_statis;
            console.log('[Pengaturan] refreshPaymentToggles() fetched =>', { raw_qris_dinamis: qd, raw_qris_statis: qs });
            if (qd && this.settings?.pembayaran?.qris_dinamis) {
                // Prioritaskan kolom status langsung agar tidak tergantung ketepatan timestamp
                const newVal = (String(qd.status||'').toLowerCase() === 'aktif');
                const oldVal = this.settings.pembayaran.qris_dinamis.enabled;
                this.settings.pembayaran.qris_dinamis.enabled = newVal;
                console.log('[Pengaturan] qris_dinamis enabled (old -> new):', oldVal, '->', newVal);
            }
            if (qs && this.settings?.pembayaran?.qris_statis) {
                const newValS = (String(qs.status||'').toLowerCase() === 'aktif');
                const oldValS = this.settings.pembayaran.qris_statis.enabled;
                this.settings.pembayaran.qris_statis.enabled = newValS;
                console.log('[Pengaturan] qris_statis enabled (old -> new):', oldValS, '->', newValS);
            }
            const din = document.getElementById('qrisDinamisToggle');
            const sta = document.getElementById('qrisStatisToggle');
            if (din) {
                const checkedVal = !!this.settings.pembayaran.qris_dinamis.enabled;
                if (din.checked !== checkedVal) {
                    console.log('[Pengaturan] Applying qrisDinamisToggle.checked =', checkedVal);
                    din.checked = checkedVal;
                }
            }
            if (sta) {
                const checkedValS = !!this.settings.pembayaran.qris_statis.enabled;
                if (sta.checked !== checkedValS) {
                    console.log('[Pengaturan] Applying qrisStatisToggle.checked =', checkedValS);
                    sta.checked = checkedValS;
                }
            }
            this.syncToggleStates();
            // Update label status secara eksplisit
            const dStatusEl=document.getElementById('qrisDinamisStatus');
            const sStatusEl=document.getElementById('qrisStatisStatus');
            if (dStatusEl){ const en=!!this.settings.pembayaran.qris_dinamis.enabled; dStatusEl.textContent=en?'Aktif':'Nonaktif'; dStatusEl.classList.toggle('text-green-600',en); dStatusEl.classList.toggle('text-red-600',!en);}
            if (sStatusEl){ const en=!!this.settings.pembayaran.qris_statis.enabled; sStatusEl.textContent=en?'Aktif':'Nonaktif'; sStatusEl.classList.toggle('text-green-600',en); sStatusEl.classList.toggle('text-red-600',!en);}
            console.log('[Pengaturan] refreshPaymentToggles() final applied states =>', {
                qris_dinamis_enabled: this.settings.pembayaran.qris_dinamis.enabled,
                qris_statis_enabled: this.settings.pembayaran.qris_statis.enabled,
                dom_dinamis_checked: din?.checked,
                dom_statis_checked: sta?.checked
            });
        } catch (_) {}
    }

    /**
     * Cleanup
     */
    cleanup() {
        console.log('🧹 Cleaning up PengaturanManager...');
        super.cleanup();
    }
}

// Export to window for debugging
if (typeof window !== 'undefined') {
    window.PengaturanManager = PengaturanManager;
}
