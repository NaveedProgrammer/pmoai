@extends('layouts.app')
@section('title','Risks & Issues')
@section('topbar-title','Risks')
@section('content')
@include('partials.page-header', [
    'title' => 'Risks & Issues',
    'subtitle' => 'Filter by project and stage. Resolve AI-suggested items with Edit / Resolve. Resolved rows turn green.',
])

<form class="row g-2 mb-3" method="get">
    <section class="col-md-4">
        <select class="form-select form-select-sm" name="project_id" onchange="this.form.querySelector('[name=project_stage_id]').value=''; this.form.submit()">
            <option value="">All projects</option>
            @foreach($projects as $p)
                <option value="{{ $p->id }}" @selected(request('project_id')==$p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-4">
        <select class="form-select form-select-sm" name="project_stage_id" onchange="this.form.submit()" @disabled(!$stages->count())>
            <option value="">{{ $stages->count() ? 'All stages' : 'Select a project for stages' }}</option>
            @foreach($stages as $stage)
                <option value="{{ $stage->id }}" @selected(request('project_stage_id')==$stage->id)>{{ $stage->name }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-3">
        <select class="form-select form-select-sm" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(\App\Support\PmoConstants::RISK_STATUSES as $s)
                <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-1">
        <button class="btn btn-sm btn-outline-primary w-100">Go</button>
    </section>
</form>

<section class="pmo-card p-3 mb-3">
    <form class="row g-2" method="post" action="{{ route('risks.store') }}">@csrf
        <section class="col-md-3">
            <select class="form-select" name="project_id" required>
                @foreach($projects as $p)
                    <option value="{{ $p->id }}" @selected(request('project_id')==$p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </section>
        <section class="col-md-3">
            <select class="form-select" name="project_stage_id">
                <option value="">Stage (optional)</option>
                @foreach($stages as $stage)
                    <option value="{{ $stage->id }}" @selected(request('project_stage_id')==$stage->id)>{{ $stage->name }}</option>
                @endforeach
            </select>
        </section>
        <section class="col-md-3"><input class="form-control" name="title" placeholder="Title" required></section>
        <section class="col-md-2">
            <select class="form-select" name="severity">
                @foreach(\App\Support\PmoConstants::RISK_SEVERITY as $s)<option>{{ $s }}</option>@endforeach
            </select>
        </section>
        <section class="col-md-1"><button class="btn btn-primary w-100">Add</button></section>
    </form>
    @if(!$stages->count())
        <p class="small text-muted mb-0 mt-2">Tip: choose a project in the filter above to attach a new risk to a stage.</p>
    @endif
</section>

@php
    $grouped = $risks->getCollection()->groupBy(fn ($risk) => $risk->stage?->name ?: 'No stage linked');
@endphp

@forelse($grouped as $stageName => $stageRisks)
<section class="mb-3">
    <h2 class="h6 fw-semibold mb-2">
        <i class="bi bi-layers me-1 text-primary"></i>{{ $stageName }}
        <span class="text-muted fw-normal small">({{ $stageRisks->count() }} on this page)</span>
    </h2>
    <section class="pmo-card table-responsive">
        <table class="table table-compact mb-0 align-middle">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Project</th>
                    <th>Title</th>
                    <th>Severity</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($stageRisks as $risk)
            <tr @class(['table-success'=>in_array($risk->status,['Resolved','Closed'],true), 'table-warning'=>$risk->isPendingApproval()])>
                <td>{{ $risk->risk_code }}</td>
                <td>{{ $risk->project?->project_code }}</td>
                <td>
                    {{ $risk->title }}
                    @if($risk->ai_suggested)<span class="badge text-bg-primary ms-1" style="font-size:.65rem">AI</span>@endif
                    @if($risk->description)<span class="d-block small text-muted">{{ \Illuminate\Support\Str::limit($risk->description, 120) }}</span>@endif
                </td>
                <td>{{ $risk->severity }}</td>
                <td>
                    <span class="pmo-badge badge-health-default">{{ $risk->status }}</span>
                    @if($risk->isPendingApproval())
                        <span class="badge text-bg-warning text-dark ms-1">Pending</span>
                    @endif
                </td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editRisk{{ $risk->id }}">Edit</button>
                    @if($risk->isPendingApproval() && $risk->project)
                        @include('partials.work-item-approval-actions', [
                            'item' => $risk,
                            'canApprove' => app(\App\Services\WorkItemApprovalService::class)->canApprove(auth()->user(), $risk->project),
                            'approveUrl' => route('risks.approve', $risk),
                            'rejectUrl' => route('risks.reject', $risk),
                        ])
                    @elseif(!in_array($risk->status, ['Resolved','Closed'], true))
                        <form method="post" action="{{ route('risks.status', $risk) }}" class="d-inline">@csrf @method('PATCH')
                            <input type="hidden" name="status" value="Resolved">
                            <button class="btn btn-sm btn-success">Resolve</button>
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
<section class="pmo-card p-4 text-muted small">No risks match these filters.</section>
@endforelse

{{ $risks->links() }}
@foreach($risks as $risk)
    @include('partials.risk-edit-modal', ['risk' => $risk])
@endforeach
@endsection
