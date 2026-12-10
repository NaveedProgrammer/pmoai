# PMO AI

PMO AI is a simple online workspace that helps you manage projects in one place — work, money, risks, and reports — and uses AI to tell you **which project needs attention first**.

📘 **Start here:** [User Guide](docs/USER-GUIDE.md)  
(You can also open **Help** after you sign in.)

---

## What you can do

- **Home screen** — See important numbers at a glance, a short AI summary, and a clear list of which project is #1, #2, #3…
- **Project groups** — Keep related projects together (for example all digital projects under one group).
- **Projects** — Track each project’s phases, daily work, team, and links to other projects.
- **Money** — Record spending and see how it compares to the planned budget.
- **Risks** — Log problems early; AI may also suggest risks for you to review.
- **AI review** — Ask the system to rank projects and explain what is going well, what is stuck, and what to do next.
- **Chat helper** — Ask questions in plain English about your work (all projects, or one project only).
- **Reports** — Open ready-made reports, print them, or download them for sharing.
- **Alerts** — Get reminders when something needs attention.
- **Team access** — Different people see different things (admin, manager, team member).

---

## What you need to use it

- A normal web browser (Chrome, Edge, or Firefox works well)
- An email and password from your organization
- Internet connection (especially for live AI answers)
- Someone in IT / admin to set up the system and connect AI if your company wants live advice

Sample / training logins may be provided separately for demos. Change passwords before real use.

---

## How AI works in this project (Groq and OpenAI)

Think of AI as a smart assistant that **reads your project information** and then gives advice.

**Which AI can run**

- By default the app uses **Groq** (a fast AI service).
- An admin can switch to **OpenAI** (the well-known ChatGPT company) from **Settings**.
- You do not put secret keys in the browser — only an admin configures this on the server.

**What AI helps with**

- Which project should come first
- A short story of each project: what happened, where things stand now, what might go wrong next
- Suggested next steps
- Optional risk ideas for the team to check
- Answers in the chat helper

**How it works in simple steps**

1. You (or the system) update project info — tasks, spending, risks, and so on.
2. The app prepares a clear summary of that information for the AI.
3. The AI is given rules like a PMO advisor (“be practical, focus on priority, stay honest”).
4. The AI sends back advice in a fixed, readable form.
5. The app checks the answer looks usable, then shows it on Home, Insights, or the project AI area.
6. If AI is not connected yet, sample demo advice can still appear for training.

---

## How the system is put together (simple overview)

You do not need to know coding. Here is the idea:

1. You open the website and sign in.
2. The system checks who you are and what you are allowed to see or change.
3. You click menus, fill forms, or ask the chat helper a question.
4. The system saves your updates and, when needed, asks the AI for a fresh opinion.
5. You see the result on screen as summaries, rankings, alerts, or chat replies.

**Behind the scenes (still in plain words)**

- **Screens you use** — Home, projects, reports, help, chat button.
- **Rules** — Who can edit budget, who can run AI, who only sees their own work.
- **Project memory** — All project facts are stored safely so progress, money, and risks stay together.
- **AI helper** — Called when you press Analyze / AI check, when chat is used, or when auto-refresh is turned on after big updates.
- **Alerts** — Created when something important changes (for example a new AI warning).

If auto AI refresh is on, updating tasks or risks can quietly request a new AI look after a short wait so the advice stays fresh.

---

## Code and Main Functionality of the source

The source code is organized so each part has one clear job. Together they deliver the main product features:

| Main functionality | What it does in the project |
|--------------------|-----------------------------|
| **Sign-in and roles** | Lets people log in and only see or change what their role allows. |
| **Portfolios and projects** | Create and manage project groups, project details, phases, and team. |
| **Tasks and progress** | Track to-dos, blockers, and how far each project has moved. |
| **Budget and expenses** | Record spending and compare it with the planned budget. |
| **Risks** | Store open problems; also accept AI-suggested risks for human review. |
| **Priority and health** | Calculate urgency/health from project facts before AI writes advice. |
| **AI analysis** | Send project summaries to Groq or OpenAI; save rankings and briefs. |
| **AI chat** | Answer questions about all allowed projects, or one project only. |
| **Alerts and reports** | Notify people of important changes and produce shareable reports. |
| **Settings** | Company options, AI choice, phase templates, users, and roles. |

**Simple source flow**

Screen / button → `routes/web.php` → Controller → Model (MySQL) and/or AI Service → Save result in MySQL → Show on screen

---

## Main files — how they connect and what they are for

Below are the **main source files**. Each row shows the file, **why it exists**, and **how it connects** to the rest of the project.

