@extends('layouts.app')
@section('title','Home')
@section('topbar-title','Dashboard')
@section('content')
@include('partials.page-header', [
    'title' => 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.explode(' ', auth()->user()->name)[0],
    'subtitle' => 'Start here: see who needs attention, then open that project or ask the chat assistant',
    'actions' => '<a href="'.route('help.index').'" class="btn btn-light border btn-sm"><i class="bi bi-question-circle me-1"></i>Guide</a><form method="post" action="'.route('ai.run').'" class="d-inline">'.csrf_field().'<button class="btn btn-primary btn-sm" type="submit" data-bs-toggle="tooltip" title="Re-rank all projects and refresh predictions"><i class="bi bi-stars me-1"></i>Run AI Analysis</button></form>',
])

@include('partials.quick-start-panel')

<section class="row g-3 mb-4">
    <section class="col-6 col-xl-3">
        <section class="kpi-card kpi-accent-blue">
            <section class="kpi-inner">
                <section><div class="label" data-bs-toggle="tooltip" title="Projects not completed or cancelled">Active projects</div><div class="value">{{ $kpis['active_projects'] }}</div></section>
                <span class="kpi-icon"><i class="bi bi-folder2-open"></i></span>
            </section>
        </section>
    </section>
    <section class="col-6 col-xl-3">
        <section class="kpi-card kpi-accent-red">
            <section class="kpi-inner">
                <section><div class="label" data-bs-toggle="tooltip" title="Health At Risk, Critical, Delayed, or AI flagged">Need attention</div><div class="value text-danger">{{ $kpis['at_risk'] + $kpis['delayed'] }}</div></section>
                <span class="kpi-icon"><i class="bi bi-exclamation-triangle"></i></span>
            </section>
        </section>
    </section>
    <section class="col-6 col-xl-3">
        <section class="kpi-card kpi-accent-amber">
            <section class="kpi-inner">
                <section><div class="label" data-bs-toggle="tooltip" title="Total actual spend ÷ total planned budget">Budget used</div><div class="value">{{ number_format($kpis['total_actual_cost']/max(1,$kpis['total_estimated_budget'])*100,0) }}%</div></section>
                <span class="kpi-icon"><i class="bi bi-cash-stack"></i></span>
            </section>
        </section>
    </section>
    <section class="col-6 col-xl-3">
        <section class="kpi-card kpi-accent-emerald">
            <section class="kpi-inner">
                <section><div class="label">All projects</div><div class="value">{{ $kpis['total_projects'] }}</div></section>
                <span class="kpi-icon"><i class="bi bi-briefcase"></i></span>
            </section>
        </section>
    </section>
</section>

<section class="ai-insight-panel mb-4">
    <div class="ai-insight-panel__glow" aria-hidden="true"></div>
    <section class="d-flex justify-content-between align-items-start gap-3 flex-wrap position-relative">
        <section class="flex-grow-1" style="max-width:920px">
            <span class="ai-pill ai-pill--glow mb-3"><i class="bi bi-stars"></i> AI portfolio brief</span>
            @if($portfolioAnalysis)
                <p class="ai-insight-lead mb-3">{{ \Illuminate\Support\Str::limit($portfolioAnalysis->executive_summary, 300) }}</p>
                @php $predictive = $portfolioAnalysis->full_response['predictive_summary'] ?? null; @endphp
                @if($predictive)
                    <div class="ai-highlight-quote mb-3">
                        <span class="ai-highlight-quote__label">Predictive outlook</span>
                        {{ \Illuminate\Support\Str::limit($predictive, 240) }}
                    </div>
                @endif
            @else
                <p class="ai-insight-lead text-muted mb-3">Configure <code>GROQ_API_KEY</code> and run <strong>AI Analysis</strong> for live executive summary and rankings.</p>
            @endif
            <section class="row g-2 g-md-3">
                <section class="col-md-6">
                    <article class="ai-mini-card">
                    <p class="ai-mini-card__label">Today</p>
                    @if($dashboardSummary['most_important_project'] ?? null)
                        <p class="mb-1"><strong>{{ $dashboardSummary['most_important_project']['name'] }}</strong> — priority #{{ $dashboardSummary['most_important_project']['priority_rank'] }}</p>
                        <p class="mb-0 text-muted">{{ \Illuminate\Support\Str::limit($dashboardSummary['most_important_project']['reason'] ?? '', 140) }}</p>
                    @else
                        <p class="mb-0 text-muted small">Run AI analysis for ranked priorities.</p>
                    @endif
                    </article>
                </section>
                <section class="col-md-6">
                    <article class="ai-mini-card">
                    <p class="ai-mini-card__label">Immediate attention</p>
                    @if($dashboardSummary['immediate_attention'] ?? null)
                        <p class="mb-0 small"><strong>{{ $dashboardSummary['immediate_attention']['name'] }}</strong>
                        @if(!empty($dashboardSummary['immediate_attention']['reason'])) — {{ \Illuminate\Support\Str::limit($dashboardSummary['immediate_attention']['reason'], 100) }}@endif</p>
                    @else
                        <p class="mb-0 text-muted small">No critical items flagged.</p>
                    @endif
                    </article>
                </section>
                <section class="col-md-6">
                    <article class="ai-mini-card">
                    <p class="ai-mini-card__label">Major active risks</p>
                    @forelse(($dashboardSummary['major_active_risks'] ?? []) as $risk)
                        <p class="mb-1 small">{{ $risk['project_name'] }}: {{ \Illuminate\Support\Str::limit($risk['title'], 70) }} <span class="badge text-bg-light border">{{ $risk['severity'] }}</span></p>
                    @empty
                        <p class="mb-0 text-muted small">No open High/Critical risks.</p>
                    @endforelse
                    </article>
                </section>
                <section class="col-md-6">
                    <article class="ai-mini-card">
                    <p class="ai-mini-card__label">Recommended actions</p>
                    @forelse(array_slice($dashboardSummary['recommended_actions'] ?? [], 0, 3) as $action)
                        <p class="mb-1 small mb-last-0">• {{ \Illuminate\Support\Str::limit($action, 100) }}</p>
                    @empty
                        <p class="mb-0 text-muted small">Actions appear after AI analysis.</p>
                    @endforelse
                    </article>
                </section>
            </section>
            <section class="mt-3 pt-3 border-top d-flex flex-wrap gap-2 align-items-center" style="border-color:rgba(147,197,253,.65)!important">
                @if($portfolioAnalysis)<span class="pmo-badge badge-health-default">{{ $portfolioAnalysis->portfolio_health }}</span>@endif
                @if($lastRun)<span class="small text-muted">Updated {{ $lastRun->completed_at?->diffForHumans() }}</span>@endif
                @if(count($dashboardSummary['ready_for_next_phase'] ?? []) > 0)
                    <span class="small text-success"><i class="bi bi-flag me-1"></i>{{ count($dashboardSummary['ready_for_next_phase']) }} project(s) ready for next phase</span>
                @endif
            </section>
        </section>
        <a href="{{ route('ai.insights') }}" class="btn btn-outline-primary btn-sm align-self-center">View insights</a>
    </section>
