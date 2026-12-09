# Deploy PMO AI on InfinityFree (e.g. pmo.free.nf)

## URLs

| URL | Purpose |
|-----|---------|
| `https://pmo.free.nf/` | Landing |
| `https://pmo.free.nf/login` | Sign in |
| `https://pmo.free.nf/dashboard` | Home (requires login) |

## Which `.htaccess` goes where?

InfinityFree only serves **`htdocs`**. Pick **one** layout:

### A) Laravel in `htdocs` + **`public/` folder** (common)

| File | Content |
|------|---------|
| `htdocs/.htaccess` | Copy from `deploy/htdocs-root-ONLY-forward-to-public.htaccess` |
| `htdocs/public/.htaccess` | Copy from repo `public/.htaccess` |

`.env`: `APP_URL=https://pmo.free.nf` (**no** `/public`).  
Scripts load as `https://pmo.free.nf/js/pmo.js` (rewrite serves `public/js/pmo.js` internally).

### B) **Flat** root (you moved `public/*` into `htdocs`)

| File | Content |
|------|---------|
| `htdocs/.htaccess` | Copy from `deploy/htdocs-FLAT-no-public-folder.htaccess` |

No `RewriteRule ... public/` — use `RewriteRule ^ index.php [L]`.

---

**Your broken mix:** root rules + `RewriteRule ^(.*)$ public/$1` **and** `APP_URL=.../public` makes the browser request `/public/js/...`, which can rewrite to `public/public/js/...` → **403**.

Do **not** use `/public` in the browser URL or in `APP_URL`.

## `.env` on the server

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pmo.free.nf
# WRONG: APP_URL=https://pmo.free.nf/public  → 403 on js/css

DB_CONNECTION=mysql
DB_HOST=sqlXXX.infinityfree.com
DB_DATABASE=if0_xxxxx_pmo_ai_db
DB_USERNAME=if0_xxxxx
DB_PASSWORD=...

SESSION_DRIVER=file
CACHE_DRIVER=file

GROQ_API_KEY=your_key
# App-side throttling (optional). Set both false so users are not blocked between clicks:
GROQ_ENFORCE_SPACING=false
GROQ_CACHE_PROVIDER_RATE_LIMIT=false
GROQ_MIN_SECONDS_BETWEEN_CALLS=0
GROQ_MIN_SECONDS_BETWEEN_CHAT=0
```

If users still see **“AI rate limit reached … seconds”** after Groq 429, either wait, upload the `.env` above, delete `bootstrap/cache/config.php`, then run **`php artisan groq:clear-rate-limit`** once (SSH/cron if available) or clear cache in File Manager / touch `storage/framework/cache/data`.

**Do not** use `/public` in `APP_URL`. Scripts must load as `https://pmo.free.nf/js/pmo.js`, not `.../public/js/...`. If you fixed `.env`, delete `bootstrap/cache/config.php` on the server so Laravel picks up the change.

Run `php artisan key:generate` locally once and copy `APP_KEY` if you cannot run Artisan on the host.

## Console shows `errors.infinityfree.net/errors/403/`

InfinityFree returns that page when the browser requests a **forbidden or missing file** (not a bug in Laravel itself).

1. Open DevTools → **Network**, reload, filter **403**.
2. Check the **Request URL** (often `favicon.ico`, `storage/...`, or a path under `vendor/`).
3. Ensure these exist in `htdocs/public/` (or web root): `favicon.ico`, `css/pmo.css`, **`js/pmo.js?v=20251223`** (chat is bundled here — **never** load `pmo-assistant-chat.js`; InfinityFree returns **403** and the chat button will not work), `images/pmo-ai-logo.png`, `images/pmo-ai-icon.jpg`.
4. After updating `pmo.js`, hard-refresh (**Ctrl+F5**) or use the `?v=20251208` query on the script URL in `layouts/app.blade.php`.
4. Upload the updated `public/.htaccess` (blocks direct access to `vendor`, `.env`, etc. — blocked URLs may still log as 403).

The app can work normally while one harmless asset 403 appears in the console.

## After code updates

Upload changed files, then in InfinityFree File Manager set writable: `storage/` and `bootstrap/cache/` (755 or 775).

Optional: import DB or run migrations locally and export SQL to phpMyAdmin.