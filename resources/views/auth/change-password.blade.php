@extends('layouts.app')
@section('title','Change Password')
@section('content')
<div class="row justify-content-center"><div class="col-lg-6">
    <div class="pmo-card"><div class="card-header p-3">Change Password</div>
        <div class="p-3">
            <form method="post" action="{{ route('password.update') }}">@csrf @method('PUT')
                <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                <button class="btn btn-primary">Update Password</button>
            </form>
        </div>
    </div>
</div></div>
@endsection