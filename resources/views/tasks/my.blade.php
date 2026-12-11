@extends('layouts.app')
@section('title','My Tasks')
@section('content')
@include('partials.page-header', [
    'title' => 'My Tasks',
    'subtitle' => 'Tasks assigned to you — filter by project and stage.',
    'actions' => '<a href="'.route('tasks.index').'" class="btn btn-sm btn-outline-secondary">All tasks</a>',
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
            @foreach(\App\Support\PmoConstants::TASK_STATUSES as $s)
                <option value="{{ $s }}" @selected(request('status')===$s)>{{ $s }}</option>
            @endforeach
        </select>
    </section>
    <section class="col-md-1">
        <button class="btn btn-sm btn-outline-primary w-100">Go</button>
    </section>
</form>
<section class="pmo-card table-responsive">
<table class="table table-compact mb-0 align-middle">
    <thead>
        <tr>
            <th>Task</th>
            <th>Project</th>
            <th>Stage</th>
            <th>Status</th>
            <th>Due</th>
            <th class="text-end">Actions</th>
        </tr>
    </thead>
    <tbody>
@forelse($tasks as $task)
<tr @class(['table-warning'=>$task->isOverdue()])>
    <td>{{ $task->title }}</td>
    <td>{{ $task->project?->name }}</td>
    <td class="small">{{ $task->stage?->name ?? '—' }}</td>
    <td>
        {{ $task->status }}
        @if($task->isPendingApproval())
            <span class="badge text-bg-warning text-dark ms-1">Pending approval</span>
        @endif
    </td>
    <td>{{ $task->due_date?->format('M d') ?? '—' }}</td>
    <td class="text-end text-nowrap">
        <button type="button" class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#editTask{{ $task->id }}">Edit</button>
        @if($task->isPendingApproval())
            <span class="small text-muted">Waiting for Admin/PM</span>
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
<tr><td colspan="6" class="text-muted">Nothing assigned to you for these filters.</td></tr>
@endforelse
</tbody>
</table>
</section>
{{ $tasks->links() }}
@foreach($tasks as $task)
    @include('partials.task-edit-modal', ['task' => $task])
@endforeach
@endsection
