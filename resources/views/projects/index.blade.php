@extends('layouts.app')
@section('title','Projects')
@section('topbar-title','Projects')
@section('content')
@include('partials.page-header', [
    'title' => 'Projects',
    'subtitle' => 'Create a project with a description and budget — AI uses that on the project page. Click Open for tasks, risks, and charts.',
    'actions' => '<a href="'.route('portfolios.index').'" class="btn btn-light border btn-sm">Portfolios</a><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#projectModal"><i class="bi bi-plus-lg me-1"></i>New project</button>',
])
<section class="pmo-card overflow-hidden table-responsive">
<table class="table table-compact table-hover mb-0 align-middle">
<thead><tr><th>Project</th><th>Progress</th><th>Status</th><th>Health</th><th>Deadline</th><th></th></tr></thead>
<tbody>
@foreach($projects as $project)
<tr>
    <td>
        <strong class="d-block">{{ $project->name }}</strong>
        <span class="small text-muted">{{ $project->project_code }} · {{ $project->portfolio?->name ?? 'Unassigned' }}</span>
    </td>
    <td style="min-width:120px">
        <section class="pmo-progress mb-1"><span style="width:{{ min(100,$project->progress) }}%"></span></section>
        <span class="small text-muted">{{ $project->progress }}%</span>
    </td>
    <td class="text-nowrap">@include('partials.project-status-badge', ['project' => $project])</td>
    <td class="text-nowrap">@include('partials.project-health-badge', ['project' => $project])</td>
    <td class="small">{{ $project->planned_completion_date?->format('M d, Y') ?? '—' }}</td>
    <td><a href="{{ route('projects.show',$project) }}" class="btn btn-sm btn-primary">Open</a></td>
</tr>
@endforeach
</tbody>
</table>
</section>
{{ $projects->links() }}

<section class="modal fade" id="projectModal"><section class="modal-dialog modal-dialog-centered modal-lg"><section class="modal-content border-0 shadow">
<form method="post" action="{{ route('projects.store') }}">@csrf
<section class="modal-header border-0 pb-0"><h5 class="modal-title fw-bold">New project</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></section>
<section class="modal-body">
<label class="form-label small fw-semibold">Name</label>
<input class="form-control mb-3" name="name" placeholder="e.g. CRM Implementation" required>
<label class="form-label small fw-semibold">Project features <span class="text-muted fw-normal">(AI generates starter tasks from this)</span></label>
<textarea class="form-control mb-3" name="features" rows="3" placeholder="Key features or deliverables, e.g. user login, reporting dashboard, API integration…"></textarea>
<label class="form-label small fw-semibold">Description <span class="text-muted fw-normal">(AI uses this to understand scope &amp; future risks)</span></label>
<textarea class="form-control mb-3" name="description" rows="5" placeholder="What is this project about? Goals, scope, users, systems, constraints, success criteria…"></textarea>
<label class="form-label small fw-semibold">Portfolio</label>
<select class="form-select mb-3" name="portfolio_id"><option value="">Select portfolio</option>@foreach($portfolios as $pf)<option value="{{ $pf->id }}">{{ $pf->name }}</option>@endforeach</select>
<section class="row g-2 mb-3">
<section class="col-md-6"><label class="form-label small fw-semibold">Client (optional)</label><input class="form-control" name="client_name" placeholder="Customer or internal sponsor"></section>
<section class="col-md-6"><label class="form-label small fw-semibold">Importance</label><select class="form-select" name="business_importance">@foreach(\App\Support\PmoConstants::BUSINESS_IMPORTANCE as $imp)<option @selected($imp==='Medium')>{{ $imp }}</option>@endforeach</select></section>
</section>
<section class="row g-2 mb-2">
<section class="col-md-6"><label class="form-label small fw-semibold">Planned budget</label><input class="form-control" type="number" name="estimated_budget" placeholder="Total approved / forecast" min="0" step="1"></section>
<section class="col-md-6"><label class="form-label small fw-semibold">Actual spend to date</label><input class="form-control" type="number" name="actual_cost" placeholder="0 if not started" min="0" step="1" value="0"></section>
</section>
<section class="row g-2">
<section class="col-md-6"><label class="form-label small fw-semibold">Start date</label><input class="form-control" type="date" name="start_date"></section>
<section class="col-md-6"><label class="form-label small fw-semibold">Planned deadline</label><input class="form-control" type="date" name="planned_completion_date"></section>
</section>
<p class="small text-muted mt-3 mb-0">After you create the project, AI analyzes features and description, generates 4–5 starter tasks, insights, and budget guidance on the project page. You can edit tasks anytime.</p>
</section>
<section class="modal-footer border-0 pt-0"><button class="btn btn-primary w-100">Create project</button></section>
</form>
</section></section></section>
@endsection