@extends('layouts.app')
@section('title','Completion — '.$project->project_code)
@section('content')
@php
    $reportTitle = $project->status === 'Completed' ? 'Project completion report' : 'Project report';
    $severityClass = fn ($s) => 'completion-report__severity completion-report__severity--' . strtolower(preg_replace('/\s+/', '-', $s ?? 'medium'));
@endphp
<div id="completion-report" class="completion-report">

    <div class="completion-report__toolbar d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 no-print">
        <div class="completion-report-screen-head">
            <div class="completion-report-screen-head__brand">
                @include('partials.brand-logo', ['logoClass' => 'completion-report-screen-head__logo', 'logoHeight' => 28])
            </div>
            <h1 class="completion-report-screen-head__title h4 fw-bold mb-1">{{ $reportTitle }}</h1>
            <p class="text-muted small mb-0">
                {{ $project->project_code }} · {{ $project->name }}
                @if($project->status !== 'Completed') · <span class="text-primary">Live snapshot</span>@endif
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-start">
            <a href="{{ route('projects.show', $project) }}" class="btn btn-light border btn-sm">Back to project</a>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print report</button>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i>Download CSV</a>
        </div>
    </div>

    <header class="completion-report-print-head d-none d-print-block">
        <div class="completion-report-print-head__row">
            <div class="completion-report-print-head__left">
                @include('partials.brand-logo', ['logoClass' => 'completion-report-print-head__logo', 'logoHeight' => 32])
                <div>
                    <p class="completion-report-print-head__doc-label mb-1">Executive project report</p>
                    <h1 class="completion-report-print-head__title mb-1">{{ $reportTitle }}</h1>
                    <p class="completion-report-print-head__sub mb-0">{{ $project->project_code }} · {{ $project->name }}</p>
                    <p class="completion-report-print-head__sub mb-0">{{ $project->portfolio?->name }} · PM: {{ $project->projectManager?->name ?? '—' }}</p>
                </div>
            </div>
            <div class="completion-report-print-head__meta text-end">
                <p class="mb-0"><span class="completion-report-print-head__meta-label">Generated</span><br>{{ $report['generated_at']->format('M j, Y g:i A') }}</p>
                <p class="mb-0 mt-2"><span class="completion-report-print-head__meta-label">Status</span><br>{{ $report['final_status'] }} · {{ number_format($report['final_progress'], 1) }}%</p>
            </div>
        </div>
        <hr class="completion-report-print-head__rule">
    </header>

    <section class="pmo-card completion-report__card completion-report__card--overview">
        <h2 class="completion-report__heading">Overview</h2>
        <p class="completion-report__lead mb-3">{{ $report['objectives'] ?: 'No description recorded.' }}</p>
        <div class="completion-report-kpi row g-2 g-md-3">
            <div class="col-6 col-md-3">
                <div class="completion-report-kpi__item">
                    <span class="completion-report-kpi__label">Status</span>
                    <span class="completion-report-kpi__value">{{ $report['final_status'] }}</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="completion-report-kpi__item">
                    <span class="completion-report-kpi__label">Progress</span>
                    <span class="completion-report-kpi__value">{{ number_format($report['final_progress'], 1) }}%</span>
                    <span class="completion-report-kpi__bar pmo-progress mt-1"><span style="width: {{ min(100, max(0, $report['final_progress'])) }}%"></span></span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="completion-report-kpi__item">
                    <span class="completion-report-kpi__label">Portfolio</span>
                    <span class="completion-report-kpi__value completion-report-kpi__value--sm">{{ $project->portfolio?->name ?? '—' }}</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="completion-report-kpi__item">
                    <span class="completion-report-kpi__label">Completed</span>
                    <span class="completion-report-kpi__value">{{ $project->actual_completion_date?->format('M j, Y') ?? '—' }}</span>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3 mb-3 completion-report__charts">
        <div class="col-12 col-lg-6">
            <section class="pmo-card completion-report__card completion-report__card--chart h-100">
                <h2 class="completion-report__heading">Phase progress</h2>
                <div id="completionChartStages" class="completion-report-chart" data-chart-kind="bar-vertical"></div>
            </section>
        </div>
        <div class="col-12 col-lg-6">
            <section class="pmo-card completion-report__card completion-report__card--chart h-100">
                <h2 class="completion-report__heading">Budget — estimated vs actual</h2>
                <div id="completionChartBudget" class="completion-report-chart" data-chart-kind="bar-budget"></div>
            </section>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <section class="pmo-card completion-report__card completion-report__card--chart completion-report__card--chart-sm h-100">
                <h2 class="completion-report__heading">Tasks by status</h2>
                <div id="completionChartTasks" class="completion-report-chart" data-chart-kind="donut"></div>
            </section>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <section class="pmo-card completion-report__card completion-report__card--chart completion-report__card--chart-sm h-100">
                <h2 class="completion-report__heading">{{ $project->status === 'Completed' ? 'Risks at close' : 'Risk outcome' }}</h2>
                <div id="completionChartRisks" class="completion-report-chart" data-chart-kind="donut"></div>
            </section>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <section class="pmo-card completion-report__card completion-report__card--chart completion-report__card--chart-sm h-100 completion-report__card--chart-wide">
                <h2 class="completion-report__heading">Spend by category</h2>
                <div id="completionChartExpenses" class="completion-report-chart" data-chart-kind="bar-horizontal"></div>
            </section>
        </div>
    </section>

    <section class="row g-3 mb-3 completion-report__summary-row">
        <div class="col-12 col-lg-6">
            <section class="pmo-card completion-report__card h-100">
                <h2 class="completion-report__heading">Budget summary</h2>
                <dl class="completion-report-metrics mb-0">
                    <div class="completion-report-metrics__row">
                        <dt>Estimated</dt>
                        <dd>{{ number_format($report['budget']['estimated'], 2) }}</dd>
                    </div>
                    <div class="completion-report-metrics__row">
                        <dt>Actual</dt>
                        <dd>{{ number_format($report['budget']['actual'], 2) }}</dd>
                    </div>
                    <div class="completion-report-metrics__row">
                        <dt>Variance</dt>
                        <dd class="completion-report-metrics__variance">{{ number_format($report['budget']['variance'], 2) }}</dd>
                    </div>
                    <div class="completion-report-metrics__row completion-report-metrics__row--muted">
                        <dt>Utilization</dt>
                        <dd>{{ number_format($project->budgetUtilization(), 1) }}%</dd>
                    </div>
                </dl>
            </section>
        </div>
        <div class="col-12 col-lg-6">
            <section class="pmo-card completion-report__card h-100">
                <h2 class="completion-report__heading">Risks summary</h2>
                <p class="completion-report__risk-counts small mb-2">
                    Resolved: <strong>{{ $report['risks']['resolved_count'] }}</strong>
                    <span class="text-muted mx-1">·</span>
                    Open: <strong>{{ $report['risks']['open_count'] }}</strong>
                </p>
                @if($report['risks']['remaining']->isNotEmpty())
                    <ul class="completion-report__risk-list small mb-0">
                        @foreach($report['risks']['remaining'] as $risk)
                            <li>
                                <span class="completion-report__risk-text">{{ $risk->title }}</span>
                                <span class="{{ $severityClass($risk->severity) }}">{{ $risk->severity }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="small text-muted mb-0">No open risks recorded.</p>
                @endif
            </section>
        </div>
    </section>

    <div class="completion-report__detail-block">
        <section class="pmo-card completion-report__card completion-report__card--table mb-3">
            <h2 class="completion-report__heading">Phase-wise progress</h2>
            <div class="table-responsive completion-report__table-wrap">
                <table class="table table-compact mb-0 completion-report__table">
                    <thead>
                        <tr>
                            <th>Phase</th>
                            <th>Status</th>
                            <th class="text-end">Progress</th>
                            <th class="text-end">Tasks done</th>
                            <th>Blockers</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($report['stage_summaries'] as $stage)
                        <tr>
                            <td class="fw-medium">{{ $stage['name'] }}</td>
                            <td><span class="completion-report__status-pill">{{ $stage['status'] }}</span></td>
                            <td class="text-end">{{ number_format($stage['progress'], 0) }}%</td>
                            <td class="text-end">{{ $stage['tasks_completed'] }}/{{ $stage['tasks_total'] }}</td>
                            <td class="completion-report__blockers">
                                @php $blockers = $stage['blockers'] ?? '—'; @endphp
                                <span class="d-print-none">{{ \Illuminate\Support\Str::limit($blockers, 72) }}</span>
                                <span class="d-none d-print-inline">{{ $blockers }}</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if($report['milestones']->isNotEmpty())
        <section class="pmo-card completion-report__card completion-report__card--appendix mb-3">
            <h2 class="completion-report__heading">Completed work</h2>
            <ul class="completion-report__milestone-list small mb-0">
                @foreach($report['milestones']->take(25) as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </section>
        @endif
    </div>

    <p class="completion-report-print-foot d-none d-print-block mb-0">
        Confidential — {{ $pmoAppName ?? 'PMO AI' }} · Generated from live project records · {{ $report['generated_at']->format('Y-m-d H:i') }}
    </p>

    <section class="pmo-card completion-report__footer-note no-print">
        <p class="small text-muted mb-0">Generated {{ $report['generated_at']->format('Y-m-d H:i') }} from live project records.</p>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const charts = @json($report['charts'] ?? []);
    const chartFont = { fontFamily: 'Inter, sans-serif' };
    const colors = ['#2563EB', '#10B981', '#F59E0B', '#EF4444', '#64748B', '#8B5CF6'];
    const apexInstances = [];

    const heights = {
        barVertical: 280,
        barBudget: 280,
        barHorizontal: 300,
        donut: 255,
        print: { barVertical: 210, barBudget: 210, barHorizontal: 240, donut: 175 }
    };

    function viewportBucket() {
        const w = window.innerWidth;
        if (w < 576) return 'xs';
        if (w < 992) return 'md';
        if (w < 1200) return 'lg';
        return 'xl';
    }

    function chartHeightFor(kind, barCount) {
        const bucket = viewportBucket();
        if (kind === 'donut') {
            return bucket === 'xs' ? 240 : bucket === 'md' ? 265 : 255;
        }
        if (kind === 'bar-horizontal') {
            const perBar = bucket === 'xs' ? 58 : 52;
            return Math.max(bucket === 'xs' ? 280 : heights.barHorizontal, (barCount || 4) * perBar);
        }
        if (kind === 'bar-budget') return bucket === 'xs' ? 260 : heights.barBudget;
        return bucket === 'xs' ? 260 : heights.barVertical;
    }

    function compactNum(n) {
        const v = Number(n);
        if (!Number.isFinite(v)) return '0';
        if (Math.abs(v) >= 1e6) return (v / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
        if (Math.abs(v) >= 1e3) return (v / 1e3).toFixed(0) + 'k';
        return String(Math.round(v));
    }

    function mountChart(el, options, kind) {
        if (!el) return;
        const chart = new ApexCharts(el, options);
        chart.__pmoKind = kind;
        apexInstances.push(chart);
        chart.render();
    }

    function barChart(el, categories, data, seriesName, horizontal) {
        if (!el || !categories.length) {
            if (el) el.innerHTML = '<p class="small text-muted mb-0">No data</p>';
            return;
        }
        const kind = horizontal ? 'bar-horizontal' : 'bar-vertical';
        const barCount = horizontal ? categories.length : categories.length;
        const h = chartHeightFor(kind, barCount);
        const narrow = viewportBucket() === 'xs';
        const labelSize = narrow ? '9px' : '10px';

        if (horizontal) {
            mountChart(el, {
                chart: {
                    type: 'bar',
                    height: h,
                    toolbar: { show: false },
                    redrawOnWindowResize: true,
                    ...chartFont
                },
                grid: {
                    borderColor: '#E2E8F0',
                    strokeDashArray: 3,
                    padding: { left: 4, right: 14, bottom: narrow ? 4 : 8, top: 4 }
                },
                plotOptions: { bar: { borderRadius: 4, horizontal: true, barHeight: narrow ? '72%' : '68%' } },
                dataLabels: {
                    enabled: true,
                    offsetX: 6,
                    style: { fontSize: labelSize, fontWeight: 600 },
                    formatter: function (v) { return compactNum(v); }
                },
                xaxis: {
                    categories: categories,
                    labels: {
                        show: !narrow,
                        formatter: function (val) { return compactNum(val); },
                        hideOverlappingLabels: true,
                        style: { fontSize: labelSize, colors: '#64748B' }
                    },
                    tickAmount: narrow ? 3 : 4,
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        style: { fontSize: labelSize, colors: '#475569', fontWeight: 500 },
                        maxWidth: narrow ? 100 : 130,
                        trim: true
                    }
                },
                series: [{ name: seriesName, data: data }],
                colors: ['#2563EB'],
                tooltip: { y: { formatter: function (v) { return Number(v).toLocaleString(); } } }
            }, kind);
            return;
        }

        mountChart(el, {
            chart: {
                type: 'bar',
                height: h,
                toolbar: { show: false },
                redrawOnWindowResize: true,
                ...chartFont
            },
            grid: { borderColor: '#E2E8F0', strokeDashArray: 3, padding: { left: 8, right: 12, bottom: 4 } },
            plotOptions: { bar: { borderRadius: 4, horizontal: false, columnWidth: narrow ? '58%' : '62%' } },
            xaxis: {
                categories: categories,
                labels: {
                    style: { fontSize: labelSize, colors: '#64748B' },
                    rotate: categories.some(c => String(c).length > 10) || narrow ? -35 : 0,
                    rotateAlways: false,
                    hideOverlappingLabels: true,
                    trim: true,
                    maxHeight: 72
                }
            },
            yaxis: {
                max: 100,
                labels: { style: { fontSize: labelSize, colors: '#64748B' } }
            },
            series: [{ name: seriesName, data: data }],
            colors: ['#2563EB'],
            dataLabels: {
                enabled: true,
                style: { fontSize: labelSize, fontWeight: 600 },
                formatter: function (v) { return Math.round(v); }
            },
            tooltip: { y: { formatter: function (v) { return Number(v).toLocaleString(); } } }
        }, kind);
    }

    function donut(el, items) {
        if (!el || !items || !items.length) {
            if (el) el.innerHTML = '<p class="small text-muted mb-0">No data</p>';
            return;
        }
        mountChart(el, {
            chart: { type: 'donut', height: chartHeightFor('donut'), redrawOnWindowResize: true, ...chartFont },
            labels: items.map(i => i.label),
            series: items.map(i => i.value),
            legend: { position: 'bottom', fontSize: '11px', markers: { width: 8, height: 8 } },
            plotOptions: {
                pie: {
                    donut: {
                        size: '62%',
                        labels: { show: true, total: { show: true, label: 'Total', fontSize: '11px', color: '#64748B' } }
                    }
                }
            },
            dataLabels: { enabled: true, style: { fontSize: '10px', fontWeight: 600 } },
            colors: colors
        }, 'donut');
    }

    window.addEventListener('beforeprint', function () {
        apexInstances.forEach(function (chart) {
            const kind = chart.__pmoKind || 'bar-vertical';
            const h = heights.print[kind] || 200;
            const opts = {
                chart: { height: h },
                legend: { fontSize: '9px' },
                dataLabels: { style: { fontSize: '9px', fontWeight: 600 } }
            };
            if (kind === 'bar-horizontal') {
                opts.plotOptions = { bar: { barHeight: '62%' } };
            }
            chart.updateOptions(opts, false, true);
        });
    });

    window.addEventListener('afterprint', function () {
        relayoutCompletionCharts();
    });

    function relayoutCompletionCharts() {
        apexInstances.forEach(function (chart) {
            const kind = chart.__pmoKind || 'bar-vertical';
            const cats = chart.w && chart.w.config.xaxis && chart.w.config.xaxis.categories;
            const count = Array.isArray(cats) ? cats.length : 4;
            const h = chartHeightFor(kind, count);
            const narrow = viewportBucket() === 'xs';
            const updates = { chart: { height: h } };
            if (kind === 'bar-horizontal') {
                updates.xaxis = {
                    labels: {
                        show: !narrow,
                        formatter: function (val) { return compactNum(val); }
                    }
                };
            }
            chart.updateOptions(updates, false, true);
        });
    }

    let resizeTimer;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(relayoutCompletionCharts, 180);
    });

    const stages = charts.stages || [];
    barChart(
        document.querySelector('#completionChartStages'),
        stages.map(s => s.name),
        stages.map(s => s.progress),
        'Progress %',
        false
    );

    const budget = charts.budget || {};
    const budgetEl = document.querySelector('#completionChartBudget');
    if (budgetEl && (budget.estimated || budget.actual)) {
        mountChart(budgetEl, {
            chart: { type: 'bar', height: chartHeightFor('bar-budget'), toolbar: { show: false }, redrawOnWindowResize: true, ...chartFont },
            grid: { borderColor: '#E2E8F0', strokeDashArray: 3, padding: { left: 8, right: 12 } },
            plotOptions: { bar: { borderRadius: 4, columnWidth: viewportBucket() === 'xs' ? '50%' : '42%' } },
            xaxis: { categories: ['Estimated', 'Actual'], labels: { style: { fontSize: '11px' } } },
            yaxis: { labels: { formatter: compactNum, style: { fontSize: '10px', colors: '#64748B' } } },
            series: [{ name: 'Amount', data: [budget.estimated || 0, budget.actual || 0] }],
            colors: ['#3B82F6', '#1D4ED8'],
            dataLabels: {
                enabled: true,
                formatter: function (v) { return compactNum(v); },
                style: { fontSize: '10px', fontWeight: 600 }
            },
            tooltip: { y: { formatter: function (v) { return Number(v).toLocaleString(undefined, { minimumFractionDigits: 2 }); } } }
        }, 'bar-budget');
    } else if (budgetEl) {
        budgetEl.innerHTML = '<p class="small text-muted mb-0">No budget data</p>';
    }

    donut(document.querySelector('#completionChartTasks'), charts.tasks_by_status || []);
    donut(document.querySelector('#completionChartRisks'), charts.risks_outcome || []);

    const exp = charts.expenses_by_category || {};
    const expKeys = Object.keys(exp);
    const expEl = document.querySelector('#completionChartExpenses');
    if (expEl && expKeys.length) {
        barChart(expEl, expKeys, expKeys.map(k => exp[k]), 'Spend', true);
    } else if (expEl) {
        expEl.innerHTML = '<p class="small text-muted mb-0">No expenses recorded</p>';
    }
});
</script>
@endpush