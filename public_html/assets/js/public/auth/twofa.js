// assets/js/public/auth/twofa.js
(function(){
  'use strict';

  const TwoFAConfig = Object.freeze({
    MAX_VERIFICATION_ATTEMPTS: 3,
    SESSION_TIMEOUT: 600000,
    LOCKOUT_DURATION: 900000,
    CODE_LENGTH: 6,
    DELAY_BETWEEN_REQUESTS: 1000,
    AUTO_REFRESH_INTERVAL: 30000
  });

  class TwoFAAuthentication {
    constructor() {
      const ssEl = document.getElementById('server_session_start');
      this.sessionStart = ssEl ? parseInt(ssEl.value, 10) : Date.now();
      this.attemptCount = parseInt(sessionStorage.getItem('2faAttempts') || '0');
      this.isLocked = false;
      this.lastSubmission = 0;
      this.countdownTimer = null;

      this.initializeSecurity();
      this.startSessionCountdown();
      this.bindEvents();
    }

    buildUrl(path){
      const clean = String(path||'').replace(/^\/+/, '');
      // Gunakan BASE_URL untuk route aplikasi (bukan assetUrl yang khusus static assets)
      try {
        const base = String(window.BASE_URL || '').replace(/\/$/, '');
        if (base) return `${base}/${clean}`;
      } catch(_) {}
      const origin = (typeof window !== 'undefined' && window.location && window.location.origin) ? window.location.origin : '';
      return `${origin}/${clean}`;
    }

    initializeSecurity(){
      const elapsed = Date.now() - this.sessionStart;
      if (elapsed > TwoFAConfig.SESSION_TIMEOUT){
        this.expireSession();
        return;
      }
      if (this.attemptCount >= TwoFAConfig.MAX_VERIFICATION_ATTEMPTS){
        this.showRateLimit();
      }
    }

    bindEvents(){
      const form = document.getElementById('twoFactorForm');
      const codeInput = document.getElementById('verification_code');
      const backupCodeBtn = document.getElementById('backupCodeBtn');
      const logoutBtn = document.getElementById('logoutBtn');

      form?.addEventListener('submit', (e)=>this.handleFormSubmit(e));
      codeInput?.addEventListener('input', (e)=>this.validateCode(e.target.value));
      codeInput?.addEventListener('paste', (e)=>this.handlePaste(e));
      backupCodeBtn?.addEventListener('click', ()=>this.showBackupCodeInput());
      logoutBtn?.addEventListener('click', ()=>this.handleLogout());
      codeInput?.focus();
    }

    validateCode(code){
      const codeInput = document.getElementById('verification_code');
      const verifyButton = document.getElementById('verifyButton');
      const codeCheck = document.getElementById('code-check');
      const codeError = document.getElementById('code-error');
      const feedback = document.getElementById('code-feedback');

      const clean = (code||'').replace(/[^0-9]/g,'');
      if (clean !== code) codeInput.value = clean;
      const isValid = /^[0-9]{6}$/.test(clean);
      const isComplete = clean.length === 6;

      if (isComplete){
        if (isValid){
          this.showValidation(codeCheck, codeError, true);
          if (verifyButton) verifyButton.disabled = false;
          this.hideMessage(feedback);
        } else {
          this.showValidation(codeCheck, codeError, false);
          if (verifyButton) verifyButton.disabled = true;
          this.showMessage(feedback,'Kode harus berupa 6 digit angka','error');
        }
      } else {
        this.hideValidation(codeCheck, codeError);
        if (verifyButton) verifyButton.disabled = true;
        this.hideMessage(feedback);
      }

      if (isComplete && isValid && !this.isLocked){
        setTimeout(()=>{ document.getElementById('twoFactorForm')?.dispatchEvent(new Event('submit')); }, 300);
      }
    }

    handlePaste(e){
      e.preventDefault();
      const paste = (e.clipboardData || window.clipboardData).getData('text');
      const clean = paste.replace(/[^0-9]/g,'').substring(0,6);
      if (clean){
        document.getElementById('verification_code').value = clean;
        this.validateCode(clean);
      }
    }

    async handleFormSubmit(e){
      e.preventDefault();
      if (this.isLocked){ this.showAlert('Terlalu banyak percobaan. Silakan tunggu.', 'error'); return; }
      const now = Date.now();
      if (now - this.lastSubmission < TwoFAConfig.DELAY_BETWEEN_REQUESTS){
        this.showAlert('Tunggu sebentar sebelum mencoba lagi', 'warning');
        return;
      }
      this.lastSubmission = now;

      const formData = new FormData(e.target);
      const code = formData.get('verification_code');
      if (!this.validateCodeFormat(code)) { this.showAlert('Format kode tidak valid','error'); return; }

      this.setLoading(true);
      try {
        await this.addRandomDelay();
        if (!window.ApiClient) { throw { status: 500, message: 'ApiClient tidak tersedia' }; }
        try {
          const csrf2fa = (document.getElementById('csrf_token_2fa')?.value) || '';
          const result = await window.ApiClient.postJson(
            'auth/verify-2fa.php',
            { verification_code: code, csrf_token_2fa: csrf2fa }
          );
          if (result && (result.success === true || result.status === 'success')) {
            await this.handleSuccessfulVerification(result);
          } else {
            await this.handleFailedVerification(result || {});
          }
        } catch (err) {
          const status = err?.status || 0;
          const result = (err && typeof err.details === 'object') ? err.details : null;
          if (status === 400) {
            this.showAlert('Format kode tidak valid. Pastikan 6 digit angka.', 'error');
          } else if (status === 401) {
            await this.handleFailedVerification(result || {});
          } else if (status === 429) {
            this.showRateLimit();
            this.showAlert('Terlalu banyak percobaan. Coba lagi nanti.', 'warning');
          } else if (status === 403) {
            this.showAlert('CSRF token tidak valid. Muat ulang halaman.', 'error');
          } else {
            await this.handleFailedVerification(result || {});
          }
        }
      } catch(err){
        this.showAlert('Terjadi kesalahan sistem. Silakan coba lagi.', 'error');
      } finally {
        this.setLoading(false);
      }
    }

    async handleSuccessfulVerification(result){
      sessionStorage.removeItem('2faAttempts');
      sessionStorage.removeItem('2faSessionStart');
      // Simpan token dari hasil verifikasi 2FA
      try {
        const data = (result && result.data) ? result.data : result;
        const accessToken = data && data.access_token;
        const refreshToken = data && data.refresh_token;
        const expiresIn = data && data.expires_in;
        if (accessToken) {
          try { localStorage.setItem('auth_token', accessToken); } catch(_){ }
          try {
            const parts = [
              `auth_token=${encodeURIComponent(accessToken)}`,
              'Path=/',
              'SameSite=Lax'
            ];
            if (expiresIn && Number(expiresIn) > 0) {
              const exp = new Date(Date.now() + Number(expiresIn)*1000);
              parts.push('Expires=' + exp.toUTCString());
            }
            document.cookie = parts.join('; ');
          } catch(_){ }
        }
        if (refreshToken) {
          try { localStorage.setItem('refresh_token', refreshToken); } catch(_){ }
        }
      } catch(_){ }
      if (window.Swal){
        await Swal.fire({ icon:'success', title:'Verifikasi Berhasil!', text:'Anda akan diarahkan ke dashboard...', timer:2000, timerProgressBar:true, showConfirmButton:false, allowOutsideClick:false });
      }
      sessionStorage.setItem('recent_login_time', Date.now().toString());
      const redirectUrl = result?.data?.redirect_url || this.buildUrl('set');
      window.location.href = redirectUrl;
    }

    async handleFailedVerification(result){
      this.attemptCount++;
      sessionStorage.setItem('2faAttempts', String(this.attemptCount));
      const remaining = TwoFAConfig.MAX_VERIFICATION_ATTEMPTS - this.attemptCount;
      const errorMessage = result?.message || 'Kode tidak valid';

      if (remaining > 0){
        if (window.Swal){
          await Swal.fire({ icon:'error', title:'Kode Tidak Valid', text:`${errorMessage}\nPercobaan tersisa: ${remaining}`, confirmButtonText:'Coba Lagi', confirmButtonColor:'#ef4444' });
        }
        const el = document.getElementById('verification_code');
        if (el){ el.value=''; el.focus(); }
      } else {
        this.showRateLimit();
        if (window.Swal){
          await Swal.fire({ icon:'error', title:'Terlalu Banyak Percobaan', text:'Akun Anda telah dikunci sementara untuk keamanan.', confirmButtonText:'Keluar', confirmButtonColor:'#ef4444', allowOutsideClick:false });
        }
        this.handleLogout();
      }
    }

    validateCodeFormat(code){ return /^[0-9]{6}$/.test(String(code||'')); }

    showRateLimit(){
      this.isLocked = true;
      document.getElementById('rate-limit-warning-2fa')?.classList.remove('hidden');
      const input = document.getElementById('verification_code');
      const btn = document.getElementById('verifyButton');
      if (input) input.disabled = true;
      if (btn) btn.disabled = true;
    }

    startSessionCountdown(){
      const el = document.getElementById('session-countdown');
      if (!el) return;
      const tick = ()=>{
        const remaining = Math.max(0, TwoFAConfig.SESSION_TIMEOUT - (Date.now() - this.sessionStart));
        if (remaining <= 0){ this.expireSession(); return; }
        const m = Math.floor(remaining/60000); const s = Math.floor((remaining%60000)/1000);
        el.textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
        if (remaining <= 60000){ const parent = el.parentElement; parent?.classList.add('bg-red-50'); parent?.classList.remove('bg-blue-50'); el.classList.add('text-red-700'); el.classList.remove('text-blue-700'); }
      };
      tick();
      this.countdownTimer = setInterval(tick, 1000);
    }

    expireSession(){
      clearInterval(this.countdownTimer);
      if (window.Swal){
        Swal.fire({ icon:'warning', title:'Sesi Berakhir', text:'Sesi verifikasi telah berakhir. Silakan login ulang.', confirmButtonText:'Login Ulang', allowOutsideClick:false }).then(()=>{ window.location.href = this.buildUrl('req-init50-login1'); });
      } else {
        window.location.href = this.buildUrl('req-init50-login1');
      }
    }

    async showBackupCodeInput(){
      if (!window.Swal) return;
      const { value: backupCode } = await Swal.fire({
        title:'Kode Cadangan',
        text:'Masukkan salah satu kode cadangan 8 digit angka:',
        input:'text',
        inputAttributes:{ maxlength:8, pattern:'[0-9]{8}', placeholder:'12345678', inputmode:'numeric' },
        showCancelButton:true,
        confirmButtonText:'Verifikasi',
        cancelButtonText:'Batal',
        inputValidator:(v)=>{
          if(!v) return 'Kode cadangan harus diisi';
          if(!/^[0-9]{8}$/.test(v)) return 'Kode cadangan harus 8 digit angka';
        }
      });
      if (backupCode) this.processBackupCode(backupCode);
    }

    async processBackupCode(backupCode){
      this.setLoading(true);
      try{
        const formData = new FormData();
        // Normalisasi ke hanya digit agar sesuai implementasi backend (8 digit numeric)
        const normalized = String(backupCode).replace(/\D+/g,'').slice(0,8);
        formData.append('backup_code', normalized);
        // Ambil CSRF token dari beberapa sumber (id csrf_token_2fa, lalu meta, lalu id csrf_token)
        let csrf = '';
        const el2 = document.getElementById('csrf_token_2fa');
        if (el2 && el2.value) csrf = el2.value;
        if (!csrf){
          const meta = document.querySelector('meta[name="csrf-token"]');
          if (meta) csrf = meta.getAttribute('content') || '';
        }
        if (!csrf){
          const el = document.getElementById('csrf_token');
          if (el && el.value) csrf = el.value;
        }
        formData.append('csrf_token_2fa', csrf);
        if (!window.ApiClient) { throw { status: 500, message: 'ApiClient tidak tersedia' }; }
        try {
          const result = await window.ApiClient.postForm(window.location.href, formData);
          if (result && (result.status === 'success' || result.success === true)){
            await this.handleSuccessfulVerification(result);
            return;
          }
          // Jika server mengembalikan non-200, akan masuk catch dengan err.status terisi
          this.showAlert((result && result.message) || 'Kode cadangan tidak valid atau sudah digunakan.', 'error');
        } catch (err) {
          const status = err?.status || 0;
          const result = (err && typeof err.details === 'object') ? err.details : null;
          if (status === 429){ this.showRateLimit(); this.showAlert('Terlalu banyak percobaan. Coba lagi nanti.', 'warning'); }
          else if (status === 400){ this.showAlert(result?.message || 'Format kode cadangan tidak valid.', 'error'); }
          else if (status === 401){ await this.handleFailedVerification(result || {}); }
          else if (status === 403){ this.showAlert('CSRF token tidak valid. Muat ulang halaman.', 'error'); }
          else {
            this.showAlert((result && result.message) || err.message || 'Kode cadangan tidak valid atau sudah digunakan.', 'error');
          }
        }
      } catch(err){ this.showAlert('Terjadi kesalahan sistem.', 'error'); }
      finally { this.setLoading(false); }
    }

    handleLogout(){
      if (window.Swal){
        Swal.fire({ title:'Keluar dari Sistem?', text:'Anda akan kembali ke halaman login', icon:'question', showCancelButton:true, confirmButtonText:'Ya, Keluar', cancelButtonText:'Batal', confirmButtonColor:'#ef4444' }).then((r)=>{ if (r.isConfirmed){ sessionStorage.clear(); window.location.href = this.buildUrl('req-init50-logout'); }});
      } else {
        sessionStorage.clear(); window.location.href = this.buildUrl('req-init50-logout');
      }
    }

    setLoading(loading){
      const btn = document.getElementById('verifyButton');
      const txt = document.getElementById('verifyButtonText');
      const icon = document.getElementById('verifyLoadingIcon');
      const input = document.getElementById('verification_code');
      if (loading){ if (btn) btn.disabled = true; if (txt) txt.textContent = 'Memverifikasi...'; icon?.classList.remove('hidden'); if (input) input.disabled = true; }
      else { if (btn) btn.disabled = false; if (txt) txt.textContent = 'Verifikasi'; icon?.classList.add('hidden'); if (input) input.disabled = false; }
    }

    showValidation(check, err, ok){ check?.classList.toggle('hidden', !ok); err?.classList.toggle('hidden', ok); }
    hideValidation(check, err){ check?.classList.add('hidden'); err?.classList.add('hidden'); }

    showMessage(el, msg, type){ if(!el) return; el.textContent = msg; el.classList.remove('hidden'); el.className = el.className.replace(/text-(red|green|yellow)-600/g,''); if(type==='error') el.classList.add('text-red-600'); else if(type==='success') el.classList.add('text-green-600'); else if(type==='warning') el.classList.add('text-yellow-600'); }
    hideMessage(el){ el?.classList.add('hidden'); }

    showAlert(message, type){ if (!window.Swal) return; Swal.fire({ icon: ['success','error','warning','info','question'].includes(type)?type:'info', title: type==='error'?'Kesalahan': type==='warning'?'Perhatian': type==='success'?'Berhasil':'Info', text: String(message||''), confirmButtonText:'OK' }); }

    async addRandomDelay(){ return new Promise(r=>setTimeout(r, Math.random()*1000+500)); }
  }

  document.addEventListener('DOMContentLoaded', ()=>{ try{ new TwoFAAuthentication(); }catch(e){} });
})();
