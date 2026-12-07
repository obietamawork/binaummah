// Hero Image Dynamic Replacement Script
// Replaces legacy hero-1.png, hero-2.png, hero-3.png with actual uploaded images
(function(){
  'use strict';
  try {
    // Get CSP nonce from html element
    var nonce = document.documentElement.getAttribute('data-csp-nonce') || '';

    // Ensure existing <style> tags get nonce (CSP hardening)
    if (nonce) {
      document.querySelectorAll('style:not([nonce])').forEach(function(st){
        st.setAttribute('nonce', nonce);
      });
    }

    // Hero image legacy replacement
    var MAP = window.HERO_IMAGE_MAP || {};

    if (Object.keys(MAP).length > 0) {
      var fixHeroImage = function(node){
        if (!node) return;
        var src = node.getAttribute('src');
        if (!src) return;

        // Match hero-1.png, hero-2.png, hero-3.png pattern
        var match = src.match(/hero-(\d+)\.png$/i);
        if (match && MAP[match[1]]) {
          node.setAttribute('src', MAP[match[1]]);
        }
      };

      // Fix existing hero images
      document.querySelectorAll('img[src*="hero-"]').forEach(fixHeroImage);

      // Watch for dynamically added images (optional)
      if (window.MutationObserver) {
        var observer = new MutationObserver(function(mutations) {
          mutations.forEach(function(mutation) {
            if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
              mutation.addedNodes.forEach(function(node) {
                if (node.tagName === 'IMG' && node.src && node.src.indexOf('hero-') !== -1) {
                  fixHeroImage(node);
                }
              });
            }
          });
        });
        observer.observe(document.body, { childList: true, subtree: true });
      }
    }
  } catch(e) {
    /* Silently fail - non-critical enhancement */
  }
})();
