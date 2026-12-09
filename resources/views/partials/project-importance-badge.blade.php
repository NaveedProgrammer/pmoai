@php
    $importanceLabel = $importance ?? (isset($project) ? ($project->business_importance ?? '—') : '—');
    $importanceClass = match ($importanceLabel) {
        'Low' => 'badge-importance-low',
        'Medium' => 'badge-importance-medium',
        'High' => 'badge-importance-high',
        'Critical' => 'badge-importance-critical',
        default => 'badge-health-default',
    };
@endphp
<span class="pmo-badge {{ $importanceClass }}">{{ $importanceLabel }}</span>
