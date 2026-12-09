@extends('layouts.app')
@section('title','Reports')
@section('topbar-title','Reports')
@section('content')
@include('partials.page-header', [
    'title' => 'Reports & analytics',
    'subtitle' => 'Portfolio visuals, exportable tables, and print-ready project completion reports',
])

<section class="row g-3 mb-4">
    <section class="col-6 col-lg-3">
        <article class="kpi-card kpi-accent-blue">
            <section class="kpi-inner">
                <section><div class="label">Projects</div><div class="value">{{ $reportStats['projects'] ?? 0 }}</div></section>
                <span class="kpi-icon"><i class="bi bi-folder2"></i></span>
            </section>
        </article>
    </section>
    <section class="col-6 col-lg-3">
        <article class="kpi-card kpi-accent-emerald">
            <section class="kpi-inner">
                <section><div class="label">Active</div><div class="value">{{ $reportStats['active'] ?? 0 }}</div></section>
                <span class="kpi-icon"><i class="bi bi-lightning"></i></span>
            </section>
        </article>
    </section>
    <section class="col-6 col-lg-3">
        <article class="kpi-card kpi-accent-amber">
            <section class="kpi-inner">
                <section><div class="label">Avg progress</div><div class="value">{{ $reportStats['avg_progress'] ?? 0 }}%</div></section>
                <span class="kpi-icon"><i class="bi bi-speedometer2"></i></span>
            </section>
        </article>
    </section>
    <section class="col-6 col-lg-3">
        <article class="kpi-card kpi-accent-red">
            <section class="kpi-inner">
                <section><div class="label">Open risks</div><div class="value">{{ $reportStats['open_risks'] ?? 0 }}</div></section>
                <span class="kpi-icon"><i class="bi bi-shield-exclamation"></i></span>
            </section>
        </article>
    </section>
</section>

<section class="pmo-chart-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <p class="pmo-section-eyebrow mb-1">Portfolio snapshot</p>
            <h2 class="h6 fw-bold mb-0">Progress by project code</h2>
        </div>
        <span class="small text-muted">Use report tiles below for drill-down + CSV</span>
    </div>
    <div id="reportsOverviewChart" class="reports-overview-chart"></div>
</section>

<section class="mb-2">
    <p class="pmo-section-eyebrow mb-2">Report library</p>
    <h2 class="h6 fw-bold mb-3">Choose a report</h2>
</section>
<section class="row g-3">
@foreach([
'project-performance'=>['Project performance','Progress and health across the portfolio','bi-graph-up','#2563EB'],
'budget-utilization'=>['Budget utilization','Planned vs actual spend by project','bi-cash-coin','#059669'],
'risks-issues'=>['Risks & issues','Severity mix and open items','bi-shield-exclamation','#DC2626'],
'resource-allocation'=>['Resource allocation','Who is assigned where, hours per week','bi-people','#7C3AED'],
'ai-priority'=>['AI priority rankings','Latest model-driven priority scores','bi-stars','#D97706'],
] as $slug => $meta)
<section class="col-md-6 col-xl-4">
    <a href="{{ route('reports.show',$slug) }}" class="report-tile h-100 text-decoration-none text-dark">
        <span class="report-tile__icon" style="--tile-accent:{{ $meta[3] }}"><i class="bi {{ $meta[2] }}"></i></span>
        <h3 class="h6 fw-bold mb-1">{{ $meta[0] }}</h3>
        <p class="small text-muted mb-2 flex-grow-1">{{ $meta[1] }}</p>
        <span class="report-tile__cta small fw-semibold">Chart, table, print &amp; CSV <i class="bi bi-arrow-right"></i></span>
    </a>
</section>
@endforeach
</section>

<section class="pmo-card p-3 mt-4 border-start border-4 border-primary">
    <p class="small mb-1 fw-semibold"><i class="bi bi-file-earmark-bar-graph me-1 text-primary"></i> Per-project completion report</p>
    <p class="small text-muted mb-2">Multi-chart archival report with print and CSV—open from a <strong>Completed</strong> project or visit <code>/projects/{id}/completion-report</code>.</p>
    <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-primary">Browse projects</a>
</section>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = @json($summaryChart['labels'] ?? []);
    const progress = @json($summaryChart['progress'] ?? []);
    const el = document.querySelector('#reportsOverviewChart');
    if (!labels.length || !el) {
        if (el) el.innerHTML = '<p class="small text-muted mb-0">No project data to chart yet.</p>';
        return;
    }
    new ApexCharts(el, {
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
        series: [{ name: 'Progress %', data: progress }],
        xaxis: { categories: labels, labels: { style: { fontSize: '11px' } } },
        yaxis: { min: 0, max: 100, tickAmount: 5, labels: { formatter: (v) => Math.round(v) + '%' } },
        colors: ['#2563EB'],
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05 } },
        stroke: { curve: 'smooth', width: 2.5 },
        dataLabels: { enabled: false },
        grid: { borderColor: '#E2E8F0', strokeDashArray: 4 },
        markers: { size: 0, hover: { size: 5 } }
    }).render();
});
</script>
@endpush