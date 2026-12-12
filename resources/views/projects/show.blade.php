@extends('layouts.app')
@section('title',$project->name)
@section('topbar-title', $project->project_code)
@section('content')
<div class="pmo-project-page">
@php
    $projectReportUrl = route('projects.completion-report', $project);
    $projectHeaderActions = '<a href="'.route('help.index').'" class="btn btn-light border btn-sm" title="User guide"><i class="bi bi-question-circle"></i></a>'
        .'<a href="'.$projectReportUrl.'" class="btn btn-outline-secondary btn-sm" data-bs-toggle="tooltip" title="Charts for this project — print or download CSV"><i class="bi bi-file-earmark-bar-graph me-1"></i>Project report</a>'
        .'<form method="post" action="'.route('projects.analyze',$project).'" class="d-inline">'.csrf_field()
        .'<button class="btn btn-outline-primary btn-sm" type="submit" data-bs-toggle="tooltip" title="Run AI for this project"><i class="bi bi-stars me-1"></i>AI check</button></form>'
        .'<a href="'.route('projects.index').'" class="btn btn-light border btn-sm">Back</a>';
@endphp
@include('partials.page-header', [
    'title' => $project->name,
    'subtitle' => $project->portfolio?->name.' · '.$project->status.' · PM: '.($project->projectManager?->name ?? '—'),
    'actions' => $projectHeaderActions,
])
<div class="pmo-next-steps mb-3">
    <button type="button" class="pmo-next-step" data-open-tab="tasks"><i class="bi bi-check2-circle"></i> Update tasks</button>
    <button type="button" class="pmo-next-step" data-open-tab="money"><i class="bi bi-shield-exclamation"></i> Review risks</button>
    <button type="button" class="pmo-next-step" data-open-tab="overview"><i class="bi bi-card-text"></i> Project details</button>
    <button type="button" class="pmo-next-step" data-open-tab="ai"><i class="bi bi-stars"></i> AI brief</button>
</div>
@php
    $aiBrief = $project->latestAiAnalysis;
    $aiTemporal = $aiBrief?->temporal_insights ?? [];
    $projectIsClosed = in_array($project->status, ['Completed', 'Cancelled'], true)
        || !empty($phaseGuidance['is_project_complete']);
    $currentStageModel = $project->stages->firstWhere('id', $project->current_project_stage_id)
        ?? $project->stages->firstWhere('name', $project->current_stage);
    $currentStageTasks = $currentStageModel
        ? $project->tasks->where('project_stage_id', $currentStageModel->id)->values()
        : $project->tasks;
    $currentStageRisks = $currentStageModel
        ? $project->risks->where('project_stage_id', $currentStageModel->id)->values()
        : $project->risks;
    $stageGateReady = $currentStageModel
        && ! $projectIsClosed
        && app(\App\Services\ProjectPhaseService::class)->stageWorkIsComplete($currentStageModel, $project);
    $nextStageModel = $currentStageModel
        ? $project->stages->where('sort_order', '>', $currentStageModel->sort_order)->sortBy('sort_order')->first()
        : null;
@endphp
@if($project->ai_analysis_pending && !$projectIsClosed)
<section class="alert alert-info py-2 px-3 mb-3 small d-flex align-items-center gap-2">
    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
    <span>AI is reading your project description and latest activity — insights and risks will update shortly.</span>