</section>

<section class="row g-3">
    <section class="col-lg-{{ $chartStatus->isNotEmpty() ? '8' : '12' }}">
        <section class="pmo-card">
            <section class="card-header d-flex justify-content-between align-items-center">
                <span>Priority ranking <i class="bi bi-info-circle text-muted ms-1" data-bs-toggle="tooltip" title="#1 = highest urgency from the latest AI portfolio analysis. Click Open to work that project."></i></span>
                <a href="{{ route('projects.index') }}" class="small fw-semibold text-primary text-decoration-none">All projects →</a>
            </section>
            <section class="table-responsive">
                <table class="table table-compact table-hover mb-0">
                    <thead><tr><th>#</th><th>Project</th><th>Why</th><th>Progress</th><th>Risk</th><th></th></tr></thead>
                    <tbody>
                    @forelse($rankings->take(6) as $row)
                        <tr>
                            <td><span class="fw-bold text-primary">{{ $row->priority_rank }}</span></td>
                            <td><strong>{{ $row->project?->name }}</strong></td>
                            <td class="small text-muted" style="max-width:180px">{{ \Illuminate\Support\Str::limit($row->priority_reason ?: $row->analysis, 90) }}</td>
                            <td>
                                <section class="pmo-progress" style="max-width:100px"><span style="width:{{ $row->project?->progress ?? 0 }}%"></span></section>
                                <span class="small text-muted">{{ number_format($row->project?->progress ?? 0,0) }}%</span>
                            </td>
                            <td><span class="pmo-badge badge-health-default">{{ $row->risk_level }}</span></td>
                            <td>@if($row->project)<a href="{{ route('projects.show',$row->project) }}" class="btn btn-sm btn-light border">Open</a>@endif</td>
                        </tr>
                    @empty
                        @foreach($attention->take(6) as $p)
                        <tr>
                            <td>—</td>
                            <td><strong>{{ $p->name }}</strong></td>
                            <td>{{ $p->progress }}%</td>
                            <td>@include('partials.project-health-badge', ['project' => $p])</td>
                            <td><a href="{{ route('projects.show',$p) }}" class="btn btn-sm btn-light border">Open</a></td>
                        </tr>
                        @endforeach
                        @if($attention->isEmpty())
                        <tr><td colspan="6" class="text-center text-muted py-4">Run AI analysis to see priorities.</td></tr>
                        @endif
                    @endforelse
                    </tbody>
                </table>
            </section>
        </section>
    </section>
    @if($chartStatus->isNotEmpty())
    <section class="col-lg-4">
        <section class="pmo-chart-card p-3 h-100">
            <p class="pmo-section-eyebrow mb-1">Overview</p>
            <p class="h6 fw-bold mb-2">Status mix</p>
            <div id="chartStatus" style="min-height:240px"></div>
        </section>
    </section>
    @endif
