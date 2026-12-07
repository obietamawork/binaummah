# Standar Penggunaan URL & CSP di Aplikasi BMT Bina Ummah

Dokumen ini merangkum cara konsisten memuat asset, memanggil API, dan menggunakan CSP nonce di view dan JavaScript agar aman dari Content Security Policy (CSP) dan menghindari 404.

## Helper PHP untuk URL
- base_url(path = '')
  - Bangun URL halaman aplikasi.
  - Contoh: `base_url('donasi')` -> `/bmtbinaummah/donasi`
- asset_url(path)
  - Bangun URL asset statis dari folder `assets/`.
  - Contoh: `asset_url('css/public/style.css')`
- api_url(path)
  - Bangun URL endpoint API dari folder `api/`.
  - Contoh: `api_url('auth/verify-2fa.php')`

File: `application/helpers/UrlHelper.php`

## Helper CSP untuk View PHP
- csp_attr()
  - Sisipkan attribute nonce ke tag `<script>`/`<style>` inline.
  - Contoh: `<script<?= csp_attr(); ?>>window.foo=1;</script>`
- csp_nonce()
  - Mengambil nonce string per-request jika perlu saat menyusun header CSP di Controller.

File: `application/helpers/CSPHelper.php`

## Header CSP dari Controller
Untuk halaman publik autentikasi (login/2FA), Controller harus mengirim header CSP dengan nonce yang sama seperti di view:

- Panggil `sendSecurityHeaders()` sebelum `loadView()` pada metode GET.
- Header yang dikirim (ringkas):
  - `default-src 'self'`
  - `script-src 'self' 'nonce-{nonce}'`
  - `style-src 'self' 'nonce-{nonce}'`
  - `img-src 'self' data:`
  - `font-src 'self'`
  - `connect-src 'self'`
  - `base-uri 'self'`
  - `frame-ancestors 'none'`
  - `upgrade-insecure-requests`

Contoh implementasi ada di `application/modules/bu-auth_entry25/controllers/Masuk.php` (method `sendSecurityHeaders()`).

## Aturan di View
- Hindari inline script/style tanpa `csp_attr()`.
- Gunakan helper URL untuk semua resource:
  - CSS: `<link rel="stylesheet" href="<?= asset_url('css/public/style.css') ?>">`
  - JS: `<script src="<?= asset_url('js/public/app.js') ?>" defer></script>`
  - Gambar: `<img src="<?= asset_url('images/logo-bmt-bina-ummah.png') ?>" alt="...">`
- Sertakan `application/views/public/header.php` dan `footer.php` agar meta CSRF, patch fetch/jQuery, dan inisialisasi global tersedia.

## Aturan di JavaScript
- Gunakan global yang disediakan `header.php`:
  - `window.BASE_URL` -> base aplikasi (mis. `/bmtbinaummah/`)
  - `window.assetUrl(path)` -> URL asset berbasis `assets/`
  - `window.apiUrl(path)` -> URL API berbasis `api/`
  - `window.cspNonce` -> nonce aktif (jika diperlukan untuk membuat `<style>` dinamis)
- Semua request fetch/jQuery akan otomatis disisipi header `X-CSRF-Token` oleh patch di `header.php` (same-origin).

## Debug Cepat
- Jika asset 404: cek path relatif yang benar melalui `asset_url()`/`assetUrl()`.
- Jika CSP block: pastikan semua inline `<script>/<style>` menggunakan `csp_attr()` dan header CSP sudah dikirim oleh controller.
- Jika 2FA redirect 404: pastikan session `logged_in` di-set saat verifikasi sukses.
