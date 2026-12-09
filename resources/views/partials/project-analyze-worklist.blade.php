@php
    $worklist = $phaseGuidance['priority_worklist'] ?? null;
    $phaseLabel = $phaseGuidance['current_phase'] ?? ($project->current_stage ?? 'current phase');
    $projectIsClosed = in_array($project->status, ['Completed', 'Cancelled'], true)
        || !empty($phaseGuidance['is_project_complete']);
@endphp
@if($projectIsClosed)
<section class="pmo-card p-3 mb-3 small text-muted">
    <p class="fw-semibold text-success mb-1"><i class="bi bi-check-circle me-1"></i> Project closed</p>
    <p class="mb-0">No analyze worklist — delivery is complete. @if($project->status === 'Completed')<a href="{{ route('projects.completion-report', $project) }}">Completion report</a>@endif</p>
</section>
@elseif($worklist && (($worklist['risk_total'] ?? 0) > 0 || ($worklist['task_total'] ?? 0) > 0))
<section class="pmo-card p-3 mb-3 pmo-analyze-worklist">
    <section class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <p class="small fw-semibold text-muted text-uppercase mb-0" style="letter-spacing:.05em">Analyze</p>
            <h6 class="fw-semibold mb-0">Next to finish <strong>{{ $phaseLabel }}</strong></h6>
        </div>
        <span class="small text-muted">{{ $worklist['risk_total'] }} risk(s) · {{ $worklist['task_total'] }} task(s)
            @if(($worklist['tasks_scope'] ?? '') === 'all_open_project_tasks') (all open — none linked to {{ $phaseLabel }}) @else in {{ $phaseLabel }} @endif
        </span>
    </section>

    <section class="row g-3">
        <section class="col-lg-6">
            <p class="small fw-semibold mb-2"><i class="bi bi-shield-exclamation text-warning me-1"></i> Risks — priority order</p>
            @php $riskGroups = $worklist['risks_by_priority'] ?? []; @endphp
            @if(($worklist['risk_total'] ?? 0) === 0)
                <p class="small text-muted mb-0">No open risks.</p>
            @else
                @foreach(['Critical', 'High', 'Medium', 'Low'] as $severity)
                    @if(empty($riskGroups[$severity]))
                        @continue
                    @endif
                    <section class="mb-2">
                        <span class="badge @if($severity==='Critical' || $severity==='High') text-bg-danger @elseif($severity==='Medium') text-bg-warning text-dark @else text-bg-secondary @endif mb-1">{{ $severity }}</span>
                        <ul class="list-unstyled small mb-0 ps-1">
                            @foreach($riskGroups[$severity] as $risk)
                                <li class="mb-1 d-flex gap-2 align-items-start">
                                    <span class="text-muted">{{ $risk['code'] }}</span>
                                    <span><strong>Resolve risk</strong> — {{ $risk['title'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            @endif
        </section>

        <section class="col-lg-6">
            <p class="small fw-semibold mb-2"><i class="bi bi-check2-square text-primary me-1"></i> Tasks — priority order</p>
            @php $taskGroups = $worklist['tasks_by_priority'] ?? []; @endphp
            @if(($worklist['task_total'] ?? 0) === 0)
                <p class="small text-muted mb-0">No open tasks linked to this stage. Assign tasks to {{ $phaseLabel }} on the Tasks tab.</p>
            @else
                @foreach(['Blocked', 'Critical', 'High', 'Medium', 'Low'] as $bucket)
                    @if(empty($taskGroups[$bucket]))
                        @continue
                    @endif
                    <section class="mb-2">
                        <span class="badge @if($bucket==='Blocked') text-bg-danger @elseif($bucket==='Critical' || $bucket==='High') text-bg-primary @elseif($bucket==='Medium') text-bg-info text-dark @else text-bg-light text-dark border @endif mb-1">
                            @if($bucket === 'Blocked') Blocked @else {{ $bucket }} priority @endif
                        </span>
                        <ul class="list-unstyled small mb-0 ps-1">
                            @foreach($taskGroups[$bucket] as $task)
                                <li class="mb-1">
                                    <strong>{{ $task['status'] === 'Blocked' ? 'Unblock' : 'Complete' }} task:</strong> {{ $task['title'] }}
                                    <span class="d-block text-muted">{{ $task['code'] }}
                                        @if(!empty($task['due_date'])) · due {{ $task['due_date'] }}@endif
                                        @if(!empty($task['is_overdue'])) · <span class="text-danger">overdue</span>@endif
                                        @if(!empty($task['assignee'])) · {{ $task['assignee'] }}@endif
                                    </span>
                                    @if(!empty($task['blocker_reason']))
                                        <span class="d-block text-danger small">{{ $task['blocker_reason'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            @endif
        </section>
    </section>
</section>
@endif