</section>
@endif
@if($aiBrief)
<section class="pmo-ai-brief mb-3 {{ in_array($aiBrief->risk_level, ['High','Critical'], true) ? 'pmo-ai-brief--risk' : '' }}">
    <section class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
        <span class="ai-pill ai-pill--glow"><i class="bi bi-stars"></i> AI project brief</span>
        <section class="d-flex flex-wrap gap-1">
            <span class="badge text-bg-light border">Future risk: <strong>{{ $aiBrief->risk_level }}</strong></span>
            @include('partials.project-health-badge', ['project' => $project])
            @if($aiBrief->requires_attention && !in_array($project->status, ['Completed', 'Cancelled'], true))<span class="badge text-bg-warning">Needs attention</span>@endif
        </section>
    </section>
    @if(!empty($aiTemporal['understanding']))
        <p class="pmo-ai-brief__lead mb-2">{{ $aiTemporal['understanding'] }}</p>
    @elseif(!empty($aiTemporal['current']))
        <p class="pmo-ai-brief__lead mb-2">{{ $aiTemporal['current'] }}</p>
    @elseif($aiBrief->analysis)
        <p class="pmo-ai-brief__lead mb-2">{{ $aiBrief->analysis }}</p>
    @endif
    @if(!empty($aiTemporal['future']) && !$projectIsClosed)
        <div class="ai-highlight-quote mt-2 mb-0">
            <span class="ai-highlight-quote__label">Future outlook</span>
            {{ $aiTemporal['future'] }}
        </div>
    @endif
    @if($projectIsClosed)
        <section class="mt-2 pt-2 border-top small">
            <p class="small fw-semibold mb-1 text-success"><i class="bi bi-check-circle-fill me-1"></i> Delivery complete</p>
            <p class="small text-muted mb-0">
                {{ $phaseGuidance['post_close_note'] ?? 'No further stages or tasks are required.' }}
                @if($project->status === 'Completed')
                    <a href="{{ route('projects.completion-report', $project) }}" class="ms-1">Open completion report</a> for archival sign-off.
                @endif
            </p>
        </section>
    @elseif(!empty($phaseGuidance['priority_worklist']) && (($phaseGuidance['priority_worklist']['risk_total'] ?? 0) > 0 || ($phaseGuidance['priority_worklist']['task_total'] ?? 0) > 0))
        <section class="pmo-ai-brief__worklist mt-3 pt-3">
            <p class="small fw-semibold mb-2">Next to finish <strong>{{ $phaseGuidance['current_phase'] ?? $project->current_stage }}</strong></p>
            <h3 class="visually-hidden">Priority risks and tasks from AI</h3>
            <ul class="list-unstyled mb-0 pmo-ai-brief__worklist-items">
                @foreach(['Critical', 'High', 'Medium', 'Low'] as $sev)
                    @foreach($phaseGuidance['priority_worklist']['risks_by_priority'][$sev] ?? [] as $risk)
                        <li class="pmo-ai-worklist-item pmo-ai-worklist-item--risk pmo-ai-worklist-item--{{ strtolower($sev) }}">
                            <span class="pmo-ai-worklist-item__tag">Risk · {{ $sev }}</span>
                            <span class="pmo-ai-worklist-item__text"><strong>Resolve:</strong> {{ $risk['title'] }}</span>
                        </li>
                    @endforeach
                @endforeach
                @foreach(['Blocked', 'Critical', 'High', 'Medium', 'Low'] as $bucket)
                    @foreach($phaseGuidance['priority_worklist']['tasks_by_priority'][$bucket] ?? [] as $task)
                        <li class="pmo-ai-worklist-item pmo-ai-worklist-item--task">
                            <span class="pmo-ai-worklist-item__tag">{{ $task['status'] === 'Blocked' ? 'Blocked' : 'Task' }}{{ $bucket !== 'Blocked' ? ' · '.$bucket : '' }}</span>
                            <span class="pmo-ai-worklist-item__text"><strong>{{ $task['status'] === 'Blocked' ? 'Unblock' : 'Complete' }}:</strong> {{ $task['title'] }}</span>
                        </li>
                    @endforeach
                @endforeach
            </ul>
            <div class="pmo-ai-brief__actions mt-2 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-primary" data-open-tab="tasks">Open tasks</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-open-tab="money">Open risks</button>
            </div>
        </section>
    @elseif(!empty($phaseGuidance['recommended_next_steps']))
        <section class="mt-2 pt-2 border-top">
            <p class="small fw-semibold mb-1">Next to finish <strong>{{ $phaseGuidance['current_phase'] ?? $project->current_stage }}</strong></p>
            <ul class="small mb-0 ps-3">
                @foreach(array_slice($phaseGuidance['recommended_next_steps'], 0, 4) as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ul>
        </section>
    @endif
    <p class="small text-muted mb-0 mt-2">Updated {{ $aiBrief->created_at->diffForHumans() }} @if($aiBrief->change_trigger === 'project_created') · from project creation @endif</p>
</section>
@elseif(!$project->ai_analysis_pending)
<section class="pmo-card p-3 mb-3 small text-muted">
    Add a <strong>description</strong> below and save, or run <strong>AI check</strong>, so AI can assess future risks.
</section>
@endif
@if($stageGateReady && $currentStageModel)
<section class="pmo-card p-3 mb-3 border-warning">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <p class="small fw-semibold text-uppercase text-warning mb-1">Stage approval</p>
            <p class="mb-0">Every task and risk in <strong>{{ $currentStageModel->name }}</strong> is done.
                @if($nextStageModel)
                    An administrator must approve before <strong>{{ $nextStageModel->name }}</strong> opens.
                @else
                    An administrator must approve to close the project.
                @endif
            </p>
        </div>
        @if(auth()->user()->isAdministrator())
            <form method="post" action="{{ route('stages.approve', [$project, $currentStageModel]) }}">
                @csrf
                <button class="btn btn-warning" type="submit">
                    @if($nextStageModel) Approve and open {{ $nextStageModel->name }} @else Approve and close project @endif
                </button>
            </form>
        @else
            <span class="badge text-bg-warning text-dark">Waiting for an administrator</span>
        @endif
    </div>
</section>
@endif
<aside class="pmo-project-report-strip mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <p class="pmo-section-eyebrow mb-1">Reporting</p>
        <p class="mb-0 small"><strong>Project report</strong> — stage progress, budget, tasks, risks &amp; expenses. Use <strong>Print report</strong> or CSV on the next page.</p>
    </div>
    <a href="{{ $projectReportUrl }}" class="btn btn-primary btn-sm flex-shrink-0"><i class="bi bi-printer me-1"></i> Open project report</a>
</aside>

<section class="row g-2 g-md-3 mb-4 pmo-project-kpis">
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi">
            <span class="pmo-project-kpi__label">Progress</span>
            <span class="pmo-project-kpi__value">{{ number_format($project->progress, 1) }}%</span>
            <div class="pmo-progress" role="progressbar" aria-valuenow="{{ (float) $project->progress }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ min(100, max(0, (float) $project->progress)) }}%"></span></div>
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi">
            <span class="pmo-project-kpi__label">Health</span>
            <span class="pmo-project-kpi__badge">@include('partials.project-health-badge', ['project' => $project])</span>
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi" data-kpi="status">
            <span class="pmo-project-kpi__label">Status</span>
            <span class="pmo-project-kpi__badge">@include('partials.project-status-badge', ['project' => $project])</span>
            <span class="pmo-project-kpi__hint">Selected status</span>
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi" data-kpi="importance">
            <span class="pmo-project-kpi__label">Importance</span>
            <span class="pmo-project-kpi__badge">@include('partials.project-importance-badge', ['project' => $project])</span>
            <span class="pmo-project-kpi__hint">Selected importance</span>
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi @if($project->isOverPlannedBudget()) pmo-project-kpi--warn @endif">
            <span class="pmo-project-kpi__label">Budget used</span>
            <span class="pmo-project-kpi__value @if($project->isOverPlannedBudget()) text-danger @endif">{{ $project->budgetUtilization() }}%</span>
            @if($project->isOverPlannedBudget())<span class="pmo-project-kpi__hint text-danger">Over plan</span>@endif
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi">
            <span class="pmo-project-kpi__label">Stage</span>
            <span class="pmo-project-kpi__value pmo-project-kpi__value--text">{{ $project->current_stage }}</span>
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi">
            <span class="pmo-project-kpi__label">Tasks</span>
            <span class="pmo-project-kpi__value">{{ $currentStageTasks->count() }}</span>
            <span class="pmo-project-kpi__hint">{{ $currentStageModel?->name ?? 'Current stage' }}</span>
        </article>
    </section>
    <section class="col-6 col-md-3">
        <article class="pmo-project-kpi">
            <span class="pmo-project-kpi__label">Open risks</span>
            <span class="pmo-project-kpi__value">{{ $currentStageRisks->filter->isOpen()->count() }}</span>
            <span class="pmo-project-kpi__hint">{{ $currentStageModel?->name ?? 'Current stage' }}</span>
        </article>
    </section>
</section>

@php
    $projectTabNav = [
        ['slug' => 'overview', 'pane' => 'tab-overview', 'label' => 'Overview'],
        ['slug' => 'stages', 'pane' => 'tab-stages', 'label' => 'Stages'],
        ['slug' => 'tasks', 'pane' => 'tab-work', 'label' => 'Tasks'],
        ['slug' => 'charts', 'pane' => 'tab-charts', 'label' => 'Charts'],
        ['slug' => 'money', 'pane' => 'tab-money', 'label' => 'Budget & risks'],
        ['slug' => 'activity', 'pane' => 'tab-activity', 'label' => 'Activity'],
        ['slug' => 'alerts', 'pane' => 'tab-alerts', 'label' => 'Alerts', 'badge' => $projectNotifications->where('is_read', false)->count()],
        ['slug' => 'ai', 'pane' => 'tab-ai', 'label' => 'AI'],
    ];
@endphp
<div class="pmo-project-tabs mb-3" data-active-tab="{{ $activeProjectTab }}">
<ul class="nav nav-pills gap-1 flex-wrap pmo-project-tabs__nav" id="pmoProjectTabs" role="tablist">
    @foreach($projectTabNav as $tab)
    <li class="nav-item" role="presentation">
        <button class="nav-link @if($activeProjectTab === $tab['slug']) active @endif" data-bs-toggle="tab" data-bs-target="#{{ $tab['pane'] }}" data-project-tab="{{ $tab['slug'] }}" type="button" role="tab">{{ $tab['label'] }}
            @if(!empty($tab['badge']))<span class="badge bg-danger ms-1">{{ $tab['badge'] }}</span>@endif
        </button>
    </li>
    @endforeach
</ul>
</div>

<section class="tab-content pb-4 pmo-project-tab-panels">
    <section class="tab-pane fade @if($activeProjectTab === 'overview') show active @endif" id="tab-overview" role="tabpanel">
        <section class="row g-3 mb-4">
            <section class="col-md-6 col-lg-3">
                <article class="pmo-project-meta-tile h-100">
                    <i class="bi bi-wallet2"></i>
                    <span class="pmo-project-meta-tile__label">Planned budget</span>
                    <p class="mb-0 fw-bold">{{ number_format($project->estimated_budget, 0) }} <span class="fw-normal text-muted">{{ $pmoCurrency }}</span></p>
                </article>
            </section>
            <section class="col-md-6 col-lg-3">
                <article class="pmo-project-meta-tile h-100">
                    <i class="bi bi-cash-stack"></i>
                    <span class="pmo-project-meta-tile__label">Actual spend</span>
                    <p class="mb-0 fw-bold">{{ number_format($project->actual_cost, 0) }} <span class="fw-normal text-muted">{{ $pmoCurrency }}</span></p>
                </article>
            </section>
            <section class="col-md-6 col-lg-3">
                <article class="pmo-project-meta-tile h-100">
                    <i class="bi bi-calendar-range"></i>
                    <span class="pmo-project-meta-tile__label">Start / deadline</span>
                    <p class="mb-0 fw-semibold small">{{ $project->start_date?->format('M d, Y') ?? '—' }} <span class="text-muted">→</span> {{ $project->planned_completion_date?->format('M d, Y') ?? '—' }}</p>
                </article>
            </section>
            <section class="col-md-6 col-lg-3">
                <article class="pmo-project-meta-tile h-100">
                    <i class="bi bi-building"></i>
                    <span class="pmo-project-meta-tile__label">Client</span>
                    <p class="mb-0 fw-semibold">{{ $project->client_name ?: '—' }}</p>
                </article>
            </section>
        </section>

        <p class="pmo-section-eyebrow mb-2">Delivery</p>
        <h2 class="h6 fw-bold mb-3">Stage timeline</h2>
        <section class="stage-stepper mb-3">
            @foreach($project->stages as $stage)
                <section class="stage-step @if($stage->name===$project->current_stage) active @endif @if($stage->status==='Blocked') blocked @endif">
                    <span class="fw-semibold small d-block">{{ $stage->name }}</span>
                    <span class="text-muted small">Milestone {{ (int) ($stage->milestone_progress ?? 0) }}% · Work {{ $stage->progress }}% · {{ $stage->status }}</span>
                </section>
            @endforeach
        </section>

        @include('partials.project-stage-playbook', ['phaseGuidance' => $phaseGuidance, 'project' => $project])

        <section class="row g-3 mt-1">
            <section class="col-lg-6">
                <section class="pmo-chart-card p-3 h-100">
                    <p class="pmo-section-eyebrow mb-1">Tasks</p>
                    <h3 class="h6 fw-bold mb-2">Status mix</h3>
                    <div id="projChartTasksMini" style="min-height:220px"></div>
                </section>
            </section>
            <section class="col-lg-6">
                <section class="pmo-chart-card p-3 h-100">
                    <p class="pmo-section-eyebrow mb-1">Stages</p>
                    <h3 class="h6 fw-bold mb-2">Progress</h3>
                    <div id="projChartStagesMini" style="min-height:220px"></div>
                </section>
            </section>
        </section>

        <section class="pmo-project-edit-card p-4 mt-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <p class="pmo-section-eyebrow mb-1">Project record</p>
                    <h2 class="h6 fw-bold mb-0">Description &amp; planning fields</h2>
                </div>
                <span class="small text-muted">Saved changes feed AI analysis</span>
            </div>
            <form method="post" action="{{ route('projects.update',$project) }}">@csrf @method('PUT') @include('partials.project-return-tab')
                <label class="form-label small fw-semibold">Description</label>
                <label class="form-label small">Project features</label>
                <textarea class="form-control form-control-sm mb-2" name="features" rows="2" placeholder="Key features / deliverables">{{ old('features', $project->features) }}</textarea>
                <label class="form-label small">Description</label>
                <textarea class="form-control form-control-sm mb-3" name="description" rows="4" placeholder="Scope, goals, constraints…">{{ old('description', $project->description) }}</textarea>
                <input type="hidden" name="name" value="{{ $project->name }}">
                <section class="row g-2 align-items-end">
                <section class="col-md-3"><label class="form-label small">Planned budget</label><input type="number" class="form-control form-control-sm" name="estimated_budget" value="{{ $project->estimated_budget }}" min="0" step="1"></section>
                <section class="col-md-3"><label class="form-label small">Actual spend</label><input type="number" class="form-control form-control-sm" name="actual_cost" value="{{ $project->actual_cost }}" min="0" step="1"></section>
                <section class="col-md-2"><label class="form-label small">Status</label><select class="form-select form-select-sm" name="status">@foreach(\App\Support\PmoConstants::PROJECT_STATUSES as $s)<option @selected($project->status==$s)>{{ $s }}</option>@endforeach</select></section>
                <section class="col-md-2"><label class="form-label small">Importance</label><select class="form-select form-select-sm" name="business_importance">@foreach(\App\Support\PmoConstants::BUSINESS_IMPORTANCE as $imp)<option @selected($project->business_importance===$imp)>{{ $imp }}</option>@endforeach</select></section>
                <section class="col-md-2"><label class="form-label small">Progress %</label><input type="number" class="form-control form-control-sm" name="progress" value="{{ $project->progress }}" step="0.01" min="0" max="100" data-pmo-percent></section>
                </section>
                <section class="row g-2 align-items-end mt-2">
                <section class="col-md-3"><label class="form-label small">Start date</label><input type="date" class="form-control form-control-sm" name="start_date" value="{{ $project->start_date?->format('Y-m-d') }}"></section>
                <section class="col-md-3"><label class="form-label small">Planned deadline</label><input type="date" class="form-control form-control-sm" name="planned_completion_date" value="{{ $project->planned_completion_date?->format('Y-m-d') }}"></section>
                <section class="col-md-2"><button class="btn btn-primary btn-sm w-100">Save</button></section>
                </section>
            </form>
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'stages') show active @endif" id="tab-stages" role="tabpanel">
        <p class="small text-muted mb-2">Work only the <strong>current</strong> stage. Finish its tasks and risks, then an administrator approves the move to the next stage. Later stages stay hidden until then.</p>
        <section class="row g-3">
            @foreach($project->stages as $stage)
                @php
                    $stageTasks = $project->tasks->where('project_stage_id', $stage->id)->values();
                    $stageRisks = $project->risks->where('project_stage_id', $stage->id)->values();
                    $openStageRisks = $stageRisks->filter->isOpen();
                    $isCurrentStage = $stage->name === $project->current_stage || (int) $stage->id === (int) $project->current_project_stage_id;
                @endphp
                <section class="col-md-6 col-lg-4">
                    <section class="pmo-card p-3 h-100 {{ $isCurrentStage ? 'border border-primary' : '' }}">
                        <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                            <h6 class="fw-semibold mb-0">{{ $stage->name }}</h6>
                            <div class="d-flex flex-column align-items-end gap-1">
                                <span class="badge text-bg-light border">{{ $stage->status }}</span>
                                @include('partials.project-health-badge', ['health' => $stage->health ?: 'Insufficient Data'])
                            </div>
                        </div>
                        @if($isCurrentStage)
                            <p class="small text-primary mb-2"><i class="bi bi-geo-alt me-1"></i>Current stage — work these tasks and risks now</p>
                        @endif
                        <section class="pmo-progress mb-2"><span style="width:{{ $stage->progress }}%"></span></section>
                        <p class="small mb-1"><span class="text-muted">Progress:</span> {{ $stage->progress }}%</p>
                        <p class="small mb-1"><span class="text-muted">Stage health:</span> updates from this stage’s tasks, risks, and blockers</p>
                        @if($isCurrentStage)
                            <p class="small mb-1"><span class="text-muted">This stage:</span> {{ $stageTasks->count() }} tasks · {{ $openStageRisks->count() }} open risks</p>
                        @endif
                        @if($stage->planned_completion_date)
                            <p class="small mb-1"><span class="text-muted">Target:</span> {{ $stage->planned_completion_date->format('M d, Y') }}</p>
                        @endif
                        @if($stage->responsibleUser)
                            <p class="small mb-1"><span class="text-muted">Owner:</span> {{ $stage->responsibleUser->name }}</p>
                        @endif
                        @if($stage->blockers)
                            <p class="small text-warning mb-2"><i class="bi bi-exclamation-triangle me-1"></i>{{ $stage->blockers }}</p>
                        @endif

                        @if(! $isCurrentStage)
                            <p class="small text-muted mb-2">Tasks and risks for this stage stay hidden until it is the current stage.</p>
                        @elseif($stageTasks->isNotEmpty())
                            <p class="small fw-semibold mb-1 mt-2">Stage tasks</p>
                            <ul class="small mb-2 ps-3">
                                @foreach($stageTasks->take(5) as $task)
                                    <li class="mb-1">
                                        {{ $task->title }}
                                        <span class="text-muted">({{ $task->status }})</span>
                                    </li>
                                @endforeach
                                @if($stageTasks->count() > 5)
                                    <li class="text-muted">+{{ $stageTasks->count() - 5 }} more on Tasks tab</li>
                                @endif
                            </ul>
                        @endif

                        @if($isCurrentStage && $openStageRisks->isNotEmpty())
                            <p class="small fw-semibold mb-1">Stage risks</p>
                            <ul class="small mb-2 ps-3">
                                @foreach($openStageRisks->take(5) as $risk)
                                    <li class="mb-1">
                                        {{ $risk->title }}
                                        <span class="badge text-bg-light border">{{ $risk->severity }}</span>
                                        @if($risk->ai_suggested)<span class="badge text-bg-primary" style="font-size:.65rem">AI</span>@endif
                                    </li>
                                @endforeach
                                @if($openStageRisks->count() > 5)
                                    <li class="text-muted">+{{ $openStageRisks->count() - 5 }} more on Budget &amp; risks</li>
                                @endif
                            </ul>
                        @elseif($stageRisks->isEmpty() && $isCurrentStage)
                            <p class="small text-muted mb-2">No stage risks yet — run <strong>AI check</strong> after the project description is saved if intake is still pending.</p>
                        @endif

                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editStage{{ $stage->id }}">Edit stage</button>
                    </section>
                </section>
            @endforeach
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'tasks') show active @endif" id="tab-work" role="tabpanel">
        <section class="d-flex justify-content-between mb-2 flex-wrap gap-2">
            <span class="small text-muted">{{ $currentStageTasks->count() }} tasks in {{ $currentStageModel?->name ?? 'this stage' }}</span>
            <a href="{{ route('tasks.index',['project_id'=>$project->id, 'project_stage_id'=>$currentStageModel?->id]) }}" class="btn btn-sm btn-primary">Manage tasks</a>
        </section>
        <section class="pmo-card table-responsive">
            <table class="table table-compact mb-0 align-middle">
                <thead><tr><th>Code</th><th>Task</th><th>Stage</th><th>Assignee</th><th>Status</th><th>Progress</th><th>Due</th><th></th></tr></thead>
                <tbody>
                @forelse($currentStageTasks->sortBy('title') as $task)
                    @php
                        $taskStage = $project->stages->firstWhere('id', $task->project_stage_id);
                        $taskIsCurrent = $taskStage && ((int) $taskStage->id === (int) $project->current_project_stage_id || $taskStage->name === $project->current_stage);
                    @endphp
                    <tr @class(['table-warning'=>$task->isOverdue(), 'table-primary'=>$taskIsCurrent && !$task->isOverdue()])>
                        <td class="small text-muted">{{ $task->task_code }}</td>
                        <td>
                            {{ $task->title }}
                            @if($task->status === 'Blocked' && $task->blocker_reason)
                                <span class="d-block small text-danger">{{ $task->blocker_reason }}</span>
                            @endif
                        </td>
                        <td class="small">{{ $taskStage?->name ?? '—' }}</td>
                        <td class="small">{{ $task->assignee?->name ?? '—' }}</td>
                        <td>
                            {{ $task->status }}
                            @if($task->isPendingApproval())
                                <span class="badge text-bg-warning text-dark ms-1">Pending approval</span>
                            @endif
                        </td>
                        <td class="small">{{ $task->progress }}%</td>
                        <td class="small">{{ $task->due_date?->format('M d, Y') ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#editTask{{ $task->id }}">Edit</button>
                            @if($task->isPendingApproval())
                                @include('partials.work-item-approval-actions', [
                                    'item' => $task,
                                    'canApprove' => app(\App\Services\WorkItemApprovalService::class)->canApprove(auth()->user(), $project),
                                    'approveUrl' => route('tasks.approve', $task),
                                    'rejectUrl' => route('tasks.reject', $task),
                                    'returnTab' => true,
                                ])
                            @elseif($task->status !== 'Completed')
                                <form method="post" action="{{ route('tasks.status', $task) }}" class="d-inline">@csrf @method('PATCH') @include('partials.project-return-tab')
                                    <input type="hidden" name="status" value="Completed">
                                    <input type="hidden" name="progress" value="100">
                                    <button class="btn btn-sm btn-success py-0" title="{{ auth()->user()->isProjectManager() ? 'Complete now' : 'Submit for Admin/PM approval' }}">Done</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-muted">No tasks for {{ $currentStageModel?->name ?? 'the current stage' }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'charts') show active @endif" id="tab-charts" role="tabpanel">
        <section class="row g-3">
            <section class="col-lg-6">
                <section class="pmo-card p-3">
                    <h6 class="fw-semibold">Tasks by status</h6>
                    <div id="projChartTasks" style="min-height:280px"></div>
                </section>
            </section>
            <section class="col-lg-6">
                <section class="pmo-card p-3">
                    <h6 class="fw-semibold">Risk severity</h6>
                    <div id="projChartRisks" style="min-height:280px"></div>
                </section>
            </section>
            <section class="col-lg-6">
                <section class="pmo-card p-3">
                    <h6 class="fw-semibold">Budget vs actual ({{ $pmoCurrency }})</h6>
                    <div id="projChartBudget" style="min-height:280px"></div>
                </section>
            </section>
            <section class="col-lg-6">
                <section class="pmo-card p-3">
                    <h6 class="fw-semibold">Expenses by category</h6>
                    <div id="projChartExpenses" style="min-height:280px"></div>
                </section>
            </section>
            <section class="col-12">
                <section class="pmo-card p-3">
                    <h6 class="fw-semibold">Stage completion %</h6>
                    <div id="projChartStages" style="min-height:300px"></div>
                </section>
            </section>
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'money') show active @endif" id="tab-money" role="tabpanel">
        @php $budgetAi = $project->latestAiAnalysis; @endphp
        @if($budgetAi && ($budgetAi->budget_recommendation || (float) $budgetAi->budget_overrun > 0))
        <section class="alert @if(in_array($budgetAi->budget_recommendation, ['On Hold','Cancelled'], true)) alert-warning @else alert-info @endif small mb-3">
            <strong>AI budget monitoring</strong>
            @if((float) $budgetAi->budget_overrun > 0)
                — Your project has exceeded the approved budget. Therefore, the project is recommended to be placed on hold due to budget constraints.
            @endif
            <ul class="mb-0 mt-2">
                <li>Approved budget: <strong>{{ number_format((float) $budgetAi->budget_approved, 0) }} {{ $pmoCurrency }}</strong></li>
                <li>Actual expenses: <strong>{{ number_format((float) $budgetAi->budget_actual, 0) }} {{ $pmoCurrency }}</strong></li>
                <li>Remaining: <strong>{{ number_format((float) $budgetAi->budget_remaining, 0) }} {{ $pmoCurrency }}</strong></li>
                <li>Overrun: <strong>{{ number_format((float) $budgetAi->budget_overrun, 0) }} {{ $pmoCurrency }}</strong></li>
                @if($budgetAi->budget_recommendation)<li>AI recommendation: <strong>{{ $budgetAi->budget_recommendation }}</strong></li>@endif
                @if($budgetAi->budget_recommendation_reason)<li>Reason: {{ $budgetAi->budget_recommendation_reason }}</li>@endif
            </ul>
            <p class="mb-0 mt-2 text-muted">Status changes require your authorization — this is guidance only.</p>
        </section>
        @endif
        <section class="row g-3">
            <section class="col-lg-6">
                <h6 class="fw-semibold">Expenses</h6>
                <section class="pmo-card table-responsive">
                    <table class="table table-compact mb-0">
                        <thead><tr><th>Date</th><th>Description</th><th>Category</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @forelse($project->expenses as $exp)
                            <tr>
                                <td class="small">{{ $exp->expense_date->format('M d') }}</td>
                                <td>{{ $exp->description }}</td>
                                <td class="small">{{ $exp->category?->name ?? '—' }}</td>
                                <td class="text-end small">{{ number_format($exp->amount,0) }} {{ $pmoCurrency }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted small">None yet</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </section>
                <a class="small" href="{{ route('expenses.index',['project_id'=>$project->id]) }}">Add expense →</a>
            </section>
            <section class="col-lg-6">
                <h6 class="fw-semibold">{{ $currentStageModel?->name ?? 'Current stage' }} risks</h6>
                <p class="small text-muted mb-2">Open: <strong>{{ $currentStageRisks->filter->isOpen()->count() }}</strong> · Resolved: <strong>{{ $currentStageRisks->filter(fn($r)=>in_array($r->status,['Resolved','Closed'],true))->count() }}</strong></p>
                @forelse(collect([$currentStageRisks])->filter(fn ($rows) => $rows->isNotEmpty()) as $stageRisks)
                    <section class="pmo-card mb-2 border border-primary">
                        <div class="px-3 pt-2 pb-1 d-flex justify-content-between align-items-center">
                            <p class="small fw-semibold mb-0">{{ $currentStageModel?->name ?? 'Current stage' }} <span class="badge text-bg-primary ms-1">Current</span></p>
                            <span class="small text-muted">{{ $stageRisks->filter->isOpen()->count() }} open</span>
                        </div>
                        <section class="table-responsive">
                            <table class="table table-compact mb-0">
                                <thead><tr><th>Code</th><th>Title</th><th>Severity</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                @foreach($stageRisks->sortByDesc(fn($r)=>$r->isOpen()) as $risk)
                                    <tr @class(['table-success'=>in_array($risk->status,['Resolved','Closed'],true), 'table-warning'=>$risk->isPendingApproval()])>
                                        <td class="small text-muted">{{ $risk->risk_code }}</td>
                                        <td>
                                            {{ $risk->title }}
                                            @if($risk->ai_suggested)<span class="badge text-bg-primary ms-1" style="font-size:.65rem">AI</span>@endif
                                        </td>
                                        <td>{{ $risk->severity }}</td>
                                        <td class="small">
                                            {{ $risk->status }}
                                            @if($risk->isPendingApproval())
                                                <span class="badge text-bg-warning text-dark ms-1">Pending</span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-link py-0" data-bs-toggle="modal" data-bs-target="#editRisk{{ $risk->id }}">Edit</button>
                                            @if($risk->isPendingApproval())
                                                @include('partials.work-item-approval-actions', [
                                                    'item' => $risk,
                                                    'canApprove' => app(\App\Services\WorkItemApprovalService::class)->canApprove(auth()->user(), $project),
                                                    'approveUrl' => route('risks.approve', $risk),
                                                    'rejectUrl' => route('risks.reject', $risk),
                                                    'returnTab' => true,
                                                ])
                                            @elseif(!in_array($risk->status, ['Resolved','Closed'], true))
                                                <form method="post" action="{{ route('risks.status', $risk) }}" class="d-inline">@csrf @method('PATCH') @include('partials.project-return-tab')
                                                    <input type="hidden" name="status" value="Resolved">
                                                    <button class="btn btn-sm btn-success py-0" title="{{ auth()->user()->isProjectManager() ? 'Resolve now' : 'Submit for Admin/PM approval' }}">Resolve</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </section>
                    </section>
                @empty
                    <section class="pmo-card p-3 text-muted small">None yet</section>
                @endforelse
                <a class="small" href="{{ route('risks.index', ['project_id' => $project->id, 'project_stage_id' => $currentStageModel?->id]) }}">Open risks page →</a>
            </section>
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'alerts') show active @endif" id="tab-alerts" role="tabpanel">
        <section class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <span class="small text-muted">AI updates, risks, blockers, and deadline warnings for this project</span>
            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary">View all notifications</a>
        </section>
        <section class="pmo-card pmo-notify-page-list">
            @forelse($projectNotifications as $n)
                <section class="pmo-notify-page-row @if(!$n->is_read) is-unread @endif">
                    @include('partials.notification-item', ['notification' => $n, 'returnTab' => 'alerts'])
                </section>
            @empty
                <section class="p-4 text-center text-muted small">No alerts for this project yet. They appear here when AI refreshes, risks are added, or deadlines are at risk.</section>
            @endforelse
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'activity') show active @endif" id="tab-activity" role="tabpanel">
        <section class="pmo-card">
            <ul class="list-group list-group-flush">
                @forelse($activities as $log)
                    <li class="list-group-item small">
                        <span class="text-muted">{{ $log->created_at->diffForHumans() }}</span>
                        — {{ $log->action }}
                        @if($log->description)
                            <span class="d-block text-muted">{{ $log->description }}</span>
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-muted small">No activity logged yet.</li>
                @endforelse
            </ul>
        </section>
    </section>

    <section class="tab-pane fade @if($activeProjectTab === 'ai') show active @endif" id="tab-ai" role="tabpanel">
        @php $latestAi = $project->latestAiAnalysis; $temporal = $latestAi?->temporal_insights ?? []; @endphp
        @include('partials.project-analyze-worklist', ['phaseGuidance' => $phaseGuidance, 'project' => $project])
        @if(empty($phaseGuidance['priority_worklist']['risk_total']) && empty($phaseGuidance['priority_worklist']['task_total']))
            <section class="pmo-card p-3 mb-3 small text-muted">No open risks or tasks to analyze for this stage. Add tasks linked to <strong>{{ $phaseGuidance['current_phase'] ?? $project->current_stage }}</strong> or run <strong>AI check</strong>.</section>
        @endif
        @if($latestAi)
            <section class="row g-3 mb-3">
                <section class="col-md-4">
                    <section class="pmo-card p-3 h-100 border-start border-4 border-secondary">
                        <h6 class="fw-semibold small text-uppercase text-muted">Past</h6>
                        <p class="small mb-0">{{ $temporal['past'] ?? 'No prior AI snapshot yet — baseline captured on first refresh.' }}</p>
                    </section>
                </section>
                <section class="col-md-4">
                    <section class="pmo-card p-3 h-100 border-start border-4 border-primary">
                        <h6 class="fw-semibold small text-uppercase text-muted">Current</h6>
                        @if(!empty($temporal['understanding']))
                            <p class="small mb-1 text-muted"><strong>Understanding:</strong> {{ $temporal['understanding'] }}</p>
                        @endif
                        <p class="small mb-1">{{ $temporal['current'] ?? ($latestAi->priority_reason ?: $latestAi->analysis) }}</p>
                        <p class="small mb-0 text-muted">Health: <strong>{{ $project->effectiveHealth() }}</strong> · Risk: <strong>{{ $latestAi->risk_level }}</strong>
                            @if($latestAi->priority_rank) · Portfolio rank #{{ $latestAi->priority_rank }}@endif
                        </p>
                    </section>
                </section>
                <section class="col-md-4">
                    <section class="pmo-card p-3 h-100 border-start border-4 border-success">
                        <h6 class="fw-semibold small text-uppercase text-muted">Future outlook</h6>
                        <p class="small mb-0">{{ $temporal['future'] ?? 'Run activity or wait for the next auto-refresh to generate a forecast.' }}</p>
                    </section>
                </section>
            </section>
            @if(is_array($latestAi->changes_detected) && count($latestAi->changes_detected))
                <section class="pmo-card p-3 mb-3">
                    <h6 class="fw-semibold small">Changes since last AI review</h6>
                    <ul class="small mb-0 ps-3">
                        @foreach($latestAi->changes_detected as $change)
                            <li>{{ $change }}</li>
                        @endforeach
                    </ul>
                    @if($latestAi->change_trigger)
                        <p class="small text-muted mb-0 mt-2">Last trigger: {{ str_replace('_', ' ', $latestAi->change_trigger) }} · {{ $latestAi->created_at->diffForHumans() }}</p>
                    @endif
                </section>
            @endif
            @include('partials.project-stage-playbook', ['phaseGuidance' => $phaseGuidance, 'project' => $project])
            @if(is_array($temporal['suggested_risks'] ?? null) && count($temporal['suggested_risks']))
                <section class="pmo-card p-3 mb-3">
                    <p class="small fw-semibold mb-1">Suggested risks</p>
                    <p class="small text-muted mb-2">Not added to the risk register. These are watch-items, including later phases such as Testing and Review. Add one yourself only if you want to track it.</p>
                    <ul class="small mb-0 ps-3">
                        @foreach($temporal['suggested_risks'] as $suggestion)
                            @if(is_array($suggestion) && !empty($suggestion['title']))
                                <li class="mb-1"><strong>{{ $suggestion['title'] }}</strong>@if(!empty($suggestion['severity'])) <span class="text-muted">({{ $suggestion['severity'] }})</span>@endif @if(!empty($suggestion['reason'])) — {{ $suggestion['reason'] }}@endif</li>
                            @endif
                        @endforeach
                    </ul>
                </section>
            @endif
            @if($latestAi->recommended_actions)
                <section class="pmo-card p-3 mb-3">
                    <p class="small fw-semibold mb-1">Recommended actions</p>
                    <p class="small mb-0 text-muted">{{ is_array($latestAi->recommended_actions) ? implode(' · ', $latestAi->recommended_actions) : $latestAi->recommended_actions }}</p>
                </section>
            @endif
            @if($aiHistory->count() > 1)
                <section class="pmo-card p-3 mb-3">
                    <h6 class="fw-semibold small mb-2">AI refresh history</h6>
                    <section class="table-responsive">
                        <table class="table table-compact mb-0 small">
                            <thead><tr><th>When</th><th>Trigger</th><th>Health</th><th>Summary</th></tr></thead>
                            <tbody>
                            @foreach($aiHistory as $row)
                                <tr @class(['table-light' => $latestAi && $row->id === $latestAi->id])>
                                    <td>{{ $row->created_at->format('M d, H:i') }}</td>
                                    <td>{{ $row->change_trigger ? str_replace('_', ' ', $row->change_trigger) : ($row->run?->trigger ?? '—') }}</td>
                                    <td>{{ $row->project_health }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($row->temporal_insights['current'] ?? $row->priority_reason ?? $row->analysis, 80) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </section>
                </section>
            @endif
        @else
            <p class="text-muted small">Add tasks or update the project — AI will refresh automatically when <code>{{ $pmoAiKeyName ?? 'GROQ_API_KEY' }}</code> is set, or tap <strong>AI check</strong> for a full portfolio analysis.</p>
        @endif
        <section class="pmo-card p-3 border-primary border-opacity-25">
            <p class="small mb-2"><i class="bi bi-chat-dots me-1"></i><strong>Project AI chat</strong> opens from the chat button at the bottom-right. Answers are limited to <strong>{{ $project->project_code }}</strong> only.</p>
            <button type="button" class="btn btn-sm btn-outline-primary pmo-assistant-chat-open"><i class="bi bi-chat-dots-fill me-1"></i>Open chat</button>
        </section>
    </section>
</section>
</div>

@foreach($project->tasks as $task)
    @include('partials.task-edit-modal', ['task' => $task, 'users' => $users, 'projectStages' => $project->stages])
@endforeach
@foreach($project->risks as $risk)
    @include('partials.risk-edit-modal', ['risk' => $risk])
@endforeach
@foreach($project->stages as $stage)
<section class="modal fade" id="editStage{{ $stage->id }}" tabindex="-1">
    <section class="modal-dialog"><section class="modal-content">
        <form method="post" action="{{ route('stages.update', $stage) }}">@csrf @method('PUT') @include('partials.project-return-tab')
            <section class="modal-header">
                <h5 class="modal-title">Edit stage — {{ $stage->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </section>
            <section class="modal-body">
                <label class="form-label small">Status</label>
                <select class="form-select mb-2" name="status" required>
                    @foreach(['Not Started', 'In Progress', 'Blocked', 'Completed'] as $st)
                        <option @selected($stage->status === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <label class="form-label small">Progress %</label>
                <label class="form-label small">Progress % <span class="text-muted">(0–100)</span></label>
                <input class="form-control mb-2" type="number" name="progress" value="{{ $stage->progress }}" step="0.01" min="0" max="100" required data-pmo-percent>
                <input type="hidden" name="name" value="{{ $stage->name }}">
                <label class="form-label small">Blockers (clear to unblock)</label>
                <textarea class="form-control" name="blockers" rows="3" placeholder="What is stopping this stage?">{{ $stage->blockers }}</textarea>
                <p class="small text-muted mt-2 mb-0">Set to Completed at 100% to move the project toward the next phase.</p>
            </section>
            <section class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary">Save stage</button>
            </section>
        </form>
    </section></section>
</section>
@endforeach

@endsection

@push('scripts')
<script>
(function () {
    const tabRoot = document.querySelector('.pmo-project-tabs');
    const tabNav = document.getElementById('pmoProjectTabs');
    if (tabRoot && tabNav) {
        function syncProjectReturnTab(slug) {
            tabRoot.dataset.activeTab = slug;
            document.querySelectorAll('.pmo-project-page .js-project-return-tab, .pmo-project-page input[name="return_tab"]').forEach(function (input) {
                input.value = slug;
            });
        }

        function setTabQuery(slug) {
            const url = new URL(window.location.href);
            if (slug === 'overview') {
                url.searchParams.delete('tab');
            } else {
                url.searchParams.set('tab', slug);
            }
            window.history.replaceState({}, '', url);
            syncProjectReturnTab(slug);
        }

        function openProjectTab(slug) {
            const navBtn = tabNav.querySelector('[data-project-tab="' + slug + '"]');
            if (!navBtn || typeof bootstrap === 'undefined') {
                return;
            }
            bootstrap.Tab.getOrCreateInstance(navBtn).show();
            setTabQuery(slug);
            tabRoot.scrollIntoView({ behavior: 'smooth', block: 'start' });
            const paneId = navBtn.getAttribute('data-bs-target');
            if (paneId) {
                const pane = document.querySelector(paneId);
                if (pane) {
                    window.setTimeout(function () {
                        pane.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }, 150);
                }
            }
        }

        const projectPage = document.querySelector('.pmo-project-page');
        if (projectPage) {
            projectPage.addEventListener('click', function (event) {
                const chip = event.target.closest('[data-open-tab]');
                if (!chip || !projectPage.contains(chip)) {
                    return;
                }
                event.preventDefault();
                openProjectTab(chip.dataset.openTab);
            });
        }

        tabNav.addEventListener('shown.bs.tab', function (event) {
            const btn = event.target;
            if (btn && btn.dataset.projectTab) {
                setTabQuery(btn.dataset.projectTab);
            }
        });

        document.querySelectorAll('.pmo-project-page form').forEach(function (form) {
            form.addEventListener('submit', function () {
                const active = tabRoot.dataset.activeTab || 'overview';
                let input = form.querySelector('input[name="return_tab"]');
                if (!input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'return_tab';
                    input.className = 'js-project-return-tab';
                    form.appendChild(input);
                }
                input.value = active;
            });
        });

        syncProjectReturnTab(tabRoot.dataset.activeTab || 'overview');
    }
})();
</script>
<script>
(function () {
    const chartFont = { fontFamily: 'Inter, sans-serif' };
    const tasksByStatus = @json($chartTasks->map(fn($c, $s) => ['label' => $s, 'value' => $c])->values());
    const stages = @json($chartStages);
    const expenses = @json($chartExpenses);
    const budget = @json($chartBudget);
    const riskSev = @json($chartRiskSeverity->map(fn($c, $s) => ['label' => $s, 'value' => $c])->values());

    function donut(el, data) {
        if (!el || !data.length) return;
        new ApexCharts(el, {
            chart: { type: 'donut', height: 260, ...chartFont },
            labels: data.map(d => d.label),
            series: data.map(d => d.value),
            legend: { position: 'bottom', fontSize: '12px' },
            colors: ['#2563EB', '#10B981', '#F59E0B', '#EF4444', '#64748B', '#8B5CF6']
        }).render();
    }

    function barCategories(el, categories, series, height) {
        if (!el || !categories.length) return;
        new ApexCharts(el, {
            chart: { type: 'bar', height: height || 280, toolbar: { show: false }, ...chartFont },
            plotOptions: { bar: { borderRadius: 4 } },
            xaxis: { categories: categories },
            series: [{ name: series.name, data: series.data }],
            colors: ['#2563EB']
        }).render();
    }

    donut(document.querySelector('#projChartTasksMini'), tasksByStatus);
    donut(document.querySelector('#projChartTasks'), tasksByStatus);
    donut(document.querySelector('#projChartRisks'), riskSev);

    if (stages.length) {
        const names = stages.map(s => s.name);
        const prog = stages.map(s => s.progress);
        barCategories(document.querySelector('#projChartStagesMini'), names, { name: '%', data: prog });
        barCategories(document.querySelector('#projChartStages'), names, { name: 'Progress %', data: prog }, 300);
    }

    const budgetEl = document.querySelector('#projChartBudget');
    if (budgetEl) {
        new ApexCharts(budgetEl, {
            chart: { type: 'bar', height: 280, toolbar: { show: false }, ...chartFont },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
            xaxis: { categories: ['Estimated', 'Actual'] },
            series: [{ name: '{{ $pmoCurrency }}', data: [budget.estimated, budget.actual] }],
            colors: ['#3B82F6', '#1D4ED8']
        }).render();
    }

    const expEntries = Object.entries(expenses);
    const expEl = document.querySelector('#projChartExpenses');
    if (expEl && expEntries.length) {
        new ApexCharts(expEl, {
            chart: { type: 'bar', height: 280, toolbar: { show: false }, ...chartFont },
            plotOptions: { bar: { borderRadius: 4 } },
            xaxis: { categories: expEntries.map(e => e[0]) },
            series: [{ name: 'Amount', data: expEntries.map(e => e[1]) }],
            colors: ['#10B981']
        }).render();
    }

})();
</script>
@endpush