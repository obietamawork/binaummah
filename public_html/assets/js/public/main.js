// assets/js/public/main.js
// Simple page router for public site using ES Modules

async function init() {
  try {
    // Header module could be loaded globally later
    const page = document.body?.dataset?.page || '';
    console.debug('[Public Main] Detected page:', page);
    switch (page) {
      case 'dokumentasi':
        await import('./pages/dokumentasi.js');
        break;
      case 'donasi':
        await import('./pages/donasi.js');
        break;
      case 'beranda':
        // Add cache-busting to ensure latest homepage behavior is loaded
        await import('./pages/beranda.js?v=20250829-0016');
        break;
      default:
        break;
    }
  } catch (err) {
    console.error('[Public Main] Failed to initialize page module:', err);
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
