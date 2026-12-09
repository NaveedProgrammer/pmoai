@extends('layouts.app')
@section('title','My Tasks')
@section('content')
<section class="d-flex justify-content-between mb-3">
    <h1 class="h4 fw-bold mb-0">My Tasks</h1>
    <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">All tasks</a>
</section>
<section class="pmo-card table-responsive">
<table class="table table-compact mb-0 align-middle"><thead><tr><th>Task</th><th>Project</th><th>Status</th><th>Due</th><th class="text-end">Actions</th></tr></thead><tbody>
@forelse($tasks as $task)
<tr @class(['table-warning'=>$task->isOverdue()])>
    <td>{{ $task->title }}</td>
    <td>{{ $task->project?->name }}</td>
    <td>{{ $task->status }}</td>
    <td>{{ $task->due_date?->format('M d') ?? '—' }}</td>
    <td class="text-end text-nowrap">
        <button type="button" class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#editTask{{ $task->id }}">Edit</button>
        @if($task->status !== 'Completed')
            <form method="post" action="{{ route('tasks.status', $task) }}" class="d-inline">@csrf @method('PATCH')
                <input type="hidden" name="status" value="Completed">
                <input type="hidden" name="progress" value="100">
                <button class="btn btn-sm btn-success">Done</button>
            </form>
        @endif
    </td>
</tr>
@empty
<tr><td colspan="5" class="text-muted">Nothing assigned to you.</td></tr>
@endforelse
</tbody></table>
</section>
{{ $tasks->links() }}
@foreach($tasks as $task)
    @include('partials.task-edit-modal', ['task' => $task])
@endforeach
@endsection