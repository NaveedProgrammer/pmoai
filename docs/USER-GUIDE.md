# PMO AI — User Guide

**Intelligent Project Management** — manage portfolios and projects (tasks, budget, risks, reports) and use AI to rank priorities and suggest what to do next.

This guide is for **project managers**, **team members**, and **administrators**.  
Technical overview and presentation Q&A: [README.md](../README.md).

---

## Quick start (about 10 minutes)

1. Sign in with the email and password from your administrator.  
2. Open **Home** — read the AI brief and the priority list (**#1** = focus first).  
3. Open the **#1** project.  
4. Read the **AI** tab and the **Alerts** tab.  
5. Update one task or risk (if you have permission).  
6. Open the blue **chat** button and ask: *What should I focus on today?*

**Demo logins (local / training only)**  
- Administrator — `admin@pmoai.com` / `Admin@12345`  
- Project Manager — `pm@pmoai.com` / `password`  
- Team member — `dev1@pmoai.com` / `password`  

Change these passwords in any real environment.

---

## 1. Sign in and find your way

**Sign in**  
Go to the login page, enter email and password, then you land on **Home**.

**Sidebar**

| Menu | What it is for |
|------|----------------|
| Home | KPIs, priority ranking, AI decision brief |
| Projects | List, create, and open projects |
| Tasks | All tasks; filter or open My tasks |
| Budget | Record and review expenses |
| Risks | Risk and issue register |
| AI Insights | Full portfolio AI report and charts |
| Help | This guide inside the app |
| Portfolios | Groups of related projects |
| Reports | Standard reports and exports |
| Settings | Admin: company, AI, users, roles |

**Top bar**  
Help · Chat · Notifications (bell) · Profile / password / logout

---

## 2. Home (dashboard)

You will usually see:

- KPI cards (active projects, need attention, budget used, totals)  
- **AI Decision Brief** — short executive summary from the latest analysis  
- **Priority ranking** — projects ordered **#1, #2, #3…**  
- Simple charts for status and health  

**Useful actions**

| Action | Meaning |
|--------|---------|
| Run AI Analysis | Refresh portfolio-wide ranking after big updates |
| View insights | Open AI Insights for more detail |
| Open (on a row) | Go to that project |

A **Quick start** checklist may appear on first visits. Dismiss it when ready; you can restore it from Help.

---

## 3. Portfolios

Portfolios group related projects (for example “Digital Transformation”).

- Search and open portfolios.  
- **Add Portfolio** (PM / Admin).  
- **Analyze Portfolio** — AI summary for that group.  
- After AI has run, use **Projects by priority rank** to jump to a ranked project.  
- Portfolio detail shows KPIs, AI summary, and the projects table.

---

## 4. Projects

**List**  
Filter and search projects you are allowed to see. Create a **New project** with name, portfolio, manager, description, budget, and dates.

**Tip:** Write a clear **description** (scope, systems, constraints). AI uses it for intake analysis and risk ideas.

**Header actions on a project**

| Action | Purpose |
|--------|---------|
| Project report | Charts, budget, risks, print-friendly report |
| AI check | Run AI for this project |
| Back | Return to the project list |

---

## 5. Project tabs (one place for everything)

Each project has tabs. The address can include a tab name so actions (such as marking an alert read) **keep you on the same tab**.

| Tab | Purpose |
|-----|---------|
| Overview | Description, budget tiles, save project details |
| Stages | Phase playbook and stage status |
| Tasks | Tasks for this project |
| Charts | Progress, budget, tasks, risks visuals |
| Budget & risks | Spend summary and risk shortcuts |
| Team & deps | Members, resources, dependencies |
| Activity | Recent change log |
| Alerts | Notifications for this project |
| AI | AI brief, worklist, history, chat hint |

---

## 6. Tasks

- **Tasks** menu — all tasks with filters (project, status, assignee).  
- **My tasks** — only items assigned to you.  
- On the project **Tasks** tab — quick status updates and full edit where allowed.  
- Link a task to a **stage** when it belongs to a phase.  
- If work is blocked, write a clear **blocker** note.  
- Completing tasks updates **project progress** (unless manual progress is turned on in Overview).

---

## 7. Stages (phases)

Stages follow your PMO template (for example Initiation → Planning → Execution → Testing → Closure).

- **Stages** menu — see phase status across projects.  
- On the project **Stages** tab — playbook steps, status, progress %, blockers.  
- Mark a stage **Completed** at 100% when that phase is truly done.  
- Clear blocker notes help both people and AI stay accurate.

---

## 8. Budget and expenses

- **Budget** menu — record expenses by project and category.  
- Spend rolls into **actual cost** and utilization on the project.  
- **Overview** shows planned vs actual; update estimated budget when plans change.  
- **Charts** tab and **Project report** show estimated vs actual and spend by category.

---

## 9. Risks and issues

- Add, edit, and resolve risks with severity (Low → Critical) and status (Open, In progress, Resolved, Closed, and similar).  
- After AI analysis, some items may appear with an **AI** badge. **You** confirm, edit, or close them — AI does not close risks by itself.  
- Use the project **Budget & risks** tab for quick actions and links to the full register.

---

## 10. Team, resources, and dependencies

- **Team & deps** tab — project members and links to other projects.  
- **Resources** menu — resource pool and how much of each person’s time is allocated.  
- Dependencies and allocations also feed AI context for schedule and risk advice.

---

## 11. AI analysis and priorities

**How ranking works**

1. Someone with permission runs **Run AI Analysis** (Home), **Analyze Portfolio**, or **AI check** (project).  
2. The system sends project metrics and context to the AI provider (Groq by default, or OpenAI if selected).  
3. AI returns a **priority rank** and narrative (**#1** = most urgent).  
4. Ranks appear on Home, AI Insights, portfolios, and the project AI tab.

**Automatic refresh**  
If automatic analysis is on in Settings, edits to tasks, risks, stages, or budget can queue a short delayed re-analysis. You may see a message that AI is reading the project.

**When to run AI manually**  
After bulk task updates, major risk changes, before a steering meeting, or when the priority list looks stale.

**Without an API key**  
The app can still show **demo AI data** from sample seed content. Live ranking and chat need a configured provider key on the server.

---

## 12. AI chat assistant

**Portfolio chat (any page)**  
Use the blue chat button or the top-bar chat icon. Ask about priorities, budgets, and risks across projects you can access.

**Project chat (project page only)**  
Answers stay focused on **that project only**.

**Good example questions**

- Which project should I focus on first?  
- What blockers are open on this project?  
- How does actual spend compare to budget?  
- Summarize risks for a steering meeting.

Replies are formatted for easy reading (lists and emphasis).

---

## 13. Notifications and alerts

- **Bell** — all your notifications; open the full list from the dropdown.  
- **Alerts** tab on a project — only that project’s alerts; marking read keeps you on Alerts.  
- Typical types: AI attention, priority changes, new AI risks, stage changes, deadline warnings.  
- **All notifications** page — filter and mark all read.

---

## 14. Reports

**Reports hub**  
Tiles for portfolio summary, resource allocation, AI priority, and similar reports. Some support print or CSV.

**Project report**  
From a project, open **Project report** for KPIs, charts, budget and risk summaries, phase table, print, and CSV. This works as a **live snapshot** for in-progress projects, not only completed ones.

---

## 15. AI Insights

Deeper than Home for portfolio reviews:

- Priority table with health and risk level  
- Charts of scores and distribution  
- Link to the latest analysis run  

Use this before executive or portfolio meetings.

---

## 16. Settings (administrators)

Typical Settings areas:

- **General & AI** — app name, company, currency, timezone, warning thresholds, AI provider/model options, auto-analysis, test connection, clear AI cooldown if needed. API keys stay on the server, not in the browser.  
- **Priority weights** — sliders that should total 100%; they shape baseline scoring before the AI narrative.  
- **Stage templates** — define the default lifecycle phases for new projects.  
- **Users / Roles** — create users, assign roles, set permissions, activate or deactivate accounts.

---

## 17. Roles (who can do what)

| Capability | Administrator | Project Manager | Team member |
|------------|---------------|-----------------|-------------|
| View assigned projects | Yes | Yes | Yes |
| Manage tasks | Yes | Yes | Usually yes |
| Manage budget / expenses | Yes | Yes | Often limited |
| Run AI analysis | Yes | Yes | No |
| Settings / users | Yes | No | No |
| All projects | Yes | Scoped | Assigned only |

Exact rights depend on **Roles** configuration in Settings.

---

## 18. Tips for better results

1. Write real project descriptions — AI quality depends on them.  
2. Keep risks current; resolve or downgrade when mitigated.  
3. Use stages and blocker notes honestly.  
4. Record expenses so budget and AI cost views stay truthful.  
5. Run AI after big changes (or rely on auto-analysis if enabled).  
6. Treat priority **#1** as your daily starting point, not the only truth.  
7. Review AI-suggested risks before sharing outside the team.

---

## 19. Simple glossary

| Term | Meaning |
|------|---------|
| Portfolio | Group of related projects |
| Priority rank | Order from the latest AI run (#1 = highest urgency) |
| Stage / phase | Step in the delivery lifecycle |
| AI check | Analysis focused on one project |
| Live snapshot | Project report while work is still in progress |
| Groq / OpenAI | External AI providers used for analysis and chat |

---

## Need help?

Open **Help** in the sidebar, or ask the **chat assistant**.

For architecture, AI provider notes, modules, and presentation questions, see [README.md](../README.md).
