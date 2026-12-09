@php
    $initials = collect(explode(' ', auth()->user()->name))->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('');
@endphp
<header class="pmo-topbar">
    <section class="d-flex align-items-center gap-3">
        <button class="pmo-icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Menu"><i class="bi bi-list"></i></button>
        <a href="{{ route('dashboard') }}" class="d-md-none" title="PMO AI">
            @include('partials.brand-logo', ['logoClass' => 'pmo-brand-img--topbar-compact'])
        </a>
        <span class="pmo-topbar-title d-none d-md-inline">@yield('topbar-title', $pmoCompanyName ?? 'PMO AI')</span>
    </section>
    <section class="d-flex align-items-center gap-2 pmo-topbar-actions">
        <a href="{{ route('help.index') }}" class="pmo-icon-btn d-none d-sm-inline-flex" title="Help — how to use PMO AI" aria-label="Help"><i class="bi bi-question-circle"></i></a>
        <button type="button" class="pmo-icon-btn d-none d-sm-inline-flex pmo-assistant-chat-open" title="Open PMO AI chat" aria-label="Open chat"><i class="bi bi-chat-dots-fill"></i></button>
        <div class="dropdown pmo-notify-dropdown-wrap">
            <button type="button" class="pmo-icon-btn position-relative" id="pmoNotifyToggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" data-bs-offset="0,10" aria-expanded="false" aria-label="Notifications">
                <i class="bi bi-bell"></i>
                @if(($unreadNotifications ?? 0) > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger pmo-notify-badge">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end pmo-notify-dropdown" aria-labelledby="pmoNotifyToggle">
                <header class="pmo-notify-dropdown__head">
                    <span class="fw-semibold">Notifications</span>
                    @if(($unreadNotifications ?? 0) > 0)
                        <span class="badge rounded-pill bg-danger">{{ $unreadNotifications }}</span>
                    @endif
                </header>
                <section class="pmo-notify-dropdown__body">
                    @forelse($recentNotifications ?? [] as $n)
                        @include('partials.notification-item', ['notification' => $n, 'compact' => true, 'inDropdown' => true])
                    @empty
                        <p class="pmo-notify-empty">No notifications yet.</p>
                    @endforelse
                </section>
                <footer class="pmo-notify-dropdown__foot">
                    <a class="btn btn-primary btn-sm w-100" href="{{ route('notifications.index') }}">View all notifications</a>
                </footer>
            </div>
        </div>
        <div class="dropdown">
            <button class="pmo-user-chip btn border-0 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                <span class="pmo-user-avatar">{{ $initials ?: 'U' }}</span>
                <span class="small fw-semibold text-dark d-none d-md-inline">{{ auth()->user()->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius:10px">
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                <li><a class="dropdown-item" href="{{ route('password.change') }}"><i class="bi bi-key me-2"></i>Password</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="post" action="{{ route('logout') }}">@csrf
                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </section>
</header>