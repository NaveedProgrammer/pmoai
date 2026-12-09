@php
    $healthLabel = $health ?? (isset($project) ? $project->effectiveHealth() : 'Insufficient Data');
    $healthClass = match ($healthLabel) {
        'Critical', 'At Risk' => 'badge-health-critical',
        'On Track' => 'badge-health-on-track',
        'Needs Attention', 'Delayed' => 'badge-health-needs-attention',
        default => 'badge-health-default',
    };
@endphp
<span class="pmo-badge {{ $healthClass }}">{{ $healthLabel }}</span>