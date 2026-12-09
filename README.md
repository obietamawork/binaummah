# BMT Bina Ummah: Online Donation Platform

An online donation platform for BMT Bina Ummah. Donors give to community programs by scanning a QRIS code, and Midtrans confirms each payment automatically.

**Live site:** https://binaummah.com

**My role:** Sole developer. This was a freelance project for a real client, and I built it alone.

**See it live:** [Home](https://binaummah.com/) · [Donation programs](https://binaummah.com/donasi) · [Example program](https://binaummah.com/program/wakaf-sumur-untuk-pelosok-yogyakarta) · [Activity documentation](https://binaummah.com/dokumentasi) · [About the organization](https://binaummah.com/tentang)

## Highlights

- **Used by real donors:** the platform has raised IDR 15.2 million from 40 donors through QRIS payments (figures from the client's records).
- **Automatic payment confirmation:** Midtrans sends a payment notification and the server verifies its SHA-512 signature before marking the donation as paid. Admins don't have to check transfers one by one, and every donor gets an invoice page.
- **Full admin panel:** a statistics dashboard with charts and live updates, management of programs and activity documentation, donation reports that export to PDF and Excel, user management with roles, and a QRIS transaction log.
- **Security built in:** two-factor login (TOTP), CSRF protection, a nonce-based Content Security Policy, login attempt limiting and hardened file uploads.
- **Native PHP, no framework:** each feature lives in its own module folder, running on PHP 8.1 and MySQL 8 with Docker.

> **For readers outside Indonesia**
> - **BMT** (*Baitul Maal wat Tamwil*) is an Islamic community microfinance institution that also collects and distributes charitable funds.
> - **QRIS** is Indonesia's national QR payment standard: donors can pay one QR code from any Indonesian banking or e-wallet app.

## Screenshots

These screenshots were taken from the live site in December 2026.

| Home page | Live donation totals |
| --- | --- |
| ![Home page with the program banner slider](docs/screenshots/home.jpg) | ![Home page statistics: total donations, donors, active programs and today's donations](docs/screenshots/impact.jpg) |

| Program page | Donation form |
| --- | --- |
| ![Program page with amount raised, target, donor count and donate button](docs/screenshots/program.jpg) | ![Donation form with name, WhatsApp number, amount and an optional prayer message](docs/screenshots/donation-form.jpg) |

## Features

### Public site (donors)

- [Donation program](https://binaummah.com/donasi) pages, each with a description, target amount and progress bar ([example](https://binaummah.com/program/wakaf-sumur-untuk-pelosok-yogyakarta)).
- A short donation form: amount, name, WhatsApp number, an optional prayer message (*pesan doa*) and an option to donate anonymously.
- Dynamic QRIS payment through Midtrans. Each QR code is valid for 15 minutes and the page updates as soon as the payment is confirmed. Admins can also turn on a static QRIS image or a bank transfer with an uploaded payment proof; admins verify those manually.
- An invoice page for every donation reference.
- A wall of prayer messages from donors. It only shows messages from successful donations, and anonymous donors appear as "Hamba Allah".
- [Activity documentation](https://binaummah.com/dokumentasi) (photos and videos of programs and fund distribution) and an [organization profile](https://binaummah.com/tentang) (vision, mission, legal status, contact).

### Admin panel

| Module | What it does |
| --- | --- |
| Dashboard | Donation totals, donor count, active programs and line/doughnut/bar charts (Chart.js), updated live over Server-Sent Events |
| Programs | Create and edit programs with images, category, target amount, end date and a "show on home page" switch |
| Donations | List and search donations, view details and payment proofs, verify or reject manual payments |
| Reports | Donation, program and QRIS reports, exportable to PDF and Excel |
| Documentation | Activity posts with photo and video uploads, optionally linked to a program |
| QRIS log | Every Midtrans QRIS transaction and its status |
| Users | Admin accounts, roles (`admin`, `superadmin`), account status and per-account 2FA (superadmin only) |
| Settings | Logo, hero images, social links, contact details and payment methods (superadmin only) |

## Payment flow

```mermaid
sequenceDiagram
    autonumber
    actor Donor
    participant Web as Website (PHP)
    participant DB as MySQL
    participant MT as Midtrans
    participant App as Donor's banking / e-wallet app

    Donor->>Web: Submit donation form (amount, name, WhatsApp, prayer message)
    Web->>MT: Charge request (payment_type = qris)
    MT-->>Web: QR string, valid for 15 minutes
    Web->>DB: Save donation as menunggu (pending) and add a QRIS log entry
    Web-->>Donor: Show QR code with countdown
    Donor->>App: Scan the QR code and pay
    App->>MT: Payment via the QRIS network
    MT->>Web: HTTP notification (POST /api/qris/notification.php)
    Web->>Web: Verify SHA-512 signature
    Web->>DB: Set donation to berhasil (paid) or gagal (failed or expired)
    Web-->>Donor: Push status update, then redirect to the invoice page
```

- **Signature check:** the server recomputes `SHA-512(order_id + status_code + gross_amount + server_key)` and ignores any notification that doesn't match.
- **Idempotent updates:** only pending transactions change state, so a notification that Midtrans retries is never counted twice.
- **Safety net:** while the donor's payment screen is open, the status endpoint also asks Midtrans for the transaction status directly, so one missed notification doesn't leave a paid donation pending.

Code: [create.php](public_html/api/qris/create.php) (charge), [notification.php](public_html/api/qris/notification.php) (webhook), [status.php](public_html/api/qris/status.php) (status check), [MidtransConfig.php](application/pembayaran/midtrans/MidtransConfig.php) (keys and environment).

## Architecture

The app uses native PHP without a framework, in a modular, HMVC-style layout: every feature has its own folder with controllers, models and views.

1. Apache uses `public_html/` as the web root, so `application/`, `vendor/` and `.env` can't be reached from the web.
2. `.htaccess` rewrites page requests to `public_html/index.php`, the front controller. It loads `.env`, hardens the session, maps the first URL segment to a module and calls the matching controller method.
3. Controllers extend `application/core/Controller.php`, which sends the security headers and renders the view inside the shared layout.
4. Interactive parts of each page call JSON endpoints in `public_html/api/`, one folder per resource. The page scripts live in `assets/js/public/pages/` for the public site and in `assets/js/private/managers/` for the admin panel.

```text
.
├── application/                  # Back end, outside the web root
│   ├── config/Database.php       # PDO connection, reads DB_* variables
│   ├── core/                     # Base Controller, Model and Auth classes
│   ├── modules/                  # One folder per feature: controllers/, models/, views/
│   │   ├── beranda/              #   Home page
│   │   ├── donasi/               #   Donation page and form
│   │   ├── dokumentasi/          #   Activity documentation
│   │   ├── tentang/              #   Organization profile
│   │   └── ...                   #   Admin panel and admin login modules
│   ├── helpers/                  # CSP nonce, session/CSRF, rate limit, URL and SEO helpers
│   ├── libraries/                # TOTP two-factor authentication wrapper
│   ├── pembayaran/midtrans/      # Midtrans configuration
│   └── views/                    # Shared public and admin layouts
├── public_html/                  # Web root
│   ├── index.php                 # Front controller and router
│   ├── api/                      # JSON endpoints (qris/, donasi/, program/, dashboard/, sse/, ...)
│   ├── assets/                   # Tailwind CSS build, JavaScript, fonts, vendored libraries, uploads
│   ├── program/                  # Program detail pages by slug
│   └── invoice/                  # Donor invoice page
├── docker-init-db/01-schema.sql  # Database schema and development seed data
├── vendor/                       # Composer dependencies (committed)
├── Dockerfile
├── docker-compose.yml
└── .env.example
```

The code and the user interface are in Indonesian. A few words you'll see often:

| Indonesian | English |
| --- | --- |
| beranda / tentang | home / about |
| donasi / program donasi | donation / donation program |
| dokumentasi / laporan | activity documentation / reports |
| pengguna / pengaturan | users / settings |
| pembayaran / pesan doa | payment / prayer message |
| menunggu / berhasil / gagal | pending / paid / failed |

## Tech stack

| Layer | Technology |
| --- | --- |
| Back end | PHP 8.1 (native, no framework), PDO |
| Database | MySQL 8.0 |
| Payments | Midtrans Core API (`midtrans/midtrans-php`), dynamic QRIS |
| Authentication | PHP sessions, `password_hash` (bcrypt / Argon2id), TOTP 2FA (`spomky-labs/otphp`) |
| Front end | Tailwind CSS, JavaScript and jQuery, Chart.js, SweetAlert2, Swiper, Tabulator, jsPDF, SheetJS |
| Live updates | Server-Sent Events with a polling fallback |
| Infrastructure | Docker: `php:8.1-apache`, `mysql:8.0`, phpMyAdmin |

## Security

- **Two-factor authentication:** TOTP codes that work with Google Authenticator, plus recovery codes. 2FA is switched on per admin account, and three wrong codes end the login attempt.
- **Login attempt limiting:** after 5 failed logins, the login refuses further attempts for 15 minutes.
- **CSRF protection:** a per-session token that the front end sends as an `X-CSRF-Token` header (a shared script adds it to same-origin `fetch` calls), and the server compares it with `hash_equals`.
- **Content Security Policy:** the base controller sends a strict CSP with a new nonce on every request, so an inline script only runs if it carries that nonce. See [SECURITY_CSP.md](application/docs/SECURITY_CSP.md).
- **Session hardening:** strict mode, HttpOnly and SameSite cookies, Secure cookies over HTTPS, a 30-minute idle timeout and a 12-hour maximum lifetime.
- **Upload hardening:** payment-proof images are checked by MIME type (finfo plus `getimagesize`), limited to 500 KB, re-encoded to strip metadata and saved under random file names. PHP can't run inside the uploads folder.
- **Rate limits on public endpoints:** QRIS creation, donation submission and proof uploads are throttled per session.
- **No secrets in code:** keys come from `.env` or the database. `.env`, database dumps, logs and user uploads are git-ignored.

## Running locally

### Requirements

- Docker with Docker Compose v2
- A free [Midtrans sandbox](https://dashboard.sandbox.midtrans.com) account, only needed to test payments
- An HTTPS tunnel such as ngrok, only needed to receive Midtrans notifications on your machine
- Node.js, only needed to rebuild the Tailwind CSS

To run without Docker, you need PHP 8.1 with `pdo_mysql`, `gd` and `mbstring`, Apache with `mod_rewrite` and `public_html/` as the document root, and MySQL 8. The Composer dependencies are committed in `vendor/`, so you don't need to run `composer install`.

### 1. Configure

```bash
cp .env.example .env
```

| Variable | Purpose |
| --- | --- |
| `APP_ENV` | `development`, `staging` or `production` |
| `DEBUG_LOG` | Set to `1` for verbose debug logging |
| `ALLOW_CDN` | Set to `1` to allow CDN hosts in the Content Security Policy (useful for local development) |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection |
| `MIDTRANS_ENV` | `sandbox` or `production` |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY` | Midtrans API keys. They are commented out in the example; uncomment them and fill them in |
| `MIDTRANS_MERCHANT_ID` | Midtrans merchant ID |
| `DEBUG_ENDPOINT_TOKEN` | Token that protects the Midtrans debug endpoints |

Two things to know:

- The app reads `.env` on every request, and its values **override** the container environment. With Docker, keep `DB_HOST=db` and set `DB_PASS` to the `MYSQL_PASSWORD` value in `docker-compose.yml`; otherwise the app can't connect to the database.
- The app looks for Midtrans keys in the active row of the `qris_dinamis` table first and falls back to `.env`. For local work, leave those database columns empty and use `.env`.

### 2. Start with Docker

```bash
docker compose up -d --build
```

| Service | Address |
| --- | --- |
| Website | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 |
| MySQL (from the host) | `localhost:3307` |

The project folder is mounted into the container, so code changes show up without a rebuild.

### 3. Set up the database

On its first start, the MySQL container runs [`docker-init-db/01-schema.sql`](docker-init-db/01-schema.sql). The script creates every table and seeds:

- six program categories (Zakat, Infaq, Sedekah, Wakaf, Kemanusiaan, Pendidikan)
- one local-only superadmin account: `admin@example.com` / `password`, with 2FA off
- a placeholder row for the website settings

The seed contains no donation programs, so create one in the admin panel first. The public site doesn't link to the admin login page on purpose; you can find its route in the routing section of [`public_html/index.php`](public_html/index.php).

To start again with an empty database:

```bash
docker compose down -v
docker compose up -d
```

Without Docker, import the same file with `mysql -u root -p < docker-init-db/01-schema.sql` (it creates the `binaummah` database), then create a MySQL user that matches your `.env`.

### 4. Test payments with the Midtrans sandbox

1. **Get sandbox keys.** In the [Midtrans sandbox dashboard](https://dashboard.sandbox.midtrans.com), go to Settings → Access Keys. Put the keys in `.env` as `MIDTRANS_SERVER_KEY` and `MIDTRANS_CLIENT_KEY`, and keep `MIDTRANS_ENV=sandbox`.
2. **Turn on dynamic QRIS.** The seed contains no payment methods, and the QRIS endpoint expects payment method `id = 2` to be linked to an active `qris_dinamis` row. Run this once in phpMyAdmin:

   ```sql
   INSERT INTO qris_dinamis (id, status) VALUES (1, 'aktif')
     ON DUPLICATE KEY UPDATE status = 'aktif';

   INSERT INTO metode_pembayaran (id, nama_metode, kode, status, type_table, type_id, ref_format)
   VALUES (2, 'QRIS', 'qris_dinamis', 'aktif', 'qris_dinamis', 1, 'QRIS');
   ```

3. **Create an active donation program** in the admin panel.
4. **Optional: receive notifications locally.** Start a tunnel to port 8080 (for example `ngrok http 8080`). Then, in the sandbox dashboard, set the Payment Notification URL to `https://<your-tunnel-host>/api/qris/notification.php`. See [payment-notification-endpoint.txt](public_html/api/qris/payment-notification-endpoint.txt).
5. **Donate.** Open the program on the public site, fill in the form and choose QRIS. In your browser's developer tools, open the Network tab, find the `api/qris/create.php` response and copy `qr_image_url`.
6. **Pay.** Paste that URL into the [Midtrans QRIS simulator](https://simulator.sandbox.midtrans.com/v2/qris/index) and complete the payment.
7. **Check the result.** The donation changes to `berhasil` (paid), the donor is redirected to the invoice page, and the transaction appears in the admin panel under Donations and QRIS log.

Step 7 also works without a tunnel while the payment screen stays open, because the status endpoint asks Midtrans directly. Use the tunnel when you want to test the notification webhook itself. For more test scenarios, see [Midtrans: Testing Payment on Sandbox](https://docs.midtrans.com/docs/testing-payment-on-sandbox).

### Rebuilding the CSS (optional)

The compiled Tailwind CSS is committed. You only need this if you change styles:

```bash
cd public_html
npm install
npm run watch-css
```

## Documentation in this repository

- [application/docs/SECURITY_CSP.md](application/docs/SECURITY_CSP.md): URL helpers and the CSP nonce rules for views and JavaScript (in Indonesian).
- [public_html/api/qris/payment-notification-endpoint.txt](public_html/api/qris/payment-notification-endpoint.txt): how to set the Midtrans notification URL.

## Author

**Obietama Ilham Rafsanjani**

- GitHub: https://github.com/obietamawork
- LinkedIn: https://www.linkedin.com/in/obietama-ilham-rafsanjani-53bba31b8