</section>

<section class="row g-3 mt-1">
    <section class="col-lg-6">
        <section class="pmo-chart-card p-3 h-100">
            <p class="pmo-section-eyebrow mb-1">Finance</p>
            <p class="h6 fw-bold mb-2">Budget vs actual</p>
            <div id="chartBudget" style="min-height:260px"></div>
        </section>
    </section>
    <section class="col-lg-6">
        <section class="pmo-chart-card p-3 h-100">
            <p class="pmo-section-eyebrow mb-1">Delivery</p>
            <p class="h6 fw-bold mb-2">Progress by project</p>
            <div id="chartProgress" style="min-height:260px"></div>
        </section>
    </section>
    <section class="col-lg-6">
        <section class="pmo-chart-card p-3 h-100">
            <p class="pmo-section-eyebrow mb-1">Risk</p>
            <p class="h6 fw-bold mb-2">AI risk distribution</p>
            <div id="chartRisk" style="min-height:260px"></div>
        </section>
    </section>
    <section class="col-lg-6">
        <section class="pmo-chart-card p-3 h-100">
            <p class="pmo-section-eyebrow mb-1">Portfolios</p>
            <p class="h6 fw-bold mb-2">Portfolio health (avg progress)</p>
            <div id="chartPortfolio" style="min-height:280px;width:100%"></div>
        </section>
    </section>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chartFont = { fontFamily: 'Inter, sans-serif' };
    const palette = ['#2563EB','#10B981','#F59E0B','#EF4444','#64748B','#8B5CF6'];

    const statusData = @json($chartStatus->map(fn($c,$s)=>['label'=>$s,'value'=>$c])->values());
    if (statusData.length && document.querySelector('#chartStatus')) {
        new ApexCharts(document.querySelector('#chartStatus'), {
            chart:{type:'donut',height:260,...chartFont},
            labels: statusData.map(d=>d.label), series: statusData.map(d=>d.value), colors: palette,
            legend:{position:'bottom', fontSize:'12px'}, dataLabels:{enabled:false},
            plotOptions:{pie:{donut:{size:'70%'}}}
        }).render();
    }

    const budget = @json($chartBudget);
    if (budget.length) {
        new ApexCharts(document.querySelector('#chartBudget'), {
            chart:{type:'bar',height:260,toolbar:{show:false},...chartFont},
            series:[{name:'Estimated',data:budget.map(b=>b.estimated)},{name:'Actual',data:budget.map(b=>b.actual)}],
            xaxis:{categories:budget.map(b=>b.name)}, colors:['#93C5FD','#2563EB'],
            plotOptions:{bar:{borderRadius:4,columnWidth:'55%'}}, dataLabels:{enabled:false}
        }).render();
    }

    const progress = @json($chartProgress);
    if (progress.length) {
        new ApexCharts(document.querySelector('#chartProgress'), {
            chart:{type:'bar',height:260,toolbar:{show:false},...chartFont},
            series:[{name:'Progress %',data:progress.map(p=>p.progress)}],
            xaxis:{categories:progress.map(p=>p.name)}, colors:['#10B981'],
            plotOptions:{bar:{borderRadius:4,horizontal:true}}, dataLabels:{enabled:true}
        }).render();
    }

    const riskData = @json($chartRisk->map(fn($c,$s)=>['label'=>$s,'value'=>$c])->values());
    if (riskData.length) {
        new ApexCharts(document.querySelector('#chartRisk'), {
            chart:{type:'pie',height:260,...chartFont},
            labels:riskData.map(d=>d.label), series:riskData.map(d=>d.value), colors: palette,
            legend:{position:'bottom'}
        }).render();
    }

    const portfolio = @json($chartPortfolio);
    const portfolioEl = document.querySelector('#chartPortfolio');
    if (portfolio.length && portfolioEl) {
        new ApexCharts(portfolioEl, {
            chart: { type: 'bar', height: 280, toolbar: { show: false }, ...chartFont },
            series: [{ name: 'Avg progress %', data: portfolio.map(p => p.progress) }],
            xaxis: {
                categories: portfolio.map(p => p.name),
                labels: { style: { fontSize: '11px' }, trim: true, maxHeight: 80 },
            },
            yaxis: {
                min: 0,
                max: 100,
                tickAmount: 5,
                labels: { formatter: function (v) { return Math.round(v) + '%'; } },
            },
            colors: ['#2563EB'],
            plotOptions: { bar: { borderRadius: 4, horizontal: true, barHeight: '55%' } },
            dataLabels: {
                enabled: true,
                formatter: function (v) { return (v != null ? Math.round(v) : 0) + '%'; },
                style: { fontSize: '11px' },
            },
            grid: { padding: { left: 8, right: 16 } },
        }).render();
    } else if (portfolioEl) {
        portfolioEl.innerHTML = '<p class="small text-muted mb-0 p-2">No portfolio data yet.</p>';
    }
});
</script>
@endpush