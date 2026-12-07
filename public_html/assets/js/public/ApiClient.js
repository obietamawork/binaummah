'use strict';
(function(){
  const ApiClient = {
    BASE: (typeof window !== 'undefined' && window.BASE_URL) ? window.BASE_URL : '/',

    url(path = ''){
      try {
        const clean = String(path).replace(/^\/+/, '');
        // Selalu gunakan BASE_URL untuk route aplikasi (hindari assetUrl untuk API)
        const base = (this.BASE || '/').replace(/\/+$/, '');
        return `${base}/${clean}`;
      } catch (_) {
        return `/${String(path).replace(/^\/+/, '')}`;
      }
    },

    api(path = ''){
      const clean = String(path).replace(/^\/+/, '');
      // Pastikan prefix api/ ditambahkan relatif terhadap BASE_URL
      return this.url(`api/${clean}`);
    },

    getAuthToken(){
      try {
        if (typeof window !== 'undefined') {
          const fromLocal = window.localStorage ? (localStorage.getItem('auth_token') || localStorage.getItem('jwt') || localStorage.getItem('token')) : null;
          if (fromLocal) return fromLocal;
          if (typeof document !== 'undefined' && document.cookie) {
            const m = document.cookie.match(/(?:^|; )(?:auth_token|token)=([^;]+)/);
            if (m) return decodeURIComponent(m[1]);
          }
        }
      } catch (_) {}
      return null;
    },

    getCsrfToken(){
      try {
        if (typeof document !== 'undefined') {
          const meta = document.querySelector('meta[name="csrf-token"]');
          if (meta) return meta.getAttribute('content') || null;
        }
        if (typeof window !== 'undefined' && window.CSRF_TOKEN) return window.CSRF_TOKEN;
      } catch (_) {}
      return null;
    },

    async makeRequest(url, options = {}){
      const defaultOptions = {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      };
      const finalOptions = { ...defaultOptions, ...options };
      finalOptions.headers = { ...defaultOptions.headers, ...(options.headers || {}) };

      // Authorization
      try {
        const token = this.getAuthToken();
        if (token && !finalOptions.headers['Authorization']) {
          finalOptions.headers['Authorization'] = `Bearer ${token}`;
        }
      } catch (_) {}

      // CSRF for non-GET
      try {
        const method = (finalOptions.method || 'GET').toUpperCase();
        if (method !== 'GET') {
          const csrf = this.getCsrfToken();
          if (csrf && !finalOptions.headers['X-CSRF-Token']) finalOptions.headers['X-CSRF-Token'] = csrf;
          if (typeof FormData !== 'undefined' && finalOptions.body instanceof FormData) {
            if (csrf && !finalOptions.body.has('csrf_token')) finalOptions.body.append('csrf_token', csrf);
          }
        }
      } catch (_) {}

      // Content-Type handling
      const isForm = typeof FormData !== 'undefined' && finalOptions.body instanceof FormData;
      if (!isForm) {
        if (!finalOptions.headers['Content-Type']) finalOptions.headers['Content-Type'] = 'application/json';
      } else if (finalOptions.headers['Content-Type']) {
        delete finalOptions.headers['Content-Type'];
      }

      const response = await fetch(url, finalOptions);
      const ct = response.headers.get('content-type') || '';
      // Baca sebagai teks, lalu coba parse JSON secara toleran
      let text = null;
      try { text = await response.text(); } catch (_) { text = null; }
      let payload = null;
      if (text != null) {
        const looksJson = /^\s*[\[{]/.test(text);
        if (looksJson) {
          try { payload = JSON.parse(text); } catch (_) { payload = text; }
        } else if (ct.includes('application/json')) {
          // Jika header mengklaim JSON tapi tidak terlihat seperti JSON, tetap coba parse
          try { payload = JSON.parse(text); } catch (_) { payload = text; }
        } else {
          payload = text;
        }
      }

      if (!response.ok) {
        const err = {
          status: response.status,
          code: (payload && (payload.code || payload.error)) || 'HTTP_ERROR',
          message: (payload && (payload.message || payload.error_description || payload.error)) || `HTTP error ${response.status}`,
          details: payload || null
        };
        if (response.status >= 500) {
          try { console.error('[ApiClient] Server error:', err); } catch (_){ }
        } else {
          try { console.warn('[ApiClient] Client error:', err); } catch (_){ }
        }
        throw err;
      }
      return payload;
    },

    // Helpers
    get(path, options = {}){
      const url = /^(https?:)?\//.test(path) ? path : this.api(path);
      return this.makeRequest(url, { ...options, method: 'GET' });
    },
    postJson(path, body = {}, options = {}){
      const url = /^(https?:)?\//.test(path) ? path : this.api(path);
      // Add CSRF token to JSON body for auth endpoints
      if (typeof body === 'object' && body !== null && (path.includes('auth/') || path.includes('login'))) {
        const csrf = this.getCsrfToken();
        if (csrf && !body.csrf_token) {
          body.csrf_token = csrf;
        }
      }
      return this.makeRequest(url, { ...options, method: 'POST', body: JSON.stringify(body) });
    },
    putJson(path, body = {}, options = {}){
      const url = /^(https?:)?\//.test(path) ? path : this.api(path);
      return this.makeRequest(url, { ...options, method: 'PUT', body: JSON.stringify(body) });
    },
    postForm(path, formData, options = {}){
      const url = /^(https?:)?\//.test(path) ? path : this.api(path);
      return this.makeRequest(url, { ...options, method: 'POST', body: formData });
    },
    del(path, options = {}){
      const url = /^(https?:)?\//.test(path) ? path : this.api(path);
      return this.makeRequest(url, { ...options, method: 'DELETE' });
    }
  };

  if (typeof window !== 'undefined') window.ApiClient = ApiClient;
})();
