# PMO AI

**Intelligent Project Management** — Laravel-based PMO dashboard with portfolios, projects, budget, risks, tasks, reports, and **Groq-powered** AI prioritization, insights, and chat.

📘 **End users:** read the full **[User Guide (A–Z)](docs/USER-GUIDE.md)** or open **Help** in the app after login.

---

## Features

- **Dashboard** — KPIs, AI decision brief, priority ranking (#1 = focus first)
- **Portfolios & projects** — Lifecycle stages, tasks, team, dependencies
- **Budget & risks** — Expenses, utilization, risk register, AI-suggested risks
- **AI analysis** — Portfolio ranking, project refresh, auto-analysis on activity (optional)
- **AI chat** — Portfolio assistant everywhere; project-scoped chat on project pages
- **Reports** — Hub reports, per-project completion report (charts, print, CSV)
- **Notifications** — In-app alerts; project Alerts tab with tab-preserving actions
- **RBAC** — Administrator, Project Manager, Team Member (+ custom roles)
- **Landing page** — Public marketing site + login

**Stack:** Laravel 10, Blade, Bootstrap 5, jQuery, ApexCharts, SweetAlert2, Groq API. No Node build step — assets in `public/` and CDN scripts.

---

## Requirements

- PHP 8.1+
- MySQL / MariaDB
- Composer
- Groq API key (optional for live AI; demo seed works without it)

---

## Installation (local / XAMPP)

1. Clone or copy project to your web root (e.g. `htdocs/pmo-ai`).

2. Environment:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

3. Configure `.env`:
   ```env
   DB_DATABASE=pmo_ai
   DB_USERNAME=root
   DB_PASSWORD=

   APP_URL=http://localhost:88/pmo-ai/public
   ```

4. Migrate and seed:
   ```bash
   php artisan migrate --seed
   ```
   Refresh demo data only:
   ```bash
   php artisan db:seed --class=Database\\Seeders\\PmoDemoSeeder
   ```

5. Storage link:
   ```bash
   php artisan storage:link
   ```

6. Point the browser at the `public/` folder (Apache/Nginx) or:
   ```bash
   php artisan serve
   ```

7. Log in — see [Demo logins](#demo-logins) below.

### Branding

Assets in `public/images/`:

- `pmo-ai-logo.png` — sidebar and app shell  
- `pmo-ai-logo-wordmark-light.jpg` — light backgrounds (e.g. landing navbar)  

Regenerate favicon after icon changes:
```bash
php scripts/generate-favicon.php
```

---

## Groq API

Add to `.env`:

```env
GROQ_API_KEY=your_key
GROQ_API_URL=https://api.groq.com/openai/v1
GROQ_MODEL=allam-2-7b
GROQ_FALLBACK_MODEL=qwen/qwen3.8-27b
GROQ_TIMEOUT=60
GROQ_MAX_TOKENS=896
GROQ_PORTFOLIO_MAX_TOKENS=768
GROQ_PROJECT_MAX_TOKENS=768
GROQ_CHAT_MAX_TOKENS=512
GROQ_OUTPUT_TOKEN_CEILING=896

AI_AUTO_ANALYSIS=true
AI_ANALYSIS_INTERVAL=600
AI_ANALYSIS_DEBOUNCE=50
AI_AUTO_CREATE_RISKS=true
```

**Optional app-side throttling** (default off — does not block users between clicks):

```env
GROQ_ENFORCE_SPACING=false
GROQ_CACHE_PROVIDER_RATE_LIMIT=false
GROQ_MIN_SECONDS_BETWEEN_CALLS=0
GROQ_MIN_SECONDS_BETWEEN_CHAT=0
```

- **Test:** Settings → **Test Connection**  
- **Clear stale cooldown:** Settings → **Clear AI cooldown cache** or `php artisan groq:clear-rate-limit`  
- After `.env` changes: `php artisan config:clear`
- On free / on-demand Groq tiers, models like `qwen/qwen3.8-27b` may return **OTPM** errors if `max_tokens` is too high. Keep the values above (or lower `GROQ_OUTPUT_TOKEN_CEILING` to e.g. `768`). The app retries once with a smaller cap when Groq reports “Request too large”.

---

## Demo logins

| Email | Password | Role |
|-------|----------|------|
| `admin@pmoai.com` | `Admin@12345` | Administrator |
| `pm@pmoai.com` | `password` | Project Manager |
| `dev1@pmoai.com` | `password` | Team member |

---

## Scheduler & commands

```bash
php artisan pmo:analyze
php artisan pmo:analyze --force
php artisan groq:clear-rate-limit
```

Cron (production):

```bash
* * * * * php /path/to/artisan schedule:run
```

---

## Deployment

- **InfinityFree / free hosting:** see [deploy/infinityfree.md](deploy/infinityfree.md)  
  - Use `APP_URL` **without** `/public` in the browser path  
  - Chat JavaScript is bundled in `public/js/pmo.js` (do not rely on `pmo-assistant-chat.js` — may 403)

---

## Architecture (overview)

| Area | Location |
|------|----------|
| Auth & roles | Session auth, `PmoPermissions`, middleware |
| Metrics & scoring | `ProjectMetricsService`, `PriorityScoringService` |
| AI / Groq | `AIAnalysisController`, JSON validation |
| Auto-analysis | `ProjectAiAnalysisScheduler`, `RunProjectAiAnalysisJob` |
| Rate limiting | `GroqRateLimitService` (configurable) |
| Notifications | `NotificationService`, `PmoNotification` |
| Project tabs | `?tab=` query + `ProjectTabRedirect` |

Activity on tasks, stages, risks, expenses, and projects can queue debounced AI refresh with **past / current / future** narrative on the project **AI** tab.

---

## Documentation

| Document | Audience |
|----------|----------|
| [docs/USER-GUIDE.md](docs/USER-GUIDE.md) | **All users** — complete A–Z guide |
| [deploy/infinityfree.md](deploy/infinityfree.md) | Hosting on InfinityFree |
| In-app **Help** | Same topics, quick reference (`/help`) |

---

## Modules included

Landing, auth, dashboard, portfolios, projects (tabbed detail), stages, tasks, resources, expenses, risks, dependencies, notifications, AI insights, reports (including project completion report), settings, users & roles, demo seed (flagship sample projects).

---

## Known limitations

- Groq model must return valid JSON for analysis; malformed responses are rejected safely.
- Without `GROQ_API_KEY`, demo AI data is used; chat and live ranking need the key.
- Scheduled auto-analysis requires OS cron for `schedule:run`.
- Free hosts may block certain static filenames; prefer `pmo.js` for chat.

---

## License

Proprietary / project-specific — adjust for your organization.