@extends('layouts.app')
@section('title','Dependencies')
@section('content')
<h2 class="h4 fw-bold mb-3">Project Dependencies</h2>
<section class="pmo-card p-3 mb-3"><form class="row g-2" method="post" action="{{ route('dependencies.store') }}">@csrf
<section class="col-md-4"><select class="form-select" name="source_project_id" required><option value="">Source project (must finish)</option>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></section>
<section class="col-md-4"><select class="form-select" name="dependent_project_id" required><option value="">Dependent project</option>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></section>
<section class="col-md-3"><input class="form-control" name="description" placeholder="Description"></section>
<section class="col-md-1"><button class="btn btn-primary w-100">Add</button></section>
</form></section>
<section class="pmo-card table-responsive"><table class="table table-compact mb-0"><thead><tr><th>Source</th><th>Dependent</th><th>Status</th><th>Description</th></tr></thead><tbody>
@foreach($dependencies as $d)<tr><td>{{ $d->sourceProject?->name }}</td><td>{{ $d->dependentProject?->name }}</td><td>{{ $d->status }}</td><td>{{ $d->description }}</td></tr>@endforeach
</tbody></table></section>{{ $dependencies->links() }}
@endsection