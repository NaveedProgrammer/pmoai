<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PMO AI — Intelligent Project Management</title>
    <meta name="description" content="PMO AI helps you prioritize projects, forecast risk, monitor budgets, and act on AI-backed recommendations from live portfolio data.">
    @include('partials.brand-favicon')
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/pmo.css') }}?v=20251214" rel="stylesheet">
</head>
<body class="pmo-app pmo-landing">
<header class="landing-nav">
    <div class="container landing-nav__inner">
        <a class="landing-nav__brand" href="{{ url('/') }}" aria-label="PMO AI home">
            @include('partials.brand-logo', ['logoVariant' => 'light', 'logoClass' => 'landing-nav__logo'])
        </a>
        <nav class="landing-nav__menu d-none d-lg-flex" aria-label="Page sections">
            <a href="#features">Features</a>
            <a href="#how-it-works">How it works</a>
            <a href="#ai-priority">AI prioritization</a>
            <a href="#reports">Reports</a>
        </nav>
        <nav class="landing-nav__actions" aria-label="Landing navigation">
            <a class="landing-nav__link d-none d-sm-inline" href="{{ route('login') }}">Sign in</a>
            <a class="btn btn-primary landing-nav__cta" href="{{ route('login') }}">Open dashboard</a>
        </nav>
    </div>
</header>

