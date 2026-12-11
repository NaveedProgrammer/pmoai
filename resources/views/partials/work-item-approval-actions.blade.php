@php
    $canApprove = $canApprove ?? false;
    $returnTab = $returnTab ?? false;
@endphp
@if(($item->isPendingApproval() ?? false) && $canApprove)
    <form method="post" action="{{ $approveUrl }}" class="d-inline">@csrf
        @if($returnTab)@include('partials.project-return-tab')@endif
        <button class="btn btn-sm btn-success py-0" type="submit" title="Approve — then progress updates">Approve</button>
    </form>
    <form method="post" action="{{ $rejectUrl }}" class="d-inline">@csrf
        @if($returnTab)@include('partials.project-return-tab')@endif
        <button class="btn btn-sm btn-outline-danger py-0" type="submit" title="Reject completion request">Reject</button>
    </form>
@elseif($item->isPendingApproval() ?? false)
    <span class="badge text-bg-warning text-dark">Awaiting approval</span>
@endif
