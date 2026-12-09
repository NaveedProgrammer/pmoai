@php
    $statusLabel = $status ?? (isset($project) ? ($project->status ?? '—') : '—');
    $statusClass = match ($statusLabel) {
        'In Progress' => 'badge-status-in-progress',
        'Not Started' => 'badge-status-not-started',
        'On Hold' => 'badge-status-on-hold',
        'Blocked' => 'badge-status-blocked',
        'Completed' => 'badge-status-completed',
        'Cancelled' => 'badge-status-cancelled',
        default => 'badge-health-default',
    };
@endphp
<span class="pmo-badge {{ $statusClass }}">{{ $statusLabel }}</span>