<section class="landing-hero-pro" id="top">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="landing-eyebrow"><i class="bi bi-stars"></i> Predictive PMO · Decision support</span>
                <h1 class="landing-headline">Forecast risk. Prioritize work. Decide with confidence.</h1>
                <p class="landing-lead">PMO AI connects your live portfolio data to intelligent analysis—ranking projects, surfacing budget pressure, and recommending leadership actions before issues escalate.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('login') }}" class="btn btn-primary btn-lg px-4 shadow">Get started</a>
                    <a href="#how-it-works" class="btn btn-outline-light btn-lg px-4 border-2">See how it works</a>
                </div>
                <ul class="landing-trust list-unstyled d-flex flex-wrap gap-4 mt-4 mb-0 small">
                    <li><i class="bi bi-shield-check"></i> Role-based workspace</li>
                    <li><i class="bi bi-graph-up-arrow"></i> Charts &amp; completion reports</li>
                    <li><i class="bi bi-chat-dots"></i> Portfolio AI assistant</li>
                </ul>
            </div>
            <div class="col-lg-6">
                <div class="landing-hero-visual">
                    <div class="landing-hero-logo-card" aria-hidden="true">
                        @include('partials.brand-logo', ['logoClass' => 'landing-hero-logo'])
                    </div>
                    <div class="landing-preview pmo-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="ai-pill ai-pill--glow"><i class="bi bi-stars"></i> AI insight</span>
                            <span class="small text-muted">Portfolio brief</span>
                        </div>
                        <p class="small text-muted mb-2">Executive summary updates after each analysis run.</p>
                        <div class="ai-highlight-quote mb-2">Predictive outlook highlights slip risk, spend trends, and where PM attention pays off first.</div>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="landing-mini-stat">
                                    <span class="label">Priority #1</span>
                                    <span class="value">CRM rollout</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="landing-mini-stat">
                                    <span class="label">Health</span>
                                    <span class="value text-warning">At risk</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-stats">
    <div class="container">
        <div class="row g-3 g-md-0 landing-stats__row">
            @foreach([
                ['Projects, tasks & stages', 'End-to-end delivery tracking'],
                ['Groq-powered analysis', 'Rankings & executive brief'],
                ['Budget & risk signals', 'Spend, variance & issues'],
                ['Print-ready reports', 'Portfolio & completion PDFs'],
            ] as $stat)
            <div class="col-6 col-md-3">
                <div class="landing-stat-item">
                    <p class="landing-stat-item__title mb-0">{{ $stat[0] }}</p>
                    <p class="landing-stat-item__sub mb-0">{{ $stat[1] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="landing-section py-5 bg-white border-bottom" id="questions">
    <div class="container">
        <div class="text-center mb-5 landing-section__head">
            <p class="pmo-section-eyebrow mb-2">Decision support</p>
            <h2 class="h3 fw-bold mb-2">Questions your PMO should answer every morning</h2>
            <p class="text-muted mb-0 mx-auto" style="max-width:600px">PMO AI turns project data into clear priorities—not another static report.</p>
        </div>
        <div class="row g-3">
            @foreach([
                ['Which project needs attention today?', 'See ranked priorities, health, and reasons from the latest portfolio analysis.'],
                ['Why is this project #1?', 'Transparent priority reasons tied to deadlines, budget, blockers, and dependencies.'],
                ['Where is spend outpacing progress?', 'Budget utilization and variance surfaced per project and portfolio.'],
                ['What should leadership do next?', 'Recommended actions and decisions in the dashboard brief and AI Insights.'],
                ['Who is overloaded?', 'Resource allocation views and utilization in reports.'],
                ['What slipped since last week?', 'Progress, stages, and predictive outlook after each analysis run.'],
            ] as $q)
            <div class="col-md-6 col-lg-4">
                <article class="landing-question-card h-100">
                    <i class="bi bi-patch-question landing-question-card__icon"></i>
                    <h3 class="h6 fw-bold mb-2">{{ $q[0] }}</h3>
                    <p class="small text-muted mb-0">{{ $q[1] }}</p>
                </article>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="landing-section py-5 landing-section--muted" id="features">
    <div class="container">
        <div class="text-center mb-5 landing-section__head">
            <p class="pmo-section-eyebrow mb-2">Capabilities</p>
            <h2 class="h3 fw-bold mb-0">Built for PMO leaders and delivery teams</h2>
        </div>
        <div class="row g-4">
            @foreach([
                ['bi-graph-up-arrow','Predictive outlook','Forecast delays, budget pressure, and dependency risk from live project data.'],
                ['bi-stars','Decision support','Ranked priorities and recommended actions—not static dashboards alone.'],
                ['bi-shield-exclamation','Risks & resolution','Track issues from AI suggestion through resolve and closure.'],
                ['bi-bar-chart-line','Executive reporting','Portfolio charts, CSV export, and per-project completion reports.'],
                ['bi-kanban','Projects & stages','Stages, tasks, progress, and delivery playbooks in one workspace.'],
                ['bi-people','Resources & budget','Allocations, expenses, and utilization against planned spend.'],
                ['bi-chat-dots','AI assistant','Portfolio chat on every page; project-scoped chat on project detail.'],
                ['bi-bell','Notifications','Alerts for deadlines, budget, blockers, and priority shifts.'],
            ] as $f)
            <div class="col-md-6 col-xl-3">
                <article class="landing-feature h-100">
                    <span class="kpi-icon kpi-accent-blue d-inline-flex mb-3"><i class="bi {{ $f[0] }}"></i></span>
                    <h3 class="h6 fw-bold mb-2">{{ $f[1] }}</h3>
                    <p class="text-muted small mb-0">{{ $f[2] }}</p>
                </article>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="landing-section py-5 bg-white border-bottom" id="how-it-works">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <p class="pmo-section-eyebrow mb-2">How it works</p>
                <h2 class="h3 fw-bold mb-3">From data to decisions in four steps</h2>
                <p class="text-muted">Laravel calculates metrics first; AI interprets patterns and recommends actions. You stay in control—nothing changes without your approval.</p>
                <a href="{{ route('login') }}" class="btn btn-primary mt-2">Try the live demo</a>
            </div>
            <div class="col-lg-7">
                <ol class="landing-steps list-unstyled mb-0">
                    @foreach([
                        ['Capture portfolio truth', 'Projects, stages, tasks, budgets, risks, resources, and dependencies in one system.'],
                        ['Score & structure', 'Progress, utilization, and rule-based priority scores computed in the application.'],
                        ['Analyze with AI', 'Groq-powered portfolio runs produce rankings, health, and executive summaries.'],
                        ['Act & report', 'Resolve risks, update delivery, run reports, and print completion packs for sign-off.'],
                    ] as $i => $step)
                    <li class="landing-step">
                        <span class="landing-step__num">{{ $i + 1 }}</span>
                        <div>
                            <h3 class="h6 fw-bold mb-1">{{ $step[0] }}</h3>
                            <p class="small text-muted mb-0">{{ $step[1] }}</p>
                        </div>
                    </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</section>

<section class="landing-section py-5 landing-section--dark" id="ai-priority">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <p class="landing-eyebrow mb-2">AI prioritization</p>
                <h2 class="h3 fw-bold text-white mb-3">Know what to work on first—and why</h2>
                <p class="landing-lead mb-4">Run portfolio analysis from the dashboard or let scheduled jobs refresh rankings after material changes. Each project gets health, risk level, stage insight, and recommended actions.</p>
                <ul class="landing-checklist list-unstyled mb-0">
                    @foreach([
                        'Executive summary & predictive outlook on Home',
                        'Priority table with progress, risk, and Open project',
                        'Project-level AI brief and scoped chat assistant',
                        'AI Insights page for full rankings and decisions',
                    ] as $item)
                    <li><i class="bi bi-check-circle-fill"></i> {{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="col-lg-6">
                <div class="landing-mock-panel">
                    <div class="landing-mock-panel__bar">
                        <span></span><span></span><span></span>
                        <span class="small text-white-50 ms-2">PMO AI · Dashboard</span>
                    </div>
                    <div class="p-3 p-md-4">
                        <div class="ai-insight-panel mb-3 p-3">
                            <span class="ai-pill ai-pill--glow mb-2"><i class="bi bi-stars"></i> AI portfolio brief</span>
                            <p class="small mb-2 text-dark">Focus on FieldPro Mobile while CRM spend is reviewed…</p>
                            <div class="ai-highlight-quote small mb-0">Predictive outlook: delivery risk rises if integration blockers persist past sprint 12.</div>
                        </div>
                        <div class="landing-mock-table">
                            <div class="row small fw-semibold text-muted border-bottom pb-2 mb-2">
                                <div class="col-1">#</div>
                                <div class="col-5">Project</div>
                                <div class="col-3">Risk</div>
                                <div class="col-3">Progress</div>
                            </div>
                            @foreach([['1','CRM Implementation','High','45%'],['2','FieldPro Mobile','Medium','62%'],['3','ERP Bridge','Low','30%']] as $row)
                            <div class="row small py-2 border-bottom landing-mock-table__row">
                                <div class="col-1 fw-bold text-primary">{{ $row[0] }}</div>
                                <div class="col-5">{{ $row[1] }}</div>
                                <div class="col-3">{{ $row[2] }}</div>
                                <div class="col-3">{{ $row[3] }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-section py-5 bg-white border-bottom">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <p class="pmo-section-eyebrow mb-2">Budget &amp; risk</p>
                <h2 class="h3 fw-bold mb-3">Catch overspend and issues before steering committee</h2>
                <p class="text-muted">Track estimated vs actual spend, open risks by severity, and blocked stages. Deterministic alerts work even when AI is unavailable; analysis adds narrative and recommendations.</p>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <article class="landing-metric-card">
                            <span class="landing-metric-card__label">Budget used</span>
                            <span class="landing-metric-card__value">78%</span>
                            <span class="landing-metric-card__hint text-warning">Review CRM variances</span>
                        </article>
                    </div>
                    <div class="col-sm-6">
                        <article class="landing-metric-card">
                            <span class="landing-metric-card__label">Open risks</span>
                            <span class="landing-metric-card__value">12</span>
                            <span class="landing-metric-card__hint">3 Critical / High</span>
                        </article>
                    </div>
                    <div class="col-sm-6">
                        <article class="landing-metric-card">
                            <span class="landing-metric-card__label">Blocked stages</span>
                            <span class="landing-metric-card__value">2</span>
                            <span class="landing-metric-card__hint">Execution &amp; test</span>
                        </article>
                    </div>
                    <div class="col-sm-6">
                        <article class="landing-metric-card">
                            <span class="landing-metric-card__label">Need attention</span>
                            <span class="landing-metric-card__value">4</span>
                            <span class="landing-metric-card__hint">Health or AI flag</span>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="landing-section py-5 landing-section--muted" id="reports">
    <div class="container">
        <div class="text-center mb-5 landing-section__head">
            <p class="pmo-section-eyebrow mb-2">Reporting</p>
            <h2 class="h3 fw-bold mb-2">Charts, CSV, and completion packs</h2>
            <p class="text-muted mb-0 mx-auto" style="max-width:560px">Portfolio reports for leadership; multi-chart completion reports per project with print and export.</p>
        </div>
        <div class="row g-3">
            @foreach([
                ['Project performance', 'Progress bars by project code'],
                ['Budget utilization', 'Planned vs actual comparison'],
                ['Risks & issues', 'Severity mix and register'],
                ['Resource allocation', 'Hours per week by person'],
                ['AI priority rankings', 'Latest model-driven scores'],
                ['Completion report', 'Stages, budget, risks, expenses—print ready'],
            ] as $r)
            <div class="col-md-6 col-lg-4">
                <article class="landing-report-card h-100">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <h3 class="h6 fw-bold mb-1">{{ $r[0] }}</h3>
                    <p class="small text-muted mb-0">{{ $r[1] }}</p>
                </article>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="landing-section py-5 bg-white border-bottom" id="faq">
    <div class="container" style="max-width:800px">
        <div class="text-center mb-4">
            <p class="pmo-section-eyebrow mb-2">FAQ</p>
            <h2 class="h3 fw-bold mb-0">Common questions</h2>
        </div>
        <div class="accordion landing-faq" id="landingFaq">
            @foreach([
                ['Does AI change my projects automatically?', 'No. AI only recommends. Tasks, budgets, assignments, and statuses change when authorized users update them.'],
                ['What do I need for AI features?', 'Add a Groq API key in .env and run AI analysis from the dashboard. Without a key, the rest of the PMO workspace still works.'],
                ['Can team members see everything?', 'Access is role-based and project-scoped. Administrators and PMs see more; team members see assigned work.'],
                ['Is there a demo?', 'Yes—seed demo data locally and sign in with the administrator account from the README.'],
            ] as $i => $faq)
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button {{ $i > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}">{{ $faq[0] }}</button>
                </h3>
                <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i === 0 ? 'show' : '' }}" data-bs-parent="#landingFaq">
                    <div class="accordion-body small text-muted">{{ $faq[1] }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="landing-cta py-5">
    <div class="container text-center" style="max-width:640px">
        <h2 class="h3 fw-bold mb-2">Ready to run your PMO smarter?</h2>
        <p class="text-muted mb-4">Sign in to your workspace or ask your administrator for access.</p>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a href="{{ route('login') }}" class="btn btn-primary btn-lg px-5">Open PMO AI</a>
            <a href="#features" class="btn btn-outline-primary btn-lg px-4">Explore features</a>
        </div>
    </div>
</section>

<footer class="landing-footer">
    <div class="container py-4">
        <div class="row align-items-center g-3">
            <div class="col-md-6 text-center text-md-start">
                @include('partials.brand-logo', ['logoVariant' => 'light', 'logoClass' => 'landing-footer__logo'])
            </div>
            <div class="col-md-6 text-center text-md-end">
                <p class="small text-muted mb-1">© {{ date('Y') }} PMO AI · Intelligent Project Management</p>
                <a href="{{ route('login') }}" class="small fw-semibold text-primary text-decoration-none">Sign in</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>