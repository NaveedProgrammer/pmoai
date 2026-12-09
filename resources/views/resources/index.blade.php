@extends('layouts.app')
@section('title','Team & Resources')
@section('content')
<h2 class="h4 fw-bold mb-3">Team & Resources</h2>
<section class="kpi-grid mb-3">@foreach($stats as $k=>$v)<section class="kpi-card"><section class="label">{{ str_replace('_',' ',ucfirst($k)) }}</section><section class="value">{{ $v }}</section></section>@endforeach</section>
<section class="row g-3">
<section class="col-lg-7"><section class="pmo-card table-responsive"><table class="table table-compact mb-0"><thead><tr><th>Name</th><th>Skills</th><th>Hours/wk</th><th>Status</th><th>Allocated</th></tr></thead><tbody>
@foreach($resources as $r)
<tr><td>{{ $r->employee_name }}</td><td class="small">{{ $r->skills }}</td><td>{{ $r->available_hours_per_week }}</td><td>{{ $r->availability_status }}</td><td>{{ $r->allocations->sum('allocated_hours_per_week') }}</td></tr>
@endforeach
</tbody></table></section>{{ $resources->links() }}</section>
<section class="col-lg-5">
<section class="pmo-card p-3 mb-3"><h6>Add Resource</h6><form method="post" action="{{ route('resources.store') }}">@csrf
<input class="form-control mb-2" name="employee_name" placeholder="Name" required>
<input class="form-control mb-2" name="email" placeholder="Email">
<input class="form-control mb-2" name="skills" placeholder="Skills">
<button class="btn btn-primary btn-sm">Save</button></form></section>
<section class="pmo-card p-3"><h6>Allocate Resource</h6><form method="post" action="{{ route('resources.allocate') }}">@csrf
<select class="form-select mb-2" name="resource_id">@foreach($resources as $r)<option value="{{ $r->id }}">{{ $r->employee_name }}</option>@endforeach</select>
<select class="form-select mb-2" name="project_id">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
<input class="form-control mb-2" type="number" step="0.01" name="allocated_hours_per_week" placeholder="Hours per week" required>
<button class="btn btn-primary btn-sm">Allocate</button></form></section>
</section>
</section>
@endsection