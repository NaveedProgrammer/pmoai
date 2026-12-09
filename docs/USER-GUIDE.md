# PMO AI — Complete User Guide (A to Z)

**Intelligent Project Management** — track portfolios, projects, budget, tasks, and risks, then use AI to prioritize work and spot problems early.

This guide is written for **project managers**, **team members**, and **administrators**. Technical setup lives in [README.md](../README.md).

---

## Table of contents

1. [Getting started](#1-getting-started)  
2. [Signing in and navigation](#2-signing-in-and-navigation)  
3. [Home (dashboard)](#3-home-dashboard)  
4. [Portfolios](#4-portfolios)  
5. [Projects](#5-projects)  
6. [Project detail tabs](#6-project-detail-tabs)  
7. [Tasks](#7-tasks)  
8. [Stages (project phases)](#8-stages-project-phases)  
9. [Budget and expenses](#9-budget-and-expenses)  
10. [Risks and issues](#10-risks-and-issues)  
11. [Team, resources, and dependencies](#11-team-resources-and-dependencies)  
12. [AI analysis and priorities](#12-ai-analysis-and-priorities)  
13. [AI chat assistant](#13-ai-chat-assistant)  
14. [Notifications and alerts](#14-notifications-and-alerts)  
15. [Reports](#15-reports)  
16. [AI Insights](#16-ai-insights)  
17. [Settings (administrators)](#17-settings-administrators)  
18. [Roles and who can do what](#18-roles-and-who-can-do-what)  
19. [Tips for good results](#19-tips-for-good-results)  
20. [Glossary](#20-glossary)  

---

## 1. Getting started

### What you need

- A browser (Chrome, Edge, or Firefox recommended).  
- Login credentials from your administrator.  
- For **live AI**: your organization must configure a Groq API key on the server (you do not enter this in the app).

### First login (demo / local)

After `php artisan migrate --seed`, you can use:

| Role | Email | Password |
|------|--------|----------|
| Administrator | `admin@pmoai.com` | `Admin@12345` |
| Project Manager | `pm@pmoai.com` | `password` |
| Team member | `dev1@pmoai.com` | `password` |

Change passwords in production.

### Recommended first 10 minutes

1. Open **Home** — read the priority list and AI brief.  
2. Open the **#1 ranked project**.  
3. Read the **AI** tab and **Alerts** tab.  
4. Update one **task** or **risk** to see automatic refresh (if enabled).  
5. Click the blue **chat** button and ask: *“What should I focus on today?”*

---

## 2. Signing in and navigation

### Sign in

1. Go to your site URL (e.g. `https://yoursite.com/login`).  
2. Enter email and password.  
3. You land on **Home**.

### Sidebar menu

| Menu | Purpose |
|------|---------|
| **Home** | Dashboard, KPIs, priority ranking, AI decision brief |
| **Projects** | List, create, and open projects |
| **Tasks** | All tasks across projects |
| **Budget** | Record and review expenses |
| **Risks** | Risk & issue register |
| **AI Insights** | Full portfolio AI report and charts |
| **Help** | This guide inside the app |
| **Portfolios** | Program / portfolio groups |
| **Reports** | Standard reports and exports |
| **Settings** | Admin: company, AI, users, roles |

### Top bar

- **Help** (?) — User guide.  
- **Chat** — Portfolio AI assistant.  
- **Bell** — All notifications.  
- **Profile** — Profile, password, logout.

---

## 3. Home (dashboard)

### What you see

- **KPI cards** — Active projects, need attention, budget used, total projects.  
- **AI Decision Brief** — Executive-style summary from the latest analysis.  
- **Priority ranking** — Projects ordered **#1, #2, #3…** (#1 = highest urgency).  
- **Charts** — Status and health at a glance.

### Actions

| Button | What it does |
|--------|----------------|
| **Run AI Analysis** | Re-runs portfolio-wide AI ranking (use after major updates). |
| **View insights** | Opens **AI Insights** for more detail. |
| **Open** (on a row) | Opens that project. |

### Quick start panel

On first visits, Home may show a **Quick start** checklist. Dismiss it with **Got it**; restore it from **Help → Show quick start on Home again**.

---

## 4. Portfolios

Portfolios group related projects (e.g. “Digital Transformation”).

### Portfolio list

- Search by name or code.  
- **Add Portfolio** (PM / Admin).  
- **Analyze Portfolio** — AI summary for projects in that portfolio.  
- **Projects by priority rank** — Dropdown to jump to a ranked project (after AI has run).

### Portfolio detail

- KPIs (active, delayed, critical, average progress).  
- **Portfolio AI analysis** — Executive summary and recommended focus.  
- **Projects table** — Sorted by AI priority rank when available.

---

## 5. Projects

### Project list

- Filter and search projects you are allowed to see.  
- **New project** — Name, portfolio, PM, description, budget, dates.  
- **Description matters** — AI uses it for intake analysis and risks.

### Creating a project

1. Click **New project**.  
2. Fill **name**, **portfolio**, **planned budget**, **deadline**, and a clear **description** (scope, systems, constraints).  
3. Save — AI may queue an intake analysis automatically.

### Project header actions

| Action | Purpose |
|--------|---------|
| **Project report** | Charts, budget, risks, print/PDF-friendly report |
| **AI check** | Run AI for this project in its portfolio context |
| **Back** | Return to project list |

---

## 6. Project detail tabs

Each project opens with tabs. The URL can include `?tab=` so actions (e.g. mark alert read) **keep you on the same tab**.

| Tab | Slug in URL | What it’s for |
|-----|-------------|----------------|
| **Overview** | *(default)* | Description, budget tiles, save project details |
| **Stages** | `?tab=stages` | Phase playbook and stage status |
| **Tasks** | `?tab=tasks` | Tasks for this project |
| **Charts** | `?tab=charts` | Progress, budget, tasks, risks visuals |
| **Budget & risks** | `?tab=money` | Spend summary and risk list shortcuts |
| **Team & deps** | `?tab=team` | Members, resources, dependencies |
| **Activity** | `?tab=activity` | Recent change log |
| **Alerts** | `?tab=alerts` | Notifications for this project |
| **AI** | `?tab=ai` | AI brief, worklist, history, chat hint |

**Example:** Alerts tab link: `/projects/12?tab=alerts`

---

## 7. Tasks

### All tasks page

- Filter by project, status, assignee.  
- **My tasks** — Tasks assigned to you.

### On the project **Tasks** tab

- Quick status changes (e.g. mark **Completed**).  
- **Manage tasks** — Full task list with edit modals.  
- Link tasks to a **stage** when relevant.

### Good practice

- Set **blocker** text when status is blocked.  
- Completing tasks updates **project progress** (unless manual progress is enabled on Overview).

---

## 8. Stages (project phases)

Stages follow your PMO template (e.g. Initiation → Planning → Execution → Testing → Closure).

### Stages list (menu)

- Cross-project view of phase status.

### On project **Stages** tab

- Playbook steps for the current phase.  
- Edit stage: status, progress %, blockers.  
- Mark stage **Completed** at 100% when the phase is done.

Blocked stages with clear **blocker** notes help AI and reports stay accurate.

---

## 9. Budget and expenses

### Budget menu (expenses)

- Record expenses by project and category.  
- Actual spend rolls into project **actual cost** and utilization.

### On project **Overview**

- Planned budget vs actual spend.  
- Update **estimated budget** when plans change (optional reason is logged in history).

### Charts

- Project **Charts** tab and **Project report** show estimated vs actual and spend by category.

---

## 10. Risks and issues

### Risks register

- Add, edit, resolve risks.  
- Severity: Low / Medium / High / Critical.  
- Status: Open, In progress, Resolved, Closed, etc.

### AI-suggested risks

- After analysis, new items may appear with an **AI** badge (`ai_suggested`).  
- **You** confirm, edit, or resolve them — AI does not close risks automatically.

### On project **Budget & risks** tab

- Quick resolve actions and link to full risk register.

---

## 11. Team, resources, and dependencies

### Team & deps tab (project)

- **Members** on the project.  
- **Dependencies** between projects (e.g. “We need Project A before we integrate”).

### Resources menu

- Resource pool and allocations (who is assigned how much %).

Dependencies and allocations feed AI context for scheduling and risk calls.

---

## 12. AI analysis and priorities

### How priority rank works

1. You run **Run AI Analysis** (Home) or **Analyze Portfolio** / **AI check** (project).  
2. The system sends project metrics (tasks, risks, budget, stages) to the AI.  
3. AI returns a **priority rank** per project (**#1 = most urgent**).  
4. Ranks appear on Home, AI Insights, portfolio pages, and project AI tab.

### Automatic refresh

If **Automatic analysis** is on in Settings, edits to tasks, risks, stages, or budget can queue a **debounced** re-analysis (usually within about a minute). You may see “AI is reading your project…” on the project page.

### When to run AI manually

- After bulk task updates.  
- After closing major risks.  
- Before a steering meeting.  
- When priority list looks stale.

### Without an API key

The app runs with **demo AI data** from seeders; live rankings and chat need `GROQ_API_KEY` on the server.

---

## 13. AI chat assistant

### Portfolio chat (any page)

- Click the blue **chat** button (bottom-right) or top bar chat icon.  
- Ask about priorities, budgets, risks across **projects you can access**.

### Project chat (project page only)

- Same button, but answers are **scoped to that project only**.

### Example questions

- Which project should I focus on first?  
- What blockers are open on this project?  
- How does actual spend compare to budget?  
- Summarize risks for the steering deck.

Replies use markdown (lists, bold) for readability.

---

## 14. Notifications and alerts

### Bell (top bar)

- All your notifications; open full list from the dropdown.

### Project **Alerts** tab

- Notifications tied to this project only.  
- **Mark read** — stays on Alerts tab (`?tab=alerts`).  
- Types include: AI attention, priority changes, new AI risks, stage changes, deadline warnings.

### All notifications page

- Filter and **mark all read**.

---

## 15. Reports

### Reports hub

- Tiles for report types (portfolio summary, resource allocation, AI priority, etc.).  
- Some reports support **print** or **CSV** download.

### Project report

From a project: **Project report** / **Open project report** → completion-style report with:

- Overview KPIs and charts  
- Budget and risk summaries  
- Phase table  
- **Print report** and **Download CSV**

Works for in-progress projects (live snapshot), not only completed ones.

---

## 16. AI Insights

Deeper portfolio view than Home:

- Priority table with health and risk level  
- Charts of scores and distribution  
- Link to latest analysis run  

Use this before executive or portfolio review meetings.

---

## 17. Settings (administrators)

**Settings** → tabs:

### General & AI

- App name, company, currency, timezone  
- Budget and deadline warning thresholds  
- AI model name, analysis interval, auto-analysis on/off  
- **Test Connection** — verifies Groq API  
- **Clear AI cooldown cache** — if users see stale “rate limit” messages  

Groq **API key** is only in server `.env`, not in the browser.

### Priority weights

- Sliders must total **100%** — drives baseline scoring before AI narrative.

### Users / Roles

- Create users, assign roles, toggle active.  
- Customize role permissions.

---

## 18. Roles and who can do what

| Capability | Administrator | Project Manager | Team member |
|------------|---------------|-----------------|-------------|
| View assigned projects | Yes | Yes | Yes |
| Manage tasks | Yes | Yes | Yes (typical) |
| Manage budget / expenses | Yes | Yes | Often limited |
| Run AI analysis | Yes | Yes | No |
| Settings / users | Yes | No | No |
| All projects | Yes | Scoped | Assigned only |

Exact permissions depend on your **Roles** configuration in Settings.

---

## 19. Tips for good results

1. **Write real descriptions** on projects — AI intake quality depends on it.  
2. **Keep risks current** — resolve or downgrade when mitigated.  
3. **Use stages and blockers** — don’t leave Execution at 50% with empty blockers.  
4. **Record expenses** so budget utilization and AI costing analysis are truthful.  
5. **Run AI after big changes**, not after every tiny edit (unless auto-analysis is on).  
6. **Use priority #1** as your daily starting point, not the only source of truth.  
7. **Review AI-suggested risks** before sharing externally.  

---

## 20. Glossary

| Term | Meaning |
|------|---------|
| **Portfolio** | Group of related projects |
| **Priority rank** | Order from latest AI run (#1 = highest urgency) |
| **Stage / phase** | Step in the delivery lifecycle |
| **AI check** | Run analysis focused on one project |
| **Live snapshot** | Project report while status is not Completed |
| **Groq** | External AI API provider used for analysis and chat |

---

## Need help in the app?

Open **Help** in the sidebar or ask the **chat assistant**.

For installation, deployment (e.g. InfinityFree), and developer topics, see [README.md](../README.md) and [deploy/infinityfree.md](../deploy/infinityfree.md).

*Last updated for PMO AI — tab persistence, project report, portfolio priority dropdowns, and bundled chat script.*