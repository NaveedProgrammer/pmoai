@if(!empty($phaseGuidance) && !empty($phaseGuidance['current_phase']))
@php
    $playbookBorder = !empty($phaseGuidance['is_project_complete'])
        ? 'border-success'
        : (!empty($phaseGuidance['is_current_phase_blocked'])
            ? 'border-danger'
            : (!empty($phaseGuidance['ready_for_next_phase']) ? 'border-success' : 'border-primary'));
    $stepCount = count($phaseGuidance['playbook_steps'] ?? []);
@endphp
<section class="pmo-stage-playbook mb-4 {{ $playbookBorder }}">
    <header class="pmo-stage-playbook__head">
        <div>
            <span class="ai-pill ai-pill--glow mb-2"><i class="bi bi-signpost-split"></i> Stage playbook</span>
            <h2 class="h6 fw-bold mb-1">{{ $phaseGuidance['headline'] ?? $phaseGuidance['current_phase'] }}</h2>
            <p class="small text-muted mb-0">
                <strong>{{ $phaseGuidance['current_phase'] }}</strong>
                · {{ number_format($phaseGuidance['current_phase_progress_percent'] ?? 0, 1) }}%
                · {{ $phaseGuidance['current_phase_status'] ?? '—' }}
                @if(!empty($phaseGuidance['next_phase']))
                    · Next: <strong>{{ $phaseGuidance['next_phase'] }}</strong>
                @endif
            </p>
        </div>
        @if(!empty($phaseGuidance['is_project_complete']))
            <span class="badge text-bg-success">Project complete</span>
        @elseif(!empty($phaseGuidance['ready_for_next_phase']))
            <span class="badge text-bg-success">Ready for next phase</span>
        @elseif(!empty($phaseGuidance['is_current_phase_blocked']))
            <span class="badge text-bg-danger">Stage blocked</span>
        @endif
    </header>

    @if(!empty($phaseGuidance['is_project_complete']))
        <div class="pmo-stage-playbook__banner pmo-stage-playbook__banner--success">
            <p class="small mb-2 mb-md-0">{{ $phaseGuidance['post_close_note'] ?? 'This project is closed — no stage playbook steps remain.' }}</p>
            @if(in_array($project->status, ['Completed'], true))
                <a href="{{ route('projects.completion-report', $project) }}" class="btn btn-sm btn-success">Completion report</a>
            @endif
        </div>
    @else
        <div class="row g-3 pmo-stage-playbook__grid">
            @if(!empty($phaseGuidance['how_to_move_forward']))
            <div class="col-lg-6">
                <div class="pmo-playbook-panel h-100">
                    <p class="pmo-playbook-panel__title">
                        <i class="bi bi-arrow-right-circle"></i>
                        How to move forward
                        @if(!empty($phaseGuidance['next_phase']))
                            <span class="fw-normal text-muted">→ {{ $phaseGuidance['next_phase'] }}</span>
                        @endif
                    </p>
                    <ol class="small mb-0 ps-3 pmo-playbook-panel__list">
                        @foreach($phaseGuidance['how_to_move_forward'] as $step)
                            <li class="mb-1">{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>
            @endif

            @php
                $aiSteps = $project->latestAiAnalysis?->recommended_actions ?? [];
                $aiSteps = is_array($aiSteps) ? array_slice($aiSteps, 0, 4) : [];
            @endphp
            @if($aiSteps !== [])
            <div class="col-lg-{{ !empty($phaseGuidance['how_to_move_forward']) ? '6' : '12' }}">
                <div class="pmo-playbook-panel pmo-playbook-panel--ai h-100">
                    <p class="pmo-playbook-panel__title"><i class="bi bi-stars"></i> AI follow-ups</p>
                    <ul class="small mb-0 ps-3 pmo-playbook-panel__list">
                        @foreach($aiSteps as $action)
                            <li class="mb-1">{{ $action }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif
        </div>

        @if(!empty($phaseGuidance['playbook_steps']))
        <div class="pmo-stage-playbook__steps mt-3">
            <p class="pmo-section-eyebrow mb-2">Do this in order <span class="text-muted fw-normal">({{ $stepCount }} steps)</span></p>
            <div class="pmo-playbook-step-cards">
                @foreach($phaseGuidance['playbook_steps'] as $idx => $item)
                <article class="pmo-playbook-step-card">
                    <span class="pmo-playbook-step-card__num">{{ $idx + 1 }}</span>
                    <div class="pmo-playbook-step-card__body">
                        <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                            @if(($item['kind'] ?? '') === 'risk')
                                <span class="badge text-bg-warning text-dark">Risk</span>
                            @elseif(($item['kind'] ?? '') === 'task')
                                <span class="badge text-bg-info text-dark">Task</span>
                            @elseif(($item['kind'] ?? '') === 'blocker')
                                <span class="badge text-bg-danger">Blocker</span>
                            @elseif(($item['kind'] ?? '') === 'gate')
                                <span class="badge text-bg-success">Next phase</span>
                            @endif
                            <span class="fw-semibold small">{{ $item['text'] ?? '' }}</span>
                        </div>
                        @if(!empty($item['detail']))
                            <p class="small text-muted mb-0">{{ $item['detail'] }}</p>
                        @endif
                    </div>
                </article>
                @endforeach
            </div>
        </div>
        @endif
    @endif

    <footer class="pmo-stage-playbook__foot">
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="tab" data-bs-target="#tab-work">Tasks</button>
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="tab" data-bs-target="#tab-money">Risks</button>
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="tab" data-bs-target="#tab-stages">Stages</button>
        <a href="{{ route('stages.index', ['project_id' => $project->id]) }}" class="btn btn-sm btn-light border">All stages</a>
    </footer>
</section>
@endif