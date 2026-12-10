# LeadGuard — Speed-to-Lead & Automated Invoice Guard

- **Live Demo:** https://leadguard-app.onrender.com/ *(hosted on Render Free Tier + TiDB Cloud — allow ~30s on cold start)*
- **67s Video Walkthrough:** https://drive.google.com/file/d/1V4Z7bERgzsxbkqxTWKqLNTiNw73IWAa5/view?usp=drive_link

**LeadGuard** is a revenue-protection and workflow automation backend built with **Laravel 12 (PHP 8.2), MySQL/TiDB-compatible schemas, Database Queues, HMAC Webhooks, and AI Triage (with deterministic fallback)**.

It solves two measurable SMB revenue leaks:
1. **Speed-to-Lead (<60s Response):** Captures inbound leads via web form or signed JSON webhook (`POST /api/webhooks/leads`), scores urgency and estimated value, drafts an instant booking reply, and logs delivery latency.
2. **Invoice Guard & Dispute Pause Switch:** Tracks sent/overdue invoices, schedules automated reminders (`php artisan leadguard:chase-invoices`), and **immediately halts chasing** when a client flags a billing question or dispute via the client portal (`/pay/{token}`) or API.

## Dual Demo Presets
- **Apex Digital & Home Services (`apex-b2b` — Default, English/USD):** B2B agency/service operations demo tailored for global remote recruiters and integration agencies.
- **Utama Powder Coating — Serpong (`utama-powder-coating` — Indonesian/IDR):** Real-world field case study preset for workshop metal finishing estimates, WhatsApp follow-up, and deposit/invoice tracking.

## Quick Local Setup (Rp 0)
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
# Optional in a second terminal for async /api/webhooks/leads queue processing:
php artisan queue:work
```

Run automated test suite:
```bash
php artisan test
```

## Free Cloud Deployment (Render + TiDB Cloud Starter)
1. Create a free MySQL-compatible cluster on **TiDB Cloud Starter** (5 GiB, no credit card).
2. Create a **Render Web Service** connected to this repository (Runtime: **Docker**).
3. Set environment variables in Render:
   - `APP_KEY` (generated via `php artisan key:generate --show`)
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-service.onrender.com`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=...`, `DB_PORT=4000`, `DB_DATABASE=...`, `DB_USERNAME=...`, `DB_PASSWORD=...`
   - `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`
   - `QUEUE_CONNECTION=database`
   - Optional AI Triage: `AI_PROVIDER=gemini`, `AI_API_KEY=...`, `AI_MODEL=gemini-2.5-flash` (falls back automatically to deterministic rules if unset).
