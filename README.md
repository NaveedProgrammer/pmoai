# PMO AI

Intelligent Project Management dashboard — portfolios, projects, budget, risks, tasks, reports, and AI-powered prioritization and chat.

📘 **User Guide:** [docs/USER-GUIDE.md](docs/USER-GUIDE.md) — start here for how to use the app (also available under **Help** after login).

---

## Features

- **Dashboard** — KPIs, AI decision brief, and priority ranking so the most urgent project is clear first.
- **Portfolios & projects** — Group work by program, manage lifecycle stages, tasks, team, and dependencies.
- **Budget & risks** — Track expenses and utilization; maintain a risk register including AI-suggested risks.
- **AI analysis** — Rank projects, refresh a single project brief, and optionally auto-analyze after activity.
- **AI chat** — Portfolio assistant on every page; project-scoped chat on project detail pages.
- **Reports** — Hub reports plus per-project completion-style reports with charts, print, and CSV.
- **Notifications** — In-app alerts and a project Alerts tab that keeps you on the same tab after actions.
- **Roles & access** — Administrator, Project Manager, Team Member, plus custom roles and permissions.
- **Landing & auth** — Public landing page and secure session login.

---

## Requirements

- PHP 8.1 or newer
- MySQL or MariaDB
- Composer
- Web server pointing at the app’s public folder (or Laravel’s built-in server for local use)
- Optional: Groq or OpenAI API key for live AI (demo seed data works without a key)

---

## How AI is used (OpenAI / Groq)

This project talks to AI through an **OpenAI-compatible chat API** (same style of “chat completions” request used by OpenAI).

**Which AI runs**

- **Default:** Groq (fast models configured in settings / environment).
- **Optional:** OpenAI (fixed model **gpt-4o** when OpenAI is selected).
- Admins can switch provider under **Settings → AI**. Environment defaults apply until settings are saved.

**What AI does**

- Portfolio ranking and executive-style summaries
- Per-project briefs (past / current / future narrative, risk level, recommended actions)
- Optional auto-creation of suggested risks
- Portfolio chat and project-scoped chat replies

**How it works in short**

1. The app builds structured project/portfolio context (tasks, stages, budget, risks, activity).
2. A **system prompt** sets PMO rules and the required reply shape; a **user message** carries the data and question.
3. The selected provider returns text; analysis and chat expect **structured JSON**, which the app validates before saving or showing.
4. Invalid or empty AI replies are rejected safely; without an API key, seeded demo AI content is used instead of live calls.

---

## Architecture (overview)

PMO AI is a **Laravel** web app with **Blade** views, **Bootstrap** UI, and browser JavaScript for charts and the chat widget. There is no separate Node frontend build for day-to-day use.

**Request flow**

1. Browser hits routes (login, dashboard, projects, AI endpoints).
2. Auth and permission middleware decide what the user can see or change.
3. Controllers load models and call **services** for scoring, progress, budget, health, and AI.
4. AI calls go through a provider service (Groq or OpenAI), then results are stored (analysis runs, project analyses, risks, notifications) and shown in views.

**Main layers**

- **Presentation** — Blade layouts, project tabs (`?tab=`), dashboard, reports, Help.
- **Application** — Controllers for projects, portfolios, tasks, risks, expenses, AI, settings, users.
- **Domain services** — Priority scoring, project metrics/health/progress, stage templates, budget monitoring, activity logging, AI scheduling/jobs, rate-limit helpers for Groq.
- **Data** — Eloquent models and MySQL tables for users, roles, portfolios, projects, stages, tasks, expenses, risks, AI runs, notifications, settings.
- **Background** — Optional queued/scheduled project AI refresh when automatic analysis is enabled (needs the scheduler running in production).

Activity on tasks, stages, risks, expenses, and projects can queue a debounced AI refresh so the project **AI** tab stays current.

---

## Modules included

| Module | Short detail |
|--------|----------------|
| **Landing** | Public marketing page and entry to login. |
| **Auth & profile** | Sign-in, logout, profile, and password change. |
| **Home / dashboard** | KPIs, AI brief, and ranked project list. |
| **Portfolios** | Group projects; portfolio AI summary and ranked list. |
| **Projects** | Create/edit projects; tabbed detail (overview, stages, tasks, charts, budget/risks, team, activity, alerts, AI). |
| **Stages** | Lifecycle phases and playbook guidance per phase. |
| **Tasks** | Cross-project and my-tasks views; status and blockers. |
| **Resources** | Resource pool and allocations to projects. |
| **Budget / expenses** | Record spend; roll into actual cost and utilization. |
| **Risks** | Risk register; AI-suggested items for human review. |
| **Dependencies** | Links between projects that affect planning and AI context. |
| **AI Insights** | Deeper portfolio AI report and charts. |
| **AI chat** | Global portfolio assistant and project-only chat. |
| **Notifications** | Bell list and project Alerts tab. |
| **Reports** | Standard hub reports and project completion report. |
| **Settings** | Company defaults, AI provider/model options, stage templates, priority weights. |
| **Users & roles** | User accounts and permission-based RBAC. |
| **Help** | In-app user guide aligned with this documentation. |

