@extends('layouts.app')
@section('title','AI Insights')
@section('topbar-title','AI Insights')
@section('content')
@include('partials.page-header', [
    'title' => 'AI Insights',
    'subtitle' => 'Full AI report after you run analysis on Home — rankings, outlook, and what to decide',
    'actions' => '<form method="post" action="'.route('ai.run').'">'.csrf_field().'<button class="btn btn-primary btn-sm"><i class="bi bi-stars me-1"></i>Run analysis</button></form>',
])

@if($portfolioAnalysis)
@php
    $predictive = $portfolioAnalysis->full_response['predictive_summary'] ?? null;
    $decisions = $portfolioAnalysis->full_response['decision_recommendations'] ?? [];
@endphp
<section class="ai-insight-panel mb-3">
    <div class="ai-insight-panel__glow" aria-hidden="true"></div>
    <span class="ai-pill ai-pill--glow mb-3"><i class="bi bi-stars"></i> Executive summary</span>
    <p class="ai-insight-lead mb-3">{{ $portfolioAnalysis->executive_summary }}</p>
    @if($predictive)
        <div class="ai-highlight-quote mb-3">
            <span class="ai-highlight-quote__label">Predictive outlook</span>
            {{ $predictive }}
        </div>
    @endif
    @if(!empty($decisions))
        <p class="small fw-semibold mb-1">Recommended decisions</p>
        <ul class="small mb-2">@foreach($decisions as $d)<li>{{ $d }}</li>@endforeach</ul>
    @elseif($portfolioAnalysis->recommended_actions)
        <p class="small fw-semibold mb-1">Recommended actions</p>
        <ul class="small mb-2">@foreach($portfolioAnalysis->recommended_actions as $a)<li>{{ $a }}</li>@endforeach</ul>
    @endif
    <span class="badge bg-light text-dark border">{{ $portfolioAnalysis->portfolio_health }}</span>
@if($demoAiSeeded ?? false)<p class="small text-muted mb-0 mt-2"><i class="bi bi-info-circle"></i> Demo AI analysis records are loaded for charts and dashboards.</p>@endif
</section>
@else
<p class="text-muted small">Run AI after setting <code>{{ $pmoAiKeyName ?? 'GROQ_API_KEY' }}</code> in .env.</p>
@endif

@if($rankings->isNotEmpty())
<section class="pmo-chart-card p-3 mb-3">
    <p class="pmo-section-eyebrow mb-1">Rankings</p>
    <p class="h6 fw-bold mb-2">Priority scores</p>
    <div id="aiPriorityChart" style="min-height:280px"></div>
</section>
@endif

<section class="pmo-card table-responsive overflow-hidden">
<table class="table table-compact table-hover mb-0"><thead><tr><th>#</th><th>Project</th><th>Health</th><th>Risk</th><th>Why</th></tr></thead><tbody>
@foreach($rankings as $row)
<tr><td>{{ $row->priority_rank }}</td><td>{{ $row->project?->name }}</td><td>{{ $row->project_health }}</td><td>{{ $row->risk_level }}</td><td class="small">{{ \Illuminate\Support\Str::limit($row->priority_reason, 80) }}</td></tr>
@endforeach
</tbody></table>
</section>
@endsection

@push('scripts')
@if($rankings->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
    const rows = @json($rankings->values()->map(fn($r)=>['name'=>$r->project?->project_code,'score'=>(float)$r->priority_score,'rank'=>$r->priority_rank]));
    new ApexCharts(document.querySelector('#aiPriorityChart'), {
        chart:{type:'bar',height:280,toolbar:{show:false},fontFamily:'Inter,sans-serif'},
        series:[{name:'Priority score',data:rows.map(r=>r.score)}],
        xaxis:{categories:rows.map(r=>r.name)},
        colors:['#2563EB'],
        plotOptions:{bar:{borderRadius:6}},
        dataLabels:{enabled:true,formatter:(v)=>Math.round(v)}
    }).render();
});
</script>
@endif
@endpush