### 1) Entry and screens

| Main file | Purpose | How it connects |
|-----------|---------|-----------------|
| `routes/web.php` | List of website paths (Home, projects, AI, chat, settings). | Sends every click to the right controller. |
| `app/Http/Controllers/ProjectController.php` | Open, create, update, and delete projects. | Uses Project model (MySQL); project page can trigger AI check. |
| `app/Http/Controllers/DashboardController.php` | Builds the Home screen. | Reads projects + latest AI results to show priority list and summary. |
| `resources/views/projects/show.blade.php` | Project detail screen (tabs). | Shows MySQL data and AI brief; buttons call AI routes. |
| `public/js/pmo.js` | Chat button and other screen helpers. | Sends chat questions to AI routes and shows the reply. |

### 2) MySQL (project memory)

| Main file | Purpose | How it connects |
|-----------|---------|-----------------|
| `database/migrations/…_create_pmo_core_tables.php` | Creates core MySQL tables (portfolios, projects, stages, tasks). | Foundation for almost every screen. |
| `database/migrations/…_create_pmo_resources_finance_tables.php` | Creates money and resource tables. | Used by Budget, expenses, and resource screens. |
| `database/migrations/…_create_pmo_ai_notification_tables.php` | Creates AI result and alert tables. | Used after every AI run and for the bell / Alerts tab. |
| `database/seeders/PmoDemoSeeder.php` | Loads sample projects for demos/training. | Fills MySQL so Home and AI can be shown without real data. |
| `database/seeders/RolePermissionSeeder.php` | Loads roles and permissions. | Connected to login and menu access. |
| `app/Models/Project.php` | One project’s main record in MySQL. | Used by project screens, reports, and AI context. |
| `app/Models/Task.php` | Tasks in MySQL. | Updates progress; included when AI reviews a project. |
| `app/Models/ProjectRisk.php` | Risks in MySQL. | Manual risks + AI-suggested risks land here. |
| `app/Models/ProjectExpense.php` | Spending in MySQL. | Feeds budget views and AI money context. |
| `app/Models/AiAnalysisRun.php` | Saves each full AI run. | Linked to Home / AI Insights ranking history. |
| `app/Models/AiProjectAnalysis.php` | Saves each project AI brief. | Shown on project AI tab and used in ranking. |
| `app/Models/PmoNotification.php` | Saves alerts. | Shown in bell and project Alerts tab. |
| `app/Models/Setting.php` | Saves company and AI choices. | Read by AI provider and Settings screens. |

### 3) AI services (advisor)

| Main file | Purpose | How it connects |
|-----------|---------|-----------------|
| `app/Http/Controllers/AIAnalysisController.php` | Main AI door: Analyze, project AI check, chat, test connection. | Reads models from MySQL → calls AI services → saves results back. |
| `app/Services/AiProviderService.php` | Chooses Groq or OpenAI and how to call it. | Used by AIAnalysisController for every live AI request. |
| `app/Services/ProjectAiAnalysisScheduler.php` | Decides when auto AI refresh should run. | Watches project updates, then queues AI work. |
| `app/Jobs/RunProjectAiAnalysisJob.php` | Runs one project AI review in the background. | Called by the scheduler; writes into AI MySQL tables. |
| `app/Services/AiDetectedRiskService.php` | Turns AI risk ideas into risk records. | Writes into `ProjectRisk` for people to review. |
| `app/Services/AiDashboardSummaryService.php` | Short AI-style summary for Home. | Uses latest AI / project data for the dashboard. |
| `app/Services/GroqRateLimitService.php` | Handles “AI busy” / wait protection for Groq. | Protects chat and analysis when the service is overloaded. |
| `app/Console/Commands/PmoAnalyzeCommand.php` | Lets IT run AI from the server. | Same analysis path as the on-screen Analyze button. |
| `config/services.php` | AI service settings used by the app. | Connected with server secrets and AiProviderService. |

### How MySQL and AI work together

1. User updates a project / clicks Analyze / asks chat.  
2. Controller loads facts from **MySQL models**.  
3. **AI service files** send that summary to Groq or OpenAI.  
4. Useful replies are saved again in **MySQL** (AI tables, risks, alerts).  
5. Screens reload that saved advice for Home, Insights, project AI tab, and chat.

**In one line:** MySQL files are the project’s memory; AI files are the advisor that reads that memory and writes advice back into it.

---

## Main areas of the product

