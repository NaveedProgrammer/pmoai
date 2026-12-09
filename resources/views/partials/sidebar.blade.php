@php
    $user = auth()->user();
    $isAdmin = $user->isAdministrator();
    $isPm = $user->isProjectManager();
    $link = fn($route) => request()->routeIs($route) ? 'active' : '';
@endphp
<aside class="pmo-sidebar" id="pmoSidebar">
    <section class="brand">
        <a href="{{ route('dashboard') }}" class="pmo-sidebar-logo d-block w-100" title="PMO AI — Home">
            @include('partials.brand-logo', ['logoClass' => 'pmo-brand-img--sidebar'])
        </a>
    </section>
    <nav class="pmo-nav">
        <a href="{{ route('dashboard') }}" class="{{ $link('dashboard') }}" title="Dashboard, priorities, and AI brief"><i class="bi bi-grid-1x2"></i> Home</a>
        <a href="{{ route('projects.index') }}" class="{{ $link('projects.*') }}" title="Create and open projects"><i class="bi bi-kanban"></i> Projects</a>
        <a href="{{ route('tasks.index') }}" class="{{ request()->routeIs('tasks.*') ? 'active' : '' }}" title="All tasks and My tasks"><i class="bi bi-check2-circle"></i> Tasks</a>
        @if($isAdmin || $isPm)
            <a href="{{ route('expenses.index') }}" class="{{ $link('expenses.*') }}"><i class="bi bi-pie-chart"></i> Budget</a>
        @endif
        <a href="{{ route('risks.index') }}" class="{{ $link('risks.*') }}" title="Risks, issues, and AI suggestions"><i class="bi bi-shield-exclamation"></i> Risks</a>
        <a href="{{ route('ai.insights') }}" class="{{ $link('ai.insights') }}" title="Portfolio rankings and AI recommendations"><i class="bi bi-stars"></i> AI Insights</a>
        <a href="{{ route('help.index') }}" class="{{ $link('help.*') }}" title="How to use PMO AI"><i class="bi bi-question-circle"></i> Help</a>

        <div class="nav-section-label">More</div>
        <a href="{{ route('portfolios.index') }}" class="{{ $link('portfolios.*') }} small-nav"><i class="bi bi-layers"></i> Portfolios</a>
        <a href="{{ route('reports.index') }}" class="{{ $link('reports.*') }} small-nav"><i class="bi bi-bar-chart-line"></i> Reports</a>
        @if($isAdmin)
            <a href="{{ route('settings.index') }}" class="{{ $link('settings.*') }} small-nav"><i class="bi bi-gear"></i> Settings</a>
        @endif
    </nav>
</aside>