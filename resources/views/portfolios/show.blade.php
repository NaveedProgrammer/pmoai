@extends('layouts.app')
@section('title',$portfolio->name)
@section('content')
@php
    $first = $rankings->first();
    $firstProject = $first?->project;
    if (! $firstProject && $analysis?->top_priority_project_id) {
        $firstProject = $portfolio->projects->firstWhere('id', $analysis->top_priority_project_id);
    }
    $rankedIds = $rankings->pluck('project_id');
@endphp
<div class="pmo-portfolio-show">
    <div class="d-flex justify-content-between align-items-end mb-3 flex-wrap gap-3">
        <div>
            <p class="pmo-portfolio-eyebrow mb-1">Portfolio</p>
            <h2 class="h3 fw-bold mb-1">{{ $portfolio->name }}</h2>
            <div class="text-muted small">{{ $portfolio->portfolio_code }}</div>
        </div>
        <form method="post" action="{{ route('portfolios.analyze', $portfolio) }}">@csrf
            <button class="btn btn-primary" type="submit"><i class="bi bi-stars me-1"></i>Analyze portfolio</button>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Projects</div><div class="value">{{ $stats['total'] }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Active</div><div class="value">{{ $stats['active'] }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Completed</div><div class="value">{{ $stats['completed'] }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Delayed</div><div class="value text-danger">{{ $stats['delayed'] }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Critical / at risk</div><div class="value">{{ $stats['critical'] }}</div></div></div>
        <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Avg progress</div><div class="value">{{ $stats['avg_progress'] }}%</div></div></div>
    </div>

    @if($analysis || $first)
        <section class="pmo-complete-first mb-4">
            <p class="pmo-portfolio-eyebrow mb-2">Complete first</p>
            @if($firstProject)
                <h3 class="h4 fw-bold mb-1">{{ $firstProject->name }}</h3>
                <p class="pmo-complete-first__meta small mb-3">{{ $firstProject->project_code }} @if($first) · priority #{{ $first->priority_rank }}@endif</p>
            @else
                <h3 class="h5 fw-bold mb-2">Portfolio analysis</h3>
            @endif
            <p class="pmo-complete-first__copy mb-3">{{ $first->priority_reason ?? $analysis?->executive_summary ?? 'Run Analyze portfolio to decide which project to finish first.' }}</p>
            @if($analysis?->executive_summary && $first?->priority_reason && $analysis->executive_summary !== $first->priority_reason)
                <p class="pmo-complete-first__meta small mb-3">{{ $analysis->executive_summary }}</p>
            @endif
            <div class="d-flex flex-wrap gap-2 align-items-center">
                @if($first)
                    @include('partials.project-health-badge', ['health' => $first->project_health])
                    <span class="pmo-badge badge-health-default">Risk {{ $first->risk_level }}</span>
                @elseif($analysis)
                    <span class="pmo-badge badge-health-default">{{ $analysis->portfolio_health }}</span>
                @endif
                @if($firstProject)
                    <a class="btn btn-sm btn-primary" href="{{ route('projects.show', $firstProject) }}">Open project</a>
                @endif
            </div>
        </section>

        @if($rankings->isNotEmpty())
            <h3 class="h6 fw-bold mb-3">Project analysis</h3>
            @foreach($rankings as $row)
                @php
                    $temporal = $row->temporal_insights ?? [];
                    $actions = is_array($row->recommended_actions) ? $row->recommended_actions : [];
                @endphp
                <article class="pmo-card p-3 mb-3 @if($loop->first) border-primary @endif">
                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                        <div>
                            <p class="small text-muted mb-1">@if($loop->first) Finish this first · @endif #{{ $row->priority_rank }} · {{ $row->project?->project_code }}</p>
                            <h4 class="h6 fw-bold mb-0">{{ $row->project?->name ?? 'Project' }}</h4>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            @include('partials.project-health-badge', ['health' => $row->project_health])
                            <span class="pmo-badge badge-health-default">{{ $row->risk_level }}</span>
                            @if($row->project)
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('projects.show', [$row->project, 'tab' => 'ai']) }}">Open</a>
                            @endif
                        </div>
                    </div>
                    @if($row->priority_reason)
                        <p class="mb-3"><strong>Why this rank:</strong> {{ $row->priority_reason }}</p>
                    @endif
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <section class="pmo-card p-3 h-100 border-start border-4 border-secondary">
                                <h6 class="fw-semibold small text-uppercase text-muted">Past</h6>
                                <p class="small mb-0">{{ $temporal['past'] ?: 'No earlier snapshot for this run.' }}</p>
                            </section>
                        </div>
                        <div class="col-md-4">
                            <section class="pmo-card p-3 h-100 border-start border-4 border-primary">
                                <h6 class="fw-semibold small text-uppercase text-muted">Current</h6>
                                <p class="small mb-0">{{ $temporal['current'] ?: ($row->analysis ?: 'No current narrative yet.') }}</p>
                            </section>
                        </div>
                        <div class="col-md-4">
                            <section class="pmo-card p-3 h-100 border-start border-4 border-success">
                                <h6 class="fw-semibold small text-uppercase text-muted">Future outlook</h6>
                                <p class="small mb-0">{{ $temporal['future'] ?: 'Run Analyze portfolio again for an outlook.' }}</p>
                            </section>
                        </div>
                    </div>
                    <div class="row g-3 small">
                        @if($row->stage_analysis)<div class="col-md-6"><strong>Stage.</strong> {{ $row->stage_analysis }}</div>@endif
                        @if($row->costing_analysis)<div class="col-md-6"><strong>Cost.</strong> {{ $row->costing_analysis }}</div>@endif
                        @if($row->resource_analysis)<div class="col-md-6"><strong>Resources.</strong> {{ $row->resource_analysis }}</div>@endif
                        @if($row->dependency_analysis)<div class="col-md-6"><strong>Dependencies.</strong> {{ $row->dependency_analysis }}</div>@endif
                    </div>
                    @if($actions !== [])
                        <p class="small fw-semibold mt-3 mb-1">Recommended actions</p>
                        <ul class="small mb-0">
                            @foreach($actions as $action)
                                <li>{{ $action }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        @endif
    @else
        <div class="pmo-card p-4 mb-4">
            <h3 class="h6 fw-bold mb-2">No portfolio analysis yet</h3>
            <p class="text-muted mb-0">Click <strong>Analyze portfolio</strong>. The AI reviews every active project and tells you which one to complete first, why, and the past, current, and future detail for each.</p>
        </div>
    @endif

    <div class="pmo-card mb-3">
        <div class="card-header p-3">All projects</div>
        <div class="table-responsive">
            <table class="table table-compact mb-0">
                <thead><tr><th>#</th><th>Project</th><th>Progress</th><th>Health</th><th>Stage</th><th></th></tr></thead>
                <tbody>
                @foreach($rankings as $row)
                    <tr>
                        <td class="fw-bold">{{ $row->priority_rank }}</td>
                        <td>{{ $row->project?->name }} <span class="text-muted small">{{ $row->project?->project_code }}</span></td>
                        <td>{{ number_format($row->project?->progress ?? 0, 0) }}%</td>
                        <td>@include('partials.project-health-badge', ['health' => $row->project_health])</td>
                        <td class="small">{{ $row->project?->current_stage }}</td>
                        <td>@if($row->project)<a class="btn btn-sm btn-outline-primary" href="{{ route('projects.show', $row->project) }}">Open</a>@endif</td>
                    </tr>
                @endforeach
                @foreach($portfolio->projects->whereNotIn('id', $rankedIds) as $p)
                    <tr>
                        <td>—</td>
                        <td>{{ $p->name }} <span class="text-muted small">{{ $p->project_code }}</span></td>
                        <td>{{ number_format($p->progress, 0) }}%</td>
                        <td>@include('partials.project-health-badge', ['project' => $p])</td>
                        <td class="small">{{ $p->current_stage }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('projects.show', $p) }}">Open</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
