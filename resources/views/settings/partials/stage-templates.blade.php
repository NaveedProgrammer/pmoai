@php
    $statuses = \App\Support\PmoConstants::PROJECT_STATUSES;
@endphp
<section class="pmo-card p-3 mt-3">
    <h6 class="fw-semibold">Project stage templates</h6>
    <p class="small text-muted">Stages are loaded dynamically when projects are created. The final active stage must be <strong>100%</strong> progress. Percentages drive the project progress bar by current stage.</p>
    <section class="table-responsive mb-3">
        <table class="table table-compact align-middle mb-0">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Name</th>
                    <th>Progress %</th>
                    <th>Project status</th>
                    <th>Terminal</th>
                    <th>Active</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @foreach($stages as $stage)
                <tr>
                    <td>{{ $stage->sort_order }}</td>
                    <td><strong>{{ $stage->name }}</strong><div class="small text-muted">{{ \Illuminate\Support\Str::limit($stage->description, 60) }}</div></td>
                    <td>{{ (int) $stage->progress_percent }}%</td>
                    <td>{{ $stage->mapped_project_status }}</td>
                    <td>{{ $stage->is_terminal ? 'Yes' : '—' }}</td>
                    <td>{{ $stage->is_active ? 'Yes' : 'No' }}</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editStageTpl{{ $stage->id }}">Edit</button>
                        <form method="post" action="{{ route('settings.stages.destroy', $stage) }}" class="d-inline" onsubmit="return confirmSubmit(this, 'Remove or deactivate this stage?');">@csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <h6 class="small fw-semibold">Add stage</h6>
    <form method="post" action="{{ route('settings.stages.store') }}" class="row g-2">@csrf
        <section class="col-md-3"><input class="form-control form-control-sm" name="name" placeholder="Stage name" required></section>
        <section class="col-md-2"><input class="form-control form-control-sm" type="number" name="progress_percent" min="0" max="100" value="0" required data-pmo-percent></section>
        <section class="col-md-2">
            <select class="form-select form-select-sm" name="mapped_project_status" required>
                @foreach($statuses as $st)<option @selected($st==='In Progress')>{{ $st }}</option>@endforeach
            </select>
        </section>
        <section class="col-md-1"><input class="form-control form-control-sm" type="number" name="sort_order" min="1" placeholder="#" /></section>
        <section class="col-md-4"><input class="form-control form-control-sm" name="description" placeholder="Description (optional)"></section>
        <section class="col-12"><button class="btn btn-primary btn-sm">Add stage</button></section>
    </form>
</section>

@foreach($stages as $stage)
<section class="modal fade" id="editStageTpl{{ $stage->id }}"><section class="modal-dialog modal-lg"><section class="modal-content">
<form method="post" action="{{ route('settings.stages.update', $stage) }}">@csrf @method('PUT')
<section class="modal-header"><h5 class="modal-title">Edit stage — {{ $stage->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></section>
<section class="modal-body">
    <section class="row g-2">
        <section class="col-md-6"><label class="small">Name</label><input class="form-control" name="name" value="{{ $stage->name }}" required></section>
        <section class="col-md-3"><label class="small">Order</label><input class="form-control" type="number" name="sort_order" value="{{ $stage->sort_order }}" min="1"></section>
        <section class="col-md-3"><label class="small">Progress %</label><input class="form-control" type="number" name="progress_percent" min="0" max="100" value="{{ (int) $stage->progress_percent }}" required data-pmo-percent></section>
        <section class="col-md-6"><label class="small">Mapped project status</label>
            <select class="form-select" name="mapped_project_status" required>
                @foreach($statuses as $st)<option @selected($stage->mapped_project_status===$st)>{{ $st }}</option>@endforeach
            </select>
        </section>
        <section class="col-md-6"><label class="small d-block">Options</label>
            <section class="form-check"><input class="form-check-input" type="checkbox" name="is_terminal" value="1" @checked($stage->is_terminal)><label class="form-check-label">Terminal / completion stage</label></section>
            <section class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($stage->is_active)><label class="form-check-label">Active (used for new projects)</label></section>
        </section>
        <section class="col-12"><label class="small">Description</label><textarea class="form-control" name="description" rows="2">{{ $stage->description }}</textarea></section>
        <section class="col-md-6"><label class="small">Completion criteria (one per line)</label><textarea class="form-control" name="completion_criteria" rows="4">@if(is_array($stage->completion_criteria)){{ implode("\n", $stage->completion_criteria) }}@endif</textarea></section>
        <section class="col-md-6"><label class="small">Watch risks (one per line)</label><textarea class="form-control" name="watch_risks" rows="4">@if(is_array($stage->watch_risks)){{ implode("\n", $stage->watch_risks) }}@endif</textarea></section>
    </section>
</section>
<section class="modal-footer"><button class="btn btn-primary">Save</button></section>
</form>
</section></section></section>
@endforeach