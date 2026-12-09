@extends('layouts.app')
@section('title',$portfolio->name)
@section('content')
<div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
  <div><h2 class="h4 fw-bold mb-0">{{ $portfolio->name }}</h2><div class="text-muted small">{{ $portfolio->portfolio_code }}</div></div>
  <form method="post" action="{{ route('portfolios.analyze',$portfolio) }}">@csrf<button class="btn btn-primary" type="submit"><i class="bi bi-stars me-1"></i>Analyze Portfolio</button></form>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Projects</div><div class="value">{{ $stats['total'] }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Active</div><div class="value">{{ $stats['active'] }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Completed</div><div class="value">{{ $stats['completed'] }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Delayed</div><div class="value text-danger">{{ $stats['delayed'] }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Critical / at risk</div><div class="value">{{ $stats['critical'] }}</div></div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="kpi-card"><div class="label">Avg progress</div><div class="value">{{ $stats['avg_progress'] }}%</div></div></div>
</div>
@if($analysis)
<div class="pmo-card p-3 mb-3 ai-summary">
  <h6 class="fw-semibold">Portfolio AI analysis</h6>
  <p class="mb-2">{{ $analysis->executive_summary }}</p>
  <p class="small mb-2"><strong>Health:</strong> {{ $analysis->portfolio_health ?? $stats['health'] }}</p>
  @if(!empty($analysis->recommended_actions))
    <p class="small fw-semibold mb-1">Recommended focus</p>
    <ul class="small mb-2">
      @foreach(array_slice($analysis->recommended_actions, 0, 5) as $action)
        <li>{{ $action }}</li>
      @endforeach
    </ul>
  @endif
  @if($rankings->isNotEmpty())
    <p class="small mb-0"><strong>Complete first:</strong> {{ $rankings->first()->project?->name }} (priority #{{ $rankings->first()->priority_rank }}) — {{ \Illuminate\Support\Str::limit($rankings->first()->priority_reason ?? $rankings->first()->analysis, 120) }}</p>
  @endif
</div>
@else
<div class="alert alert-light border small">Run <strong>Analyze Portfolio</strong> for AI guidance on which project needs resources, monitoring, or immediate attention.</div>
@endif
<div class="pmo-card mb-3"><div class="card-header p-3">Projects in this portfolio</div><div class="table-responsive"><table class="table table-compact mb-0"><thead><tr><th>#</th><th>Code</th><th>Name</th><th>Progress</th><th>Health</th><th>Stage</th><th></th></tr></thead><tbody>
@foreach($rankings as $row)
<tr>
  <td><span class="fw-bold text-primary">{{ $row->priority_rank }}</span></td>
  <td>{{ $row->project?->project_code }}</td>
  <td>{{ $row->project?->name }}</td>
  <td>{{ number_format($row->project?->progress ?? 0, 0) }}%</td>
  <td>{{ $row->project?->project_health }}</td>
  <td class="small">{{ $row->project?->current_stage }}</td>
  <td>@if($row->project)<a class="btn btn-sm btn-outline-primary" href="{{ route('projects.show',$row->project) }}">Open</a>@endif</td>
</tr>
@endforeach
@foreach($portfolio->projects->whereNotIn('id', $rankings->pluck('project_id')) as $p)
<tr>
  <td>—</td>
  <td>{{ $p->project_code }}</td>
  <td>{{ $p->name }}</td>
  <td>{{ $p->progress }}%</td>
  <td>{{ $p->project_health }}</td>
  <td class="small">{{ $p->current_stage }}</td>
  <td><a class="btn btn-sm btn-outline-primary" href="{{ route('projects.show',$p) }}">Open</a></td>
</tr>
@endforeach
</tbody></table></div></div>
@endsection