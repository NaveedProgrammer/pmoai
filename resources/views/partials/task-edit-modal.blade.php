{{-- @param \App\Models\Task $task, iterable $users optional --}}
<section class="modal fade" id="editTask{{ $task->id }}" tabindex="-1">
    <section class="modal-dialog">
        <section class="modal-content">
            <form method="post" action="{{ route('tasks.update', $task) }}">@csrf @method('PUT')
                <section class="modal-header">
                    <h5 class="modal-title">Edit {{ $task->task_code ?? 'task' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </section>
                <section class="modal-body">
                    <input class="form-control mb-2" name="title" value="{{ $task->title }}" required>
                    @isset($users)
                        <select class="form-select mb-2" name="assigned_user_id">
                            <option value="">Unassigned</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected($task->assigned_user_id == $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    @endisset
                    @if(!empty($projectStages) && $projectStages->isNotEmpty())
                        <label class="form-label small mb-0">Delivery stage</label>
                        <select class="form-select mb-2" name="project_stage_id">
                            <option value="">— Not linked —</option>
                            @foreach($projectStages as $st)
                                <option value="{{ $st->id }}" @selected($task->project_stage_id == $st->id)>{{ $st->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select class="form-select mb-2" name="status">
                        @foreach(\App\Support\PmoConstants::TASK_STATUSES as $s)
                            <option @selected($task->status === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                    <input class="form-control mb-2" type="number" name="progress" value="{{ $task->progress }}" step="0.01" min="0" max="100" data-pmo-percent>
                    <input class="form-control mb-2" type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}">
                    <textarea class="form-control" name="blocker_reason" placeholder="Blocker reason (if blocked)">{{ $task->blocker_reason }}</textarea>
                </section>
                <section class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Update</button>
                </section>
            </form>
        </section>
    </section>
</section>