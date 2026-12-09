@extends('layouts.app')
@section('title','Risks & Issues')
@section('topbar-title','Risks')
@section('content')
@include('partials.page-header', [
    'title' => 'Risks & Issues',
    'subtitle' => 'Log issues here or resolve AI-suggested items with Edit / Resolve. Resolved rows turn green.',
])
<section class="pmo-card p-3 mb-3"><form class="row g-2" method="post" action="{{ route('risks.store') }}">@csrf
<section class="col-md-3"><select class="form-select" name="project_id" required>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></section>
<section class="col-md-4"><input class="form-control" name="title" placeholder="Title" required></section>
<section class="col-md-2"><select class="form-select" name="severity">@foreach(\App\Support\PmoConstants::RISK_SEVERITY as $s)<option>{{ $s }}</option>@endforeach</select></section>
<section class="col-md-2"><button class="btn btn-primary w-100">Add</button></section>
</form></section>
<section class="pmo-card table-responsive"><table class="table table-compact mb-0 align-middle"><thead><tr><th>Code</th><th>Project</th><th>Title</th><th>Severity</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
@foreach($risks as $risk)
<tr @class(['table-success'=>in_array($risk->status,['Resolved','Closed'],true)])>
    <td>{{ $risk->risk_code }}</td>
    <td>{{ $risk->project?->project_code }}</td>
    <td>
        {{ $risk->title }}
        @if($risk->ai_suggested)<span class="badge text-bg-primary ms-1" style="font-size:.65rem">AI</span>@endif
        @if($risk->description)<span class="d-block small text-muted">{{ \Illuminate\Support\Str::limit($risk->description, 120) }}</span>@endif
    </td>
    <td>{{ $risk->severity }}</td>
    <td><span class="pmo-badge badge-health-default">{{ $risk->status }}</span></td>
    <td class="text-end text-nowrap">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editRisk{{ $risk->id }}">Edit</button>
        @if(!in_array($risk->status, ['Resolved','Closed'], true))
            <form method="post" action="{{ route('risks.status', $risk) }}" class="d-inline">@csrf @method('PATCH')
                <input type="hidden" name="status" value="Resolved">
                <button class="btn btn-sm btn-success">Resolve</button>
            </form>
        @endif
    </td>
</tr>
@endforeach
</tbody></table></section>{{ $risks->links() }}
@foreach($risks as $risk)
    @include('partials.risk-edit-modal', ['risk' => $risk])
@endforeach
@endsection