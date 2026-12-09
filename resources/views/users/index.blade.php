@extends('layouts.app')
@section('title','User Management')
@section('content')
@php abort_unless(auth()->user()->canManageUsers(), 403); @endphp
<script>window.location.replace('{{ route('settings.index', ['tab' => 'users']) }}');</script>
<p class="text-muted">Redirecting to <a href="{{ route('settings.index', ['tab' => 'users']) }}">Settings → Users</a>…</p>
@endsection