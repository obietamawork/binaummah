// Header interactions (vanilla JS)
(function () {
  const btn = document.getElementById('mobile-menu-button');
  const menu = document.getElementById('mobile-menu');
  const backdrop = document.getElementById('mobile-backdrop');
  const menuIcon = document.getElementById('menu-icon');
  const closeIcon = document.getElementById('close-icon');

  if (!btn || !menu) return;

  const open = () => {
    menu.classList.remove('hidden');
    backdrop && backdrop.classList.remove('hidden');
    if (menuIcon) menuIcon.classList.add('hidden');
    if (closeIcon) closeIcon.classList.remove('hidden');
  };

  const close = () => {
    menu.classList.add('hidden');
    backdrop && backdrop.classList.add('hidden');
    if (menuIcon) menuIcon.classList.remove('hidden');
    if (closeIcon) closeIcon.classList.add('hidden');
  };

  const toggle = () => {
    if (menu.classList.contains('hidden')) open();
    else close();
  };

  btn.addEventListener('click', toggle);
  if (backdrop) backdrop.addEventListener('click', close);

  // Close when clicking any link in mobile menu
  menu.addEventListener('click', (e) => {
    const target = e.target;
    if (target && target.closest('a')) {
      close();
    }
  });

  // Close when clicking outside menu (on document)
  document.addEventListener('click', (e) => {
    if (!menu.contains(e.target) && !btn.contains(e.target)) {
      if (!menu.classList.contains('hidden')) close();
    }
  });
})();

// Helpers and CSRF setup (no sensitive data exposed)
(function(){
  'use strict';
  try {
    // assetUrl helper compatible with dynamic BASE_URL
    window.assetUrl = function(path) {
      var cleanPath = String(path || '').replace(/^\/+/, '');
      try {
        var base = String(window.BASE_URL || '');
        if (/^https?:\/\//i.test(base)) {
          try {
            var u = new URL(base);
            var basePath = String(u.pathname || '/').replace(/\/+$/, '');
            if (basePath === '/') basePath = '';
            return basePath + '/' + cleanPath;
          } catch(_) {
            return '/' + cleanPath;
          }
        }
        if (!base || base === '/') {
          return '/' + cleanPath;
        }
        if (!/^\//.test(base)) base = '/' + base;
        base = base.replace(/\/+$/, '');
        return base + '/' + cleanPath;
      } catch(e) {
        return '/' + cleanPath;
      }
    };

    // SweetAlert2 wrappers
    window.showAlert = function(title, text, icon) {
      icon = icon || 'info';
      var confirmButtonText = 'OK';
      return (window.Swal && Swal.fire) ? Swal.fire({
        title: title,
        text: text,
        icon: icon,
        confirmButtonText: confirmButtonText,
        confirmButtonColor: '#4BA35D'
      }) : Promise.resolve();
    };
    window.showSuccess = function(title, text){ return window.showAlert(title, text, 'success'); };
    window.showError = function(title, text){ return window.showAlert(title, text, 'error'); };
    window.showWarning = function(title, text){ return window.showAlert(title, text, 'warning'); };

    // CSRF token injection for fetch and jQuery
    (function(){
      var getToken = function(){
        var el = document.querySelector('meta[name="csrf-token"]');
        return el ? (el.getAttribute('content') || '') : '';
      };
      var sameOrigin = function(url){
        try { var u = new URL(url, window.location.href); return u.origin === window.location.origin; } catch { return true; }
      };

      var _fetch = window.fetch;
      if (typeof _fetch === 'function') {
        window.fetch = function(input, init){
          var token = getToken();
          init = init || {};
          var url = (typeof input === 'string') ? input : (input && input.url) || '';
          if (token && sameOrigin(url)) {
            try {
              var headers = init.headers || (input && input.headers) || {};
              var h = headers instanceof Headers ? headers : new Headers(headers);
              if (!h.has('X-CSRF-Token')) h.set('X-CSRF-Token', token);
              init.headers = h;
            } catch(_){}
          }
          return _fetch(input, init);
        };
      }

      var setupJQ = function(){
        if (!window.jQuery) return;
        var token = getToken();
        if (!token) return;
        window.jQuery.ajaxSetup({
          beforeSend: function(xhr, settings){
            try { if (sameOrigin(settings.url)) xhr.setRequestHeader('X-CSRF-Token', token); } catch(e){}
          }
        });
      };
      if (document.readyState === 'complete') setupJQ();
      else window.addEventListener('load', setupJQ);
    })();
  } catch(e) {}
})();
