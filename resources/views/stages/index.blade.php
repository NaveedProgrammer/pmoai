@extends('layouts.app')
@section('title','Project Stages')
@section('content')
<h2 class="h4 fw-bold mb-3">Project Stages</h2>
<form class="row g-2 mb-3" method="get"><section class="col-md-4"><select class="form-select" name="project_id" onchange="this.form.submit()"><option value="">All projects</option>@foreach($projects as $p)<option value="{{ $p->id }}" @selected(request('project_id')==$p->id)>{{ $p->name }}</option>@endforeach</select></section></form>
<section class="pmo-card table-responsive"><table class="table table-compact mb-0"><thead><tr><th>Project</th><th>Stage</th><th>Status</th><th>Health</th><th>Progress</th><th>Blockers</th><th></th></tr></thead><tbody>
@foreach($stages as $stage)
<tr>
    <td>{{ $stage->project?->project_code }}</td>
    <td>{{ $stage->name }}</td>
    <td>{{ $stage->status }}</td>
    <td>@include('partials.project-health-badge', ['health' => $stage->health ?: 'Insufficient Data'])</td>
    <td>{{ $stage->progress }}%</td>
    <td class="small">{{ $stage->blockers }}</td>
    <td><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#stage{{ $stage->id }}">Edit</button></td>
</tr>
@endforeach
</tbody></table></section>
{{ $stages->links() }}
@foreach($stages as $stage)
<section class="modal fade" id="stage{{ $stage->id }}"><section class="modal-dialog"><section class="modal-content"><form method="post" action="{{ route('stages.update',$stage) }}">@csrf @method('PUT')
<section class="modal-body">
<input class="form-control mb-2" name="name" value="{{ $stage->name }}" required>
<select class="form-select mb-2" name="status"><option @selected($stage->status=='Not Started')>Not Started</option><option @selected($stage->status=='In Progress')>In Progress</option><option @selected($stage->status=='Blocked')>Blocked</option><option @selected($stage->status=='Completed')>Completed</option></select>
<label class="form-label small mb-1">Progress % <span class="text-muted">(0–100)</span></label>
<input class="form-control mb-2" type="number" name="progress" value="{{ $stage->progress }}" step="0.01" min="0" max="100" required data-pmo-percent>
<textarea class="form-control" name="blockers">{{ $stage->blockers }}</textarea>
</section>
<section class="modal-footer"><button class="btn btn-primary">Save</button></section>
</form></section></section></section>
@endforeach
@endsection