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
        <div class="nav-section-label">Work</div>
        <a href="{{ route('dashboard') }}" class="{{ $link('dashboard') }}"><i class="bi bi-grid-1x2"></i> Home</a>
        <a href="{{ route('projects.index') }}" class="{{ $link('projects.*') }}"><i class="bi bi-kanban"></i> Projects</a>
        <a href="{{ route('tasks.index') }}" class="{{ request()->routeIs('tasks.*') ? 'active' : '' }}"><i class="bi bi-check2-circle"></i> Tasks</a>
        <a href="{{ route('risks.index') }}" class="{{ $link('risks.*') }}"><i class="bi bi-shield-exclamation"></i> Risks</a>

        <div class="nav-section-label">Plan</div>
        <a href="{{ route('portfolios.index') }}" class="{{ $link('portfolios.*') }}"><i class="bi bi-layers"></i> Portfolios</a>
        @if($isAdmin || $isPm)
            <a href="{{ route('expenses.index') }}" class="{{ $link('expenses.*') }}"><i class="bi bi-pie-chart"></i> Budget</a>
        @endif
        <a href="{{ route('reports.index') }}" class="{{ $link('reports.*') }}"><i class="bi bi-bar-chart-line"></i> Reports</a>
        <a href="{{ route('ai.insights') }}" class="{{ $link('ai.insights') }}"><i class="bi bi-stars"></i> AI Insights</a>

        <div class="nav-section-label">Account</div>
        <a href="{{ route('help.index') }}" class="{{ $link('help.*') }}"><i class="bi bi-question-circle"></i> Help</a>
        @if($isAdmin)
            <a href="{{ route('settings.index') }}" class="{{ $link('settings.*') }}"><i class="bi bi-gear"></i> Settings</a>
        @endif
    </nav>
</aside>