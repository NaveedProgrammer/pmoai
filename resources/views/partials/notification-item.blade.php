@php
    $compact = $compact ?? false;
    $inDropdown = $inDropdown ?? false;
    $sev = $notification->severity;
    $sevClass = match ($sev) {
        'Critical', 'High' => 'pmo-sev pmo-sev--high',
        'Medium' => 'pmo-sev pmo-sev--medium',
        default => 'pmo-sev pmo-sev--low',
    };
@endphp
<article class="pmo-notify-item @if(!$notification->is_read) is-unread @endif @if($compact) pmo-notify-item--compact @endif">
    <header class="pmo-notify-item__head">
        <h6 class="pmo-notify-item__title">{{ $notification->title }}</h6>
        <span class="{{ $sevClass }}">{{ $sev }}</span>
    </header>
    <p class="pmo-notify-item__message @if($inDropdown) is-clamped @endif">{!! nl2br(e($notification->message)) !!}</p>
    <p class="pmo-notify-item__meta">
        {{ $notification->project?->name ?? 'General' }}
        @if($notification->current_stage)<span>·</span> {{ $notification->current_stage }}@endif
        <span>·</span> {{ $notification->created_at->diffForHumans() }}
    </p>
    @if($notification->recommended_action)
        <p class="pmo-notify-item__action @if($inDropdown) is-clamped @endif"><em>{{ $notification->recommended_action }}</em></p>
    @endif
    <footer class="pmo-notify-item__foot">
        @if($notification->project_id)
            <a class="@if($inDropdown) pmo-notify-link @else btn btn-sm btn-outline-primary @endif" href="{{ route('projects.show', $notification->project_id) }}">View project</a>
        @endif
        @if(!$compact && !$notification->is_read)
            <form class="d-inline" method="post" action="{{ route('notifications.read', $notification) }}">@csrf
                @if(!empty($returnTab))
                    <input type="hidden" name="return_tab" value="{{ $returnTab }}" class="js-project-return-tab">
                @endif
                <button type="submit" class="btn btn-sm btn-link py-0">Mark read</button>
            </form>
        @endif
    </footer>
</article>