---

## Questions (presentation / viva)

**Q: Which language and coding stack is used?**  
**A:** Backend is PHP with the Laravel framework. Views are Blade templates. Frontend uses Bootstrap, jQuery, and chart libraries. AI is called over HTTP using an OpenAI-compatible chat API (Groq by default, or OpenAI).

**Q: What about the database?**  
**A:** Relational MySQL/MariaDB. Core entities include users, roles, permissions, portfolios, projects, stages, tasks, expenses, risks, dependencies, AI analysis runs, notifications, and settings, linked with normal Eloquent relationships.

**Q: How does input and output work?**  
**A:** Users submit forms and chat messages in the browser. Controllers validate input, update the database, and optionally send structured context to the AI. Output is HTML pages, notifications, saved AI briefs/ranks, and JSON chat replies rendered in the assistant UI.

**Q: Which files matter and what do they do?**  
**A:** Routes define URLs. Controllers handle requests. Models represent tables. Services hold business logic (scoring, AI, progress). Blade views render screens. JavaScript powers chat and UI helpers. Migrations/seeders create and demo the database. Settings and environment values configure AI keys and app options.

**Q: Which AI is used?**  
**A:** Groq is the default provider. OpenAI (gpt-4o) can be selected in Settings. Both use the same chat-completions style integration inside the app.

**Q: How does AI analyze projects?**  
**A:** The app collects metrics and narrative context (description, stages, tasks, budget, risks, recent activity), sends them with a PMO system prompt, and asks for structured JSON (priority, risk level, past/current/future insights, recommended actions). Valid results are stored and shown on Home, Insights, and the project AI tab.

**Q: How are prompts turned into replies?**  
**A:** Each call has a system prompt (role, rules, format) and user content (data and/or chat question). The model returns JSON. The app parses and validates it; good replies are shown or saved, bad ones are discarded with a safe message.

**Q: How is the chatbot used in programming terms?**  
**A:** Frontend sends the message to an authenticated AI chat endpoint (portfolio or project). The controller builds context the user is allowed to see, calls the AI provider service, expects a JSON `reply`, and returns it to the chat widget. Chat is throttled and scoped (project chat cannot discuss other projects).

**Q: What conditions are used throughout?**  
**A:** Auth and role/permission checks; project access middleware; closed/completed project rules for some AI actions; validation on forms; AI JSON schema checks; optional auto-analysis interval/debounce; provider/rate-limit handling for Groq; chat and analysis only when a key and provider are available (otherwise demo/fallback behavior).

**Q: What are the main limitations of the dashboard?**  
**A:** Live AI needs a valid API key and network access. Analysis depends on data quality (descriptions, tasks, risks). Malformed AI JSON is rejected. Auto-analysis needs the scheduler in production. Free hosting may limit some static assets. AI suggestions (especially risks) need human review before acting.

**Q: Does the system follow MVC?**  
**A:** Yes in Laravel style: routes → controllers → models/services → Blade views. Heavier logic sits in services rather than fat controllers.

**Q: How do login and roles work?**  
**A:** Session-based login. Roles (Administrator, Project Manager, Team Member, or custom) map to permissions that gate menus and actions such as settings, users, or running AI.

**Q: What is the project lifecycle in the app?**  
**A:** Projects move through configurable stages (e.g. initiation through closure), with tasks and progress feeding health and AI. Status can include active, completed, or cancelled; completed/cancelled projects are treated differently for ongoing AI refresh.

**Q: When does AI run — manual, automatic, or both?**  
**A:** Both. Users can run portfolio or project analysis from buttons. If automatic analysis is enabled, meaningful activity can queue a debounced refresh.

**Q: What data is sent to the AI?**  
**A:** Structured summaries: project identity and description, stage/task progress, budget vs spend, open risks, dependencies, and recent activity — not raw secret credentials. Chat also receives conversation turns plus portfolio or single-project context.

**Q: What if the AI API fails or is rate-limited?**  
**A:** The UI shows a clear error or unavailable message. Analysis is not partially saved as “valid.” Groq-related cooldown/cache can be cleared by an admin in Settings when needed.

**Q: How are API keys kept safe?**  
**A:** Keys live in server environment / settings storage, not in the browser. Pages use login, CSRF protection on posts, and permission checks so only authorized users trigger AI or admin actions.

**Q: If you had one more month, what would you improve?**  
**A:** Typical answers: richer offline fallbacks, clearer AI explainability, stronger mobile polish, more report templates, and tighter hosting/ops docs for production cron and queues.