| Area | In plain words |
|------|----------------|
| Welcome page | Public first page before login |
| Sign in & profile | Login, logout, your name and password |
| Home | Daily starting point — numbers, AI summary, priority list |
| Project groups | Folders of related projects |
| Projects | One project’s full story in tabs |
| Phases | Steps from start to finish (plan → build → close) |
| Tasks | To-do items and who owns them |
| People & time | Who is on the team and how their time is shared |
| Money | Spending against the plan |
| Risks | Things that could go wrong |
| Links between projects | “This project waits on that one” |
| AI Insights | Deeper AI view for meetings |
| Chat helper | Ask questions anytime |
| Alerts | Reminders and warnings |
| Reports | Printable / shareable summaries |
| Settings | Company name, AI choice, phases, users (admin) |
| Users & roles | Who can do what |
| Help | This guide inside the app |

---

## Common questions (easy answers)

**Q: What technology is this built with?**  
**A:** It is a modern website for project offices. You use it in a browser. The team built it with standard web tools; you do not need to install anything on your computer beyond a browser.

**Q: Where is the information stored?**  
**A:** In a secure company database — people, projects, tasks, money, risks, AI results, and alerts all stay linked together so nothing is scattered in emails or spreadsheets only.

**Q: How does information go in and come out?**  
**A:** You type or select things on screen (forms, status updates, chat questions). The system saves them and shows updated pages, alerts, rankings, and AI advice. Reports can be printed or downloaded to share.

**Q: What are the main parts of the product?**  
**A:** Sign-in, Home, project groups, projects (with tabs), tasks, money, risks, AI review, chat, alerts, reports, settings, and help. Each part has one job so the screen stays clear.

**Q: Which AI is used?**  
**A:** Usually **Groq**. An admin can switch to **OpenAI**. Both act as the “brain” that reads project facts and writes advice.

**Q: How does AI review a project?**  
**A:** It looks at the description, phases, tasks, budget vs spend, open risks, and recent updates. Then it explains the past, the present, possible future issues, and what to do next — and ranks urgency.

**Q: How does the AI answer questions?**  
**A:** Your question plus the project facts are sent to the AI with clear instructions (be helpful, stay on topic, use the real data). The reply comes back as readable advice. If the reply is empty or nonsense, the app does not treat it as real advice.

**Q: How does the chat helper work?**  
**A:** You click the blue chat button, type a normal question, and get an answer based on projects you are allowed to see. On a project page, chat stays about **that project only**. On other pages, it can talk about your wider set of projects.

**Q: What rules does the system follow?**  
**A:** You must be signed in. Your role controls what you can change. Completed or cancelled projects are handled carefully. Forms check that required fields are filled. AI answers are checked before they are shown. Chat and AI only work fully when an admin has connected an AI service.

**Q: What are the limits?**  
**A:** Live AI needs internet and a connected AI service. Advice is only as good as the data you enter. AI can suggest risks, but people must review them. Automatic refresh needs the system to be set up correctly by IT. Always treat AI as a helper, not the final decision-maker.

**Q: Is there a clear structure to the product?**  
**A:** Yes. You use screens → the system applies your role’s rules → it saves or updates project information → when needed it asks AI → then it shows you the result. That keeps daily use simple even though a lot happens in the background.

**Q: How do login and roles work?**  
**A:** Everyone signs in with email and password. Administrators manage the whole system. Project managers run delivery, budget, and AI reviews. Team members mainly work on assigned projects and tasks. Extra custom roles can be created if needed.

**Q: How does a project move from start to finish?**  
**A:** Through phases (for example start, plan, deliver, test, close). Tasks and progress feed into the project’s health. When a project is finished or cancelled, day-to-day AI refresh treats it differently from active work.

**Q: When does AI run — by button, by itself, or both?**  
**A:** Both. You can press **Run AI Analysis**, **Analyze** on a group, or **AI check** on a project. If automatic review is turned on, important updates can trigger a fresh look after a short delay.

**Q: What information does AI see?**  
**A:** Project name and description, phase and task progress, budget vs spend, open risks, links to other projects, and recent activity. It does not need your password. Chat also sees the recent conversation so answers stay useful.

**Q: What if AI is slow, busy, or unavailable?**  
**A:** You see a clear message that advice is not available right now. The system does not pretend a failed answer is good advice. An admin can clear temporary AI “busy” blocks in Settings if needed.

**Q: How are AI secrets kept safe?**  
**A:** Connection keys stay on the company server. You never type them into the website. Only signed-in people with the right role can run AI or change settings.

**Q: If we had more time, what would improve next?**  
**A:** Clearer explanations of AI advice, better experience on phones, more ready-made report layouts, and smoother setup for companies that want automatic refresh every day.
