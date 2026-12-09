@extends('layouts.app')
@section('title','Notifications')
@section('content')
<section class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h2 class="h4 fw-bold mb-0">Notifications @if($unread > 0)<span class="badge bg-danger">{{ $unread }}</span>@endif</h2>
    <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline-secondary btn-sm">Mark all read</button></form>
</section>
<section class="pmo-card pmo-notify-page-list">
@forelse($notifications as $n)
    <section class="pmo-notify-page-row @if(!$n->is_read) is-unread @endif">
        @include('partials.notification-item', ['notification' => $n])
    </section>
@empty
    <section class="p-4 text-center text-muted small">No notifications.</section>
@endforelse
</section>
{{ $notifications->links() }}
@endsection