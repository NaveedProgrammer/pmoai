@extends('layouts.app')
@section('title','Help & guide')
@section('topbar-title','Help')
@section('content')
@include('partials.page-header', [
    'title' => 'PMO AI user guide',
    'subtitle' => 'A–Z reference — read top to bottom or open any section below',
    'actions' => '<a href="'.route('dashboard').'" class="btn btn-light border btn-sm">Home</a>',
])

<section class="pmo-card p-3 mb-4 border-primary border-opacity-25">
    <p class="small mb-2"><strong>PMO AI</strong> helps you run portfolios and projects: tasks, budget, risks, and reports — with AI that <strong>ranks priorities</strong> and suggests <strong>what to do next</strong>.</p>
    <p class="small text-muted mb-0">Tip: Start every day on <a href="{{ route('dashboard') }}">Home</a> → open priority <strong>#1</strong> → clear blockers in <a href="{{ route('tasks.index') }}">Tasks</a> and <a href="{{ route('risks.index') }}">Risks</a>.</p>
</section>

<section class="row g-4">
    <section class="col-lg-8">
        <section class="accordion" id="pmoHelpAccordion">

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#helpA" aria-expanded="true">A — Getting started</button>
                </h2>
                <section id="helpA" class="accordion-collapse collapse show" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <ul class="mb-0">
                            <li>Sign in with the email/password your admin gave you.</li>
                            <li>Open <strong>Home</strong> for KPIs and the <strong>priority ranking</strong> table.</li>
                            <li>Use the blue <i class="bi bi-chat-dots-fill"></i> chat (bottom-right) to ask what to focus on.</li>
                            <li>Live AI uses <strong>{{ $pmoAiProviderLabel ?? 'Groq' }}</strong> (<code>{{ $pmoAiModel ?? 'allam-2-7b' }}</code>). The key is <code>{{ $pmoAiKeyName ?? 'GROQ_API_KEY' }}</code> in <code>.env</code>. Switch to OpenAI gpt-4o under Settings. Demo data works without a key.</li>
                        </ul>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpB">B — Navigation & menu</button>
                </h2>
                <section id="helpB" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small">
                        <dl class="pmo-help-dl mb-0">
                            <dt>Home</dt><dd>Dashboard, AI brief, priority list</dd>
                            <dt>Projects</dt><dd>Create and open projects</dd>
                            <dt>Tasks</dt><dd>All tasks; use filters or <em>My tasks</em></dd>
                            <dt>Budget</dt><dd>Record expenses (PM/Admin)</dd>
                            <dt>Risks</dt><dd>Risk & issue register</dd>
                            <dt>AI Insights</dt><dd>Full portfolio AI report</dd>
                            <dt>Portfolios</dt><dd>Program groups + analyze portfolio</dd>
                            <dt>Reports</dt><dd>Hub reports and exports</dd>
                            <dt>Settings</dt><dd>Admin: company, AI, users, roles</dd>
                        </dl>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpC">C — Home (dashboard)</button>
                </h2>
                <section id="helpC" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p><strong>Priority ranking</strong> — #1 is the project AI says needs attention first (from the latest full analysis).</p>
                        <p><strong>Run AI Analysis</strong> — Refreshes rankings for all active projects. Use after big updates or before meetings.</p>
                        <p class="mb-0"><strong>Quick start</strong> — Short checklist on Home; restore it with the button in the sidebar on this page.</p>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpD">D — Portfolios</button>
                </h2>
                <section id="helpD" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p>Group related projects under a portfolio (e.g. digital transformation).</p>
                        <ul class="mb-0">
                            <li><strong>Analyze Portfolio</strong> — AI executive summary for that group.</li>
                            <li><strong>Projects by priority rank</strong> — Dropdown on each card (after AI has run).</li>
                            <li>Portfolio detail shows ranked projects and health KPIs.</li>
                        </ul>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpE">E — Projects (list & create)</button>
                </h2>
                <section id="helpE" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <ul class="mb-0">
                            <li>Add a clear <strong>description</strong> — AI uses it for intake and risks.</li>
                            <li>Set <strong>planned budget</strong>, <strong>deadline</strong>, and <strong>portfolio</strong>.</li>
                            <li><strong>Project report</strong> — Charts, budget, risks; print or CSV.</li>
                            <li><strong>AI check</strong> — Refresh AI outlook for this project.</li>
                        </ul>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpF">F — Project tabs (detail page)</button>
                </h2>
                <section id="helpF" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p>Each tab has a URL slug so actions keep you on the same tab (e.g. mark alert read stays on Alerts).</p>
                        <ul class="mb-0">
                            <li><strong>Overview</strong> — Edit description, budget, dates</li>
                            <li><strong>Stages</strong> — Phase playbook, blockers, progress</li>
                            <li><strong>Tasks</strong> — Work on this project</li>
                            <li><strong>Charts</strong> — Visual progress, budget, tasks, risks</li>
                            <li><strong>Budget & risks</strong> — Spend and risk shortcuts</li>
                            <li><strong>Team & deps</strong> — Members and dependencies</li>
                            <li><strong>Activity</strong> — Change history</li>
                            <li><strong>Alerts</strong> — Notifications for this project</li>
                            <li><strong>AI</strong> — Brief, worklist, analysis history</li>
                        </ul>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpG">G — Tasks & stages</button>
                </h2>
                <section id="helpG" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p><strong>Tasks</strong> — Mark done, set blockers, assign owners. Progress rolls up to the project.</p>
                        <p class="mb-0"><strong>Stages</strong> — Update status and % per phase; clear blockers before marking Complete. Use <a href="{{ route('stages.index') }}">Stages</a> menu for a cross-project view.</p>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpH">H — Budget, expenses & risks</button>
                </h2>
                <section id="helpH" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p>Record expenses under <a href="{{ route('expenses.index') }}">Budget</a>. Actuals feed utilization and AI costing.</p>
                        <p>Risks with <span class="badge text-bg-primary" style="font-size:.65rem">AI</span> were suggested by analysis — edit or <strong>Resolve</strong> when handled.</p>
                        <p class="mb-0">Open <a href="{{ route('risks.index') }}">Risks & Issues</a> for the full register.</p>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpI">I — AI analysis & priorities</button>
                </h2>
                <section id="helpI" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <ul class="mb-0">
                            <li>Rankings come from the latest <strong>portfolio-wide</strong> analysis run.</li>
                            <li><strong>Auto analysis</strong> (Settings) re-runs after you edit tasks, risks, stages, or budget.</li>
                            <li>Priority <strong>weights</strong> in Settings affect baseline scoring (must total 100%).</li>
                            <li>See <a href="{{ route('ai.insights') }}">AI Insights</a> for charts and full table.</li>
                        </ul>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpJ">J — Chat assistant</button>
                </h2>
                <section id="helpJ" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p>Blue chat button: portfolio questions on any page; on a <strong>project page</strong>, answers are limited to that project only.</p>
                        <p class="mb-0 font-monospace" style="font-size:.8rem">Try: “Which project is priority #1?” · “Open blockers?” · “Budget vs plan?”</p>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpK">K — Notifications & reports</button>
                </h2>
                <section id="helpK" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        <p><strong>Bell</strong> — All notifications. Project <strong>Alerts</strong> tab — this project only.</p>
                        <p class="mb-0"><strong>Reports</strong> hub — Standard reports; each project also has <strong>Project report</strong> (print/CSV).</p>
                    </section>
                </section>
            </section>

            <section class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpL">L — Administrators</button>
                </h2>
                <section id="helpL" class="accordion-collapse collapse" data-bs-parent="#pmoHelpAccordion">
                    <section class="accordion-body small text-muted">
                        @if(auth()->user()->isAdministrator() || auth()->user()->canManageSettings())
                        <p><a href="{{ route('settings.index') }}">Settings</a> — General, AI model, auto-analysis, priority weights, users, roles.</p>
                        <ul class="mb-0">
                            <li><strong>Test Connection</strong> — active provider (Groq, or OpenAI gpt-4o)</li>
                            <li><strong>Clear AI cooldown cache</strong> — If users see stale rate-limit toasts</li>
                            <li>API key lives in server <code>.env</code> only</li>
                        </ul>
                        @else
                        <p class="mb-0">Contact your administrator for Settings, users, and API configuration.</p>
                        @endif
                    </section>
                </section>
            </section>

        </section>
    </section>

    <section class="col-lg-4">
        <section class="pmo-card p-4 mb-3">
            <h2 class="h6 fw-bold"><i class="bi bi-signpost-split text-primary me-2"></i>Typical day (5 steps)</h2>
            <section class="pmo-help-flow">
                @foreach([
                    ['Home — check priority #1', 'Open the top project if action is needed.'],
                    ['Tasks & stages — update delivery', 'Mark done, fix blockers, update phase %.'],
                    ['Risks — resolve or mitigate', 'Especially AI-tagged items.'],
                    ['Run AI when needed', 'Home → Run AI Analysis after big changes.'],
                    ['Chat — ask follow-ups', 'Portfolio or project-scoped assistant.'],
                ] as $i => $step)
                <section class="pmo-help-step">
                    <span class="pmo-help-step__n">{{ $i + 1 }}</span>
                    <section>
                        <strong>{{ $step[0] }}</strong>
                        <p class="small text-muted mb-0">{{ $step[1] }}</p>
                    </section>
                </section>
                @endforeach
            </section>
        </section>

        <section class="pmo-card p-4 mb-3 bg-light border-0">
            <h2 class="h6 fw-bold">Full written guide</h2>
            <p class="small text-muted mb-2">Developers and trainers can share the complete A–Z document:</p>
            <p class="small mb-3"><code>docs/USER-GUIDE.md</code> in the project folder (same content as this help, with more detail).</p>
            <button type="button" class="btn btn-outline-primary btn-sm w-100" id="pmoResetQuickStart">Show quick start on Home again</button>
        </section>

        <section class="pmo-card p-4">
            <h2 class="h6 fw-bold">Roles (summary)</h2>
            <ul class="small text-muted mb-0">
                <li><strong>Administrator</strong> — Everything + Settings</li>
                <li><strong>Project Manager</strong> — Delivery, budget, AI run</li>
                <li><strong>Team member</strong> — Assigned projects & tasks</li>
            </ul>
        </section>
    </section>
</section>
@endsection