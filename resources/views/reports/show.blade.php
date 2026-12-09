@extends('layouts.app')
@section('title',$title)
@section('topbar-title','Reports')
@section('content')
@include('partials.page-header', [
    'title' => $title,
    'subtitle' => 'Charts and exportable data',
    'actions' => '<a class="btn btn-light border btn-sm" href="?'.http_build_query(request()->except('export')).'&export=csv">CSV</a><button class="btn btn-light border btn-sm" type="button" onclick="window.print()">Print</button>',
])
<form class="row g-2 mb-3" method="get">
    <section class="col-md-4"><select class="form-select form-select-sm" name="portfolio_id"><option value="">All portfolios</option>@foreach($portfolios as $p)<option value="{{ $p->id }}" @selected(request('portfolio_id')==$p->id)>{{ $p->name }}</option>@endforeach</select></section>
    <section class="col-md-2"><button class="btn btn-primary btn-sm w-100">Apply</button></section>
</form>

@if(!empty($chart) && !empty($chart['series']))
<section class="pmo-chart-card p-4 mb-3">
    <p class="pmo-section-eyebrow mb-1">Visualization</p>
    <h2 class="h6 fw-bold mb-3">{{ $title }}</h2>
    <div id="{{ $chart['id'] ?? 'reportChart' }}" style="min-height:300px"></div>
</section>
@endif

<section class="pmo-card p-3 overflow-hidden">
@if($rows instanceof \Illuminate\Support\Collection && $rows->isNotEmpty() && is_array($rows->first()))
<table class="table table-compact table-hover mb-0"><thead><tr>@foreach(array_keys($rows->first()) as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
@foreach($rows as $row)<tr>@foreach($row as $v)<td>{{ is_scalar($v)?$v:json_encode($v) }}</td>@endforeach</tr>@endforeach
</tbody></table>
@elseif($rows instanceof \Illuminate\Support\Collection && $rows->isNotEmpty() && $rows->first() instanceof \App\Models\Project)
<table class="table table-compact table-hover mb-0">
<thead><tr><th>Code</th><th>Name</th><th>Progress</th><th>Health</th><th>Status</th></tr></thead>
<tbody>
@foreach($rows as $p)
<tr><td>{{ $p->project_code }}</td><td>{{ $p->name }}</td><td>{{ $p->progress }}%</td><td>{{ $p->project_health }}</td><td>{{ $p->status }}</td></tr>
@endforeach
</tbody></table>
@elseif($rows instanceof \Illuminate\Support\Collection && $rows->isNotEmpty() && $rows->first() instanceof \App\Models\ProjectRisk)
<table class="table table-compact table-hover mb-0">
<thead><tr><th>Code</th><th>Project</th><th>Title</th><th>Severity</th><th>Status</th></tr></thead>
<tbody>
@foreach($rows as $r)
<tr><td>{{ $r->risk_code }}</td><td>{{ $r->project?->project_code }}</td><td>{{ $r->title }}</td><td>{{ $r->severity }}</td><td>{{ $r->status }}</td></tr>
@endforeach
</tbody></table>
@elseif($rows instanceof \Illuminate\Support\Collection && $rows->isNotEmpty() && $rows->first() instanceof \App\Models\AiProjectAnalysis)
<table class="table table-compact table-hover mb-0">
<thead><tr><th>Rank</th><th>Project</th><th>Score</th><th>Health</th><th>Risk</th></tr></thead>
<tbody>
@foreach($rows as $r)
<tr><td>{{ $r->priority_rank }}</td><td>{{ $r->project?->name }}</td><td>{{ $r->priority_score }}</td><td>{{ $r->project_health }}</td><td>{{ $r->risk_level }}</td></tr>
@endforeach
</tbody></table>
@elseif($rows instanceof \Illuminate\Support\Collection && $rows->isNotEmpty() && $rows->first() instanceof \App\Models\ResourceAllocation)
<table class="table table-compact table-hover mb-0 align-middle">
<thead>
<tr>
    <th>Team member</th>
    <th>Role</th>
    <th>Skills</th>
    <th>Project</th>
    <th class="text-end">Hours / week</th>
    <th>Allocation period</th>
</tr>
</thead>
<tbody>
@foreach($rows as $allocation)
<tr>
    <td class="fw-semibold">{{ $allocation->resource?->employee_name ?? '—' }}</td>
    <td class="small">{{ $allocation->resource?->designation ?? '—' }}</td>
    <td class="small text-muted" title="{{ $allocation->resource?->skills }}">{{ \Illuminate\Support\Str::limit($allocation->resource?->skills ?? '—', 48) }}</td>
    <td>
        @if($allocation->project)
            <a href="{{ route('projects.show', $allocation->project) }}" class="text-decoration-none fw-semibold">{{ $allocation->project->project_code }}</a>
            <span class="text-muted small d-block">{{ $allocation->project->name }}</span>
        @else
            —
        @endif
    </td>
    <td class="text-end">{{ number_format((float) $allocation->allocated_hours_per_week, 1) }}</td>
    <td class="small text-muted">
        @if($allocation->start_date)
            {{ $allocation->start_date->format('M j, Y') }}
            @if($allocation->end_date)
                – {{ $allocation->end_date->format('M j, Y') }}
            @else
                <span class="text-success">· ongoing</span>
            @endif
        @else
            —
        @endif
    </td>
</tr>
@endforeach
</tbody>
</table>
@elseif($rows instanceof \Illuminate\Support\Collection && $rows->isNotEmpty())
<table class="table table-compact table-hover mb-0">
<thead><tr><th>Details</th></tr></thead>
<tbody>@foreach($rows as $row)<tr><td class="small">{{ json_encode($row) }}</td></tr>@endforeach</tbody>
</table>
@else
<p class="text-muted mb-0">No report data for this filter.</p>
@endif
</section>
@endsection

@push('scripts')
@if(!empty($chart) && !empty($chart['series']))
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cfg = @json($chart);
    const el = document.querySelector('#' + cfg.id);
    if (!el) return;
    const base = { chart: { fontFamily: 'Inter, sans-serif', toolbar: { show: false } } };
    if (cfg.type === 'donut' || cfg.type === 'pie') {
        new ApexCharts(el, {
            ...base,
            chart: { ...base.chart, type: cfg.type, height: 300 },
            series: cfg.series,
            labels: cfg.labels,
            legend: { position: 'bottom' }
        }).render();
    } else {
        new ApexCharts(el, {
            ...base,
            chart: { ...base.chart, type: 'bar', height: 300 },
            series: cfg.series,
            xaxis: { categories: cfg.categories },
            colors: ['#2563EB', '#93C5FD', '#10B981'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
            dataLabels: { enabled: false }
        }).render();
    }
});
</script>
@endif
@endpush