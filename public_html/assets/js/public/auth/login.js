    function getCsrfToken(){
      const el = document.querySelector('meta[name="csrf-token"]');
      return el ? el.getAttribute('content') : '';
    }
// assets/js/public/auth/login.js
// Secure Login Page JS (extracted from masuk.php)
(function(){
  'use strict';

  const SecurityConfig = Object.freeze({
    MAX_LOGIN_ATTEMPTS: 5,
    LOCKOUT_DURATION: 900000,
    MIN_PASSWORD_LENGTH: 6,
    MAX_USERNAME_LENGTH: 50,
    DELAY_BETWEEN_REQUESTS: 1000,
    PASSWORD_VISIBLE_WARNING_DELAY: 30000,
    DEMO_MODE: false
  });

  class LoginSecurity {
    constructor() {
      this.attemptCount = parseInt(localStorage.getItem('loginAttempts') || '0');
      this.lastAttempt = parseInt(localStorage.getItem('lastLoginAttempt') || '0');
      this.isLocked = false;
      this.lastSubmission = 0;
      this.passwordVisibleTimer = null;
      this.pendingCaptcha = null; // { captcha_id, prompt, expires_in }
      this.isSubmitting = false;
      this.debugEnabled = true; // aktifkan debug console

      this.initializeSecurity();
      this.initializeFormValidation();
      this.initializeEventListeners();
    }

    initializeSecurity() {
      this.checkLockoutStatus();
      if (Date.now() - this.lastAttempt > SecurityConfig.LOCKOUT_DURATION) {
        this.resetAttempts();
      }
    }

    initializeFormValidation() {
      this.validateForm();
      ['email', 'password'].forEach(id => {
        const field = document.getElementById(id);
        if (!field) return;
        field.addEventListener('input', () => this.validateForm(), { passive: true });
        field.addEventListener('paste', (e) => this.handlePaste(e));
      });
    }

    initializeEventListeners() {
      const toggleBtn = document.getElementById('togglePassword');
      toggleBtn?.addEventListener('click', () => this.togglePasswordVisibility());

      const form = document.getElementById('loginForm');
      form?.addEventListener('submit', (e) => this.handleFormSubmission(e));

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target && e.target.form === form) {
          e.preventDefault();
          if (!this.isLocked && this.isFormValid()) {
            try {
              this.d('Enter pressed, triggering form submit');
              if (form && typeof form.requestSubmit === 'function') form.requestSubmit();
              else if (form) form.dispatchEvent(new Event('submit', { cancelable: true }));
            } catch(_) {}
          }
        }
      });
    }

    sanitizeInput(str){
      if (!str) return '';
      return str.replace(/[<>'"&]/g, (m) => ({'<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#x27;','&':'&amp;'}[m])).trim();
    }

    // Bridge method for CSRF token used by fetch headers
    getCsrfToken(){
      try { return getCsrfToken(); } catch { return ''; }
    }

    // Logger helper
    d(...args){ if (this.debugEnabled) { try { console.log('[auth/login]', ...args); } catch(_){} } }

    isFormValid(){
      const email = document.getElementById('email')?.value || '';
      const password = document.getElementById('password')?.value || '';
      const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      return emailPattern.test(email) && password.length >= SecurityConfig.MIN_PASSWORD_LENGTH && !this.isLocked;
    }

    validateForm(){
      const email = document.getElementById('email');
      const password = document.getElementById('password');
      const submitButton = document.getElementById('submitButton');

      const valid = this.isFormValid();
      if (submitButton) submitButton.disabled = !valid;

      const emailCheck = document.getElementById('email-check');
      const emailError = document.getElementById('email-error');
      const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (email && email.value.length > 0) {
        const ok = emailPattern.test(email.value);
        email.classList.toggle('border-green-500', ok);
        email.classList.toggle('border-red-500', !ok);
        emailCheck?.classList.toggle('hidden', !ok);
        emailError?.classList.toggle('hidden', ok);
      } else if (email) {
        email.classList.remove('border-red-500','border-green-500');
        emailCheck?.classList.add('hidden');
        emailError?.classList.add('hidden');
      }

      if (password) {
        const ok = password.value.length >= SecurityConfig.MIN_PASSWORD_LENGTH;
        password.classList.toggle('border-green-500', ok);
        password.classList.toggle('border-red-500', !ok && password.value.length>0);
        if (!password.value) password.classList.remove('border-red-500','border-green-500');
      }

      return valid;
    }

    handlePaste(e){
      const txt = (e.clipboardData || window.clipboardData).getData('text');
      if (txt && txt.length > 255) {
        e.preventDefault();
        this.showAlert('Input terlalu panjang', 'error');
      }
    }

    togglePasswordVisibility(){
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eyeIcon');
      const eyeOffIcon = document.getElementById('eyeOffIcon');
      const warning = document.getElementById('password-warning');
      if (!passwordInput) return;

      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        eyeIcon?.classList.add('hidden');
        eyeOffIcon?.classList.remove('hidden');
        warning?.classList.remove('hidden');
        if (this.passwordVisibleTimer) clearTimeout(this.passwordVisibleTimer);
        this.passwordVisibleTimer = setTimeout(()=>this.hidePassword(), SecurityConfig.PASSWORD_VISIBLE_WARNING_DELAY);
      } else {
        this.hidePassword();
      }
    }

    hidePassword(){
      const passwordInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eyeIcon');
      const eyeOffIcon = document.getElementById('eyeOffIcon');
      const warning = document.getElementById('password-warning');
      if (!passwordInput) return;
      passwordInput.type = 'password';
      eyeIcon?.classList.remove('hidden');
      eyeOffIcon?.classList.add('hidden');
      warning?.classList.add('hidden');
      if (this.passwordVisibleTimer){ clearTimeout(this.passwordVisibleTimer); this.passwordVisibleTimer=null; }
    }

    checkLockoutStatus(){
      if (this.attemptCount >= SecurityConfig.MAX_LOGIN_ATTEMPTS){
        const remaining = SecurityConfig.LOCKOUT_DURATION - (Date.now() - this.lastAttempt);
        if (remaining > 0) this.lockForm(remaining); else this.resetAttempts();
      }
    }

    lockForm(duration){
      this.isLocked = true;
      const warning = document.getElementById('rate-limit-warning');
      const countdown = document.getElementById('rate-limit-countdown');
      warning?.classList.remove('hidden');
      const endTime = Date.now() + duration;
      const tick = () => {
        const rem = Math.ceil((endTime - Date.now())/1000);
        if (rem <= 0){ this.unlockForm(); return; }
        if (countdown) countdown.textContent = String(rem);
        setTimeout(tick, 1000);
      };
      tick();
    }

    unlockForm(){
      this.isLocked = false;
      this.resetAttempts();
      document.getElementById('rate-limit-warning')?.classList.add('hidden');
      this.validateForm();
    }

    resetAttempts(){
      this.attemptCount = 0;
      localStorage.removeItem('loginAttempts');
      localStorage.removeItem('lastLoginAttempt');
    }

    recordFailedAttempt(){
      this.attemptCount++;
      this.lastAttempt = Date.now();
      localStorage.setItem('loginAttempts', String(this.attemptCount));
      localStorage.setItem('lastLoginAttempt', String(this.lastAttempt));
      if (this.attemptCount >= SecurityConfig.MAX_LOGIN_ATTEMPTS) this.lockForm(SecurityConfig.LOCKOUT_DURATION);
    }

    async handleFormSubmission(e){
      e.preventDefault();
      if (this.isSubmitting) return;
      this.isSubmitting = true;
      const now = Date.now();
      if (now - this.lastSubmission < SecurityConfig.DELAY_BETWEEN_REQUESTS){
        this.showAlert('Tunggu sebentar sebelum mencoba lagi', 'warning');
        this.isSubmitting = false;
        return;
      }
      this.lastSubmission = now;
      if (!this.isFormValid()) { this.showAlert('Pastikan semua field terisi dengan benar', 'error'); this.d('Form invalid'); return; }

      this.setLoadingState(true);
      try {
        const email = this.sanitizeInput(document.getElementById('email').value);
        const password = document.getElementById('password').value;
        const payload = {
          email,
          password,
          remember_me: false
        };
        if (this.pendingCaptcha) {
          payload.captcha_id = this.pendingCaptcha.captcha_id;
          payload.captcha_answer = this.pendingCaptcha.captcha_answer;
        }

        await this.delay(Math.floor(Math.random()*600)+400);
        if (!window.ApiClient) { this.d('ApiClient missing'); throw { status: 500, message: 'ApiClient tidak tersedia' }; }

        // Get fresh CSRF token from server
        let csrf = this.getCsrfToken();
        if (!csrf) {
          try {
            this.d('Getting fresh CSRF token from server');
            const csrfResponse = await window.ApiClient.get('auth/get-csrf-token.php');
            if (csrfResponse && csrfResponse.data && csrfResponse.data.csrf_token) {
              csrf = csrfResponse.data.csrf_token;
              // Update meta tag for future requests
              let metaTag = document.querySelector('meta[name="csrf-token"]');
              if (!metaTag) {
                metaTag = document.createElement('meta');
                metaTag.name = 'csrf-token';
                document.head.appendChild(metaTag);
              }
              metaTag.content = csrf;
              this.d('Fresh CSRF token obtained and updated');
            }
          } catch (csrfError) {
            this.d('Failed to get fresh CSRF token', csrfError);
          }
        }

        this.d('Submitting login', {
          email,
          password_len: password ? password.length : 0,
          has_captcha: !!this.pendingCaptcha,
          csrf_preview: csrf ? csrf.slice(0,8) + '…' : '(empty)'
        });

        try {
          const resJson = await window.ApiClient.postJson('auth/login.php', payload);
          this.d('API response 200', resJson);
          return this.handleApiJsonResponse(resJson, 200);
        } catch (err) {
          const status = err && err.status ? err.status : 0;
          const resJson = err && err.details && typeof err.details === 'object' ? err.details : null;
          this.d('API error', { status, resJson, message: err && err.message });

          if (status === 423 && resJson) {
            await this.handleCaptchaChallenge(resJson.errors?.challenge || resJson.data?.challenge || resJson.challenge);
            return; // tunggu user submit ulang
          }
          if (status === 429) {
            const msg = (resJson && resJson.message) ? resJson.message : 'Terlalu banyak percobaan. Coba lagi nanti.';
            this.handleFailedLogin(msg);
            return;
          }
          if (status === 403) {
            const msg = (resJson && resJson.message) ? resJson.message : 'CSRF token tidak valid. Muat ulang halaman dan coba lagi.';
            this.showAlert(msg, 'error');
            return;
          }
          if (resJson) {
            return this.handleApiJsonResponse(resJson, status);
          }
          // fallback
          this.showAlert(err.message || 'Terjadi kesalahan koneksi. Silakan coba lagi.', 'error');
          this.recordFailedAttempt();
        }
      } catch(err){
        this.d('Unexpected submit error', err);
        this.showAlert('Terjadi kesalahan koneksi. Silakan coba lagi.', 'error');
        this.recordFailedAttempt();
      } finally {
        this.d('Submission finished');
        this.setLoadingState(false);
        this.isSubmitting = false;
      }
    }

    // getApiUrl tidak lagi diperlukan karena menggunakan ApiClient

    async handleCaptchaChallenge(challenge){
      if (!challenge || !challenge.captcha_id || !challenge.prompt){
        this.showAlert('Verifikasi tambahan diperlukan. Coba lagi.', 'warning');
        return;
      }
      const { value: answer } = await Swal.fire({
        title: 'Verifikasi Keamanan',
        text: challenge.prompt,
        input: 'text',
        inputAttributes: { autocapitalize: 'off', inputmode: 'numeric' },
        inputPlaceholder: 'Jawaban',
        showCancelButton: true,
        confirmButtonText: 'Verifikasi',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#10b981'
      });
      if (answer) {
        this.pendingCaptcha = { captcha_id: challenge.captcha_id, captcha_answer: String(answer).trim() };
        this.showAlert('Silakan kirim ulang untuk melanjutkan.', 'info');
      }
    }

    handleApiJsonResponse(res, status){
      // Normalisasi berbagai bentuk respons (API baru vs klasik controller)
      this.d('handleApiJsonResponse', { status, res });
      // Jika res berupa string JSON, parse menjadi objek agar evaluasi konsisten
      try {
        if (typeof res === 'string') {
          const parsed = JSON.parse(res);
          if (parsed && typeof parsed === 'object') res = parsed;
        }
      } catch(_){ /* biarkan res apa adanya jika gagal parse */ }
      const isSuccess = !!(res && (res.success === true || res.status === 'success'));
      const hasRedirect2FA = !!(res && typeof res.redirect === 'string' && /req-init50-auth25/.test(res.redirect));
      const requires2FA = !!(res && ((res.data && res.data.requires_2fa) || hasRedirect2FA));

      if (isSuccess) {
        if (requires2FA) {
          this.resetAttempts();
          this.showAlert('Login berhasil! Mengalihkan ke verifikasi 2FA...', 'success');
          const target = (res.redirect && typeof res.redirect === 'string')
            ? res.redirect
            : (window.BASE_URL || '/').replace(/\/?$/, '/') + 'req-init50-auth25';
          this.d('Redirecting to 2FA', target);
          setTimeout(()=>{ window.location.href = target; }, 800);
          return;
        }

        try {
          const data = (res && res.data) ? res.data : res;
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
        } catch (_){ }

        this.resetAttempts();
        this.pendingCaptcha = null;
        this.showAlert('Login berhasil! Mengalihkan ke dashboard...', 'success');
        const target = (res.redirect && typeof res.redirect === 'string')
          ? res.redirect
          : (window.BASE_URL || '/').replace(/\/?$/, '/') + 'set';
        this.d('Redirecting to dashboard', target);
        setTimeout(()=>{ window.location.href = target; }, 800);
        return;
      }

      const msg = (res && (res.message || res.error)) ? (res.message || res.error) : 'Email atau password salah';
      this.d('Login failed (API/classic)', { status, msg, res });
      if (status === 423 && (res && (res.challenge || (res.data && res.data.challenge)))) {
        return this.handleCaptchaChallenge(res.challenge || (res.data && res.data.challenge));
      }
      this.handleFailedLogin(msg);
    }

    handleFailedLogin(message){
      this.recordFailedAttempt();
      this.showAlert(message, 'error');
      const pw = document.getElementById('password'); if (pw) pw.value='';
      this.hidePassword();
      const remaining = SecurityConfig.MAX_LOGIN_ATTEMPTS - this.attemptCount;
      if (remaining > 0 && remaining < SecurityConfig.MAX_LOGIN_ATTEMPTS && !String(message).includes('Sisa percobaan')){
        this.showAlert(`${message}. Sisa percobaan: ${remaining}`, 'warning');
      }
    }

    setLoadingState(loading){
      const btn = document.getElementById('submitButton');
      const text = document.getElementById('buttonText');
      const icon = document.getElementById('loadingIcon');
      if (loading){
        if (btn) btn.disabled = true;
        if (text) text.textContent = 'Memproses...';
        icon?.classList.remove('hidden');
      } else {
        if (btn) btn.disabled = !this.isFormValid();
        if (text) text.textContent = 'Masuk';
        icon?.classList.add('hidden');
      }
    }

    getAlertTitle(type){
      switch(type){ case 'success': return 'Berhasil'; case 'error': return 'Kesalahan'; case 'warning': return 'Perhatian'; default: return 'Info'; }
    }
    getAlertIcon(type){ return ['success','error','warning','info','question'].includes(type)?type:'info'; }

    showAlert(message, type){
      const safe = this.sanitizeInput(String(message));
      const config = { title: this.getAlertTitle(type), text: safe, icon: this.getAlertIcon(type), confirmButtonText: 'OK', timer: type==='success'?2000:undefined, timerProgressBar: type==='success', showConfirmButton: type!=='success', confirmButtonColor: type==='success'?'#10b981': type==='error'?'#ef4444': type==='warning'?'#f59e0b': undefined };
      if (window.Swal && typeof Swal.fire === 'function') Swal.fire(config);
    }

    delay(ms){ return new Promise(r=>setTimeout(r,ms)); }
  }

  document.addEventListener('DOMContentLoaded', () => {
    try { new LoginSecurity(); } catch(e){ /* noop */ }
  });
})();
