@extends('layouts.app')
@section('title','Project Tasks')
@section('topbar-title','Tasks')
@section('content')
@include('partials.page-header', [
    'title' => 'Tasks',
    'subtitle' => 'Filter by project and stage. Edit status or click Done to complete. Changes update project progress and can trigger AI.',
    'actions' => '<a href="'.route('tasks.index').'" class="btn btn-sm '.(!request()->routeIs('tasks.my') ? 'btn-primary' : 'btn-outline-secondary').'">All</a><a href="'.route('tasks.my').'" class="btn btn-sm btn-outline-secondary">Mine</a><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal"><i class="bi bi-plus-lg me-1"></i>Add</button>',
])
<form class="row g-2 mb-3" method="get">
    <section class="col-md-3">
        <select class="form-select form-select-sm" name="project_id" onchange="this.form.querySelector('[name=project_stage_id]').value=''; this.form.submit()">
            <option value="">All projects</option>
            @foreach($projects as $p)
                <option value="{{ $p->id }}" @selected(request('project_id')==$p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-3">
        <select class="form-select form-select-sm" name="project_stage_id" onchange="this.form.submit()" @disabled(!$stages->count())>
            <option value="">{{ $stages->count() ? 'All stages' : 'Select a project for stages' }}</option>
            @foreach($stages as $stage)
                <option value="{{ $stage->id }}" @selected(request('project_stage_id')==$stage->id)>{{ $stage->name }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-2">
        <select class="form-select form-select-sm" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(\App\Support\PmoConstants::TASK_STATUSES as $s)
                <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-3">
        <input class="form-control form-control-sm" type="search" name="search" value="{{ request('search') }}" placeholder="Search task title">
    </section>
    <section class="col-md-1">
        <button class="btn btn-sm btn-outline-primary w-100">Go</button>
    </section>
</form>
<section class="pmo-card table-responsive">
<table class="table table-compact mb-0">
    <thead>
        <tr>
            <th>Task</th>
            <th>Project</th>
            <th>Stage</th>
            <th>Status</th>
            <th>Due</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
@forelse($tasks as $task)
<tr class="@if($task->isOverdue()) table-warning @endif">
    <td>{{ $task->title }}</td>
    <td class="small">{{ $task->project?->name }}</td>
    <td class="small">{{ $task->stage?->name ?? '—' }}</td>
    <td>
        {{ $task->status }}
        @if($task->isPendingApproval())
            <span class="badge text-bg-warning text-dark ms-1">Pending approval</span>
        @endif
    </td>
    <td>{{ $task->due_date?->format('M d') ?? '—' }}</td>
    <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#editTask{{ $task->id }}">Edit</button>
        @if($task->isPendingApproval() && $task->project)
            @include('partials.work-item-approval-actions', [
                'item' => $task,
                'canApprove' => app(\App\Services\WorkItemApprovalService::class)->canApprove(auth()->user(), $task->project),
                'approveUrl' => route('tasks.approve', $task),
                'rejectUrl' => route('tasks.reject', $task),
            ])
        @elseif($task->status !== 'Completed')
            <form method="post" action="{{ route('tasks.status', $task) }}" class="d-inline">@csrf @method('PATCH')
                <input type="hidden" name="status" value="Completed">
                <input type="hidden" name="progress" value="100">
                <button class="btn btn-sm btn-success">Done</button>
            </form>
        @endif
    </td>
</tr>
@empty
<tr><td colspan="6" class="text-muted">No tasks match these filters.</td></tr>
@endforelse
</tbody>
</table>
</section>
{{ $tasks->links() }}

<section class="modal fade" id="taskModal"><section class="modal-dialog"><section class="modal-content"><form method="post" action="{{ route('tasks.store') }}">@csrf
<section class="modal-header"><h5 class="modal-title">New Task</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></section>
<section class="modal-body">
<select class="form-select mb-2" name="project_id" required>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
<input class="form-control mb-2" name="title" placeholder="Title" required>
<input class="form-control mb-2" type="date" name="due_date">
<select class="form-select" name="status">@foreach(\App\Support\PmoConstants::TASK_STATUSES as $s)<option>{{ $s }}</option>@endforeach</select>
</section>
<section class="modal-footer"><button class="btn btn-primary">Save</button></section>
</form></section></section></section>
@foreach($tasks as $task)
    @include('partials.task-edit-modal', ['task' => $task])
@endforeach
@endsection
