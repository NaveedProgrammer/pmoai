@extends('layouts.app')
@section('title','Costing & Budgets')
@section('content')
<h2 class="h4 fw-bold mb-3">Costing & Budgets</h2>
<section class="pmo-card p-3 mb-3"><h6>Record Expense</h6>
<form class="row g-2" method="post" action="{{ route('expenses.store') }}" enctype="multipart/form-data">@csrf
<section class="col-md-3"><select class="form-select" name="project_id" required>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></section>
<section class="col-md-3"><select class="form-select" name="expense_category_id"><option value="">Category</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></section>
<section class="col-md-3"><input class="form-control" name="description" placeholder="Description" required></section>
<section class="col-md-2"><input class="form-control" type="number" step="0.01" name="amount" placeholder="Amount" required></section>
<section class="col-md-2"><input class="form-control" type="date" name="expense_date" value="{{ date('Y-m-d') }}" required></section>
<section class="col-md-2"><button class="btn btn-primary w-100">Add</button></section>
</form></section>
<section class="pmo-card table-responsive"><table class="table table-compact mb-0"><thead><tr><th>Date</th><th>Project</th><th>Description</th><th>Category</th><th>Amount</th></tr></thead><tbody>
@foreach($expenses as $e)<tr><td>{{ $e->expense_date->format('Y-m-d') }}</td><td>{{ $e->project?->project_code }}</td><td>{{ $e->description }}</td><td>{{ $e->category?->name }}</td><td>{{ number_format($e->amount,2) }}</td></tr>@endforeach
</tbody></table></section>{{ $expenses->links() }}
@endsection