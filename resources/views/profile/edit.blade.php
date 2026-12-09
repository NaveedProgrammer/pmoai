@extends('layouts.app')
@section('title','Profile')
@section('content')
<section class="row justify-content-center"><section class="col-lg-6"><section class="pmo-card p-3">
<h6 class="fw-semibold mb-3">My Profile</h6>
<form method="post" action="{{ route('profile.update') }}">@csrf @method('PUT')
<input class="form-control mb-2" name="name" value="{{ $user->name }}" required>
<input class="form-control mb-2" name="phone" value="{{ $user->phone }}">
<input class="form-control mb-2" name="designation" value="{{ $user->designation }}">
<input class="form-control mb-2" name="department" value="{{ $user->department }}">
<button class="btn btn-primary">Save Profile</button>
</form></section></section></section>
@endsection