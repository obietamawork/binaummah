(function(){
  'use strict';
  // Ensure assetUrl exists early (before other scripts possibly use it)
  try {
    if (!window.assetUrl) {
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
            } catch(_) { return '/' + cleanPath; }
          }
          // If BASE_URL is not defined or empty, try to infer from the script src that loaded this file
          if (!base) {
            try {
              var scripts = document.getElementsByTagName('script');
              for (var i = 0; i < scripts.length; i++) {
                var src = String(scripts[i].src || '');
                // Look for '/assets/js/public/debug.js'
                var m = src.match(/^(https?:\/\/[^/]+)?([^?#]+)\/(?:assets)\/js\/public\/debug\.js(?:[?#].*)?$/i);
                if (m) {
                  var pathPart = m[2] || '';
                  // Remove any trailing slashes
                  pathPart = pathPart.replace(/\/+$/, '');
                  if (pathPart === '') return '/' + cleanPath;
                  return pathPart + '/' + cleanPath;
                }
              }
            } catch(__) { /* ignore */ }
          }
          if (!base || base === '/') return '/' + cleanPath;
          if (!/^\//.test(base)) base = '/' + base;
          base = base.replace(/\/+$/, '');
          return base + '/' + cleanPath;
        } catch(_) {
          return '/' + cleanPath;
        }
      };
    }
  } catch(_){ }
  try {
    var getFlag = function(){
      try {
        // URL override: ?debug=1 enables, ?debug=0 disables
        var sp = new URLSearchParams(window.location.search);
        if (sp.has('debug')) return sp.get('debug') === '1';
      } catch(e) {}
      try {
        var body = document.body;
        if (body && body.getAttribute) return body.getAttribute('data-debug') === '1';
      } catch(e) {}
      return false;
    };

    var enabled = getFlag();
    window.__DEBUG_ENABLED = enabled;

    if (!enabled) {
      // Preserve originals in case some feature wants to temporarily enable
      var c = window.console || {};
      var noop = function(){};
      var keep = ['error', 'warn']; // keep warnings/errors visible by default
      var methods = 'log,info,debug,trace,group,groupCollapsed,groupEnd,time,timeEnd,table,dir'.split(',');
      methods.forEach(function(m){
        if (!c[m] || keep.indexOf(m) !== -1) return; // don't override if missing or kept
        try { c[m] = noop; } catch(e) {}
      });
      // expose limited console if needed
      window.console = c;
    } else {
      // Add a simple tagged logger
      window.debug = function(){
        try {
          var args = Array.prototype.slice.call(arguments);
          args.unshift('[DEBUG]');
          (console && console.log) ? console.log.apply(console, args) : void 0;
        } catch(e) {}
      };
    }

    // Toggle body class and hide debug-only elements when disabled
    var applyUi = function(){
      try {
        var body = document.body;
        if (!body) return;
        body.classList.toggle('debug-on', !!enabled);
        body.classList.toggle('debug-off', !enabled);
        if (!enabled) {
          var nodes = document.querySelectorAll('[data-debug-only], .debug-only');
          nodes.forEach(function(el){ try { el.style.display = 'none'; } catch(e){} });
        }
      } catch(e) {}
    };
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', applyUi);
    } else {
      applyUi();
    }
  } catch(e) {}
})();
