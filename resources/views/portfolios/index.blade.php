@extends('layouts.app')
@section('title','Portfolios')
@section('content')
<div class="d-flex justify-content-between mb-3">
    <h2 class="h4 fw-bold mb-0">Portfolios</h2>
    @if(auth()->user()->isAdministrator() || auth()->user()->isProjectManager())
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#portfolioModal">Add Portfolio</button>
    @endif
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-4"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Search portfolios"></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
    @if($rankings->isNotEmpty())
    <div class="col-md-6">
        <label class="visually-hidden" for="portfolioGlobalProjectJump">Jump to project by priority</label>
        <select class="form-select" id="portfolioGlobalProjectJump" onchange="if(this.value){window.location.href=this.value}">
            <option value="">All projects by AI priority rank…</option>
            @foreach($rankings as $row)
                @if($row->project)
                    <option value="{{ route('projects.show', $row->project) }}">
                        #{{ $row->priority_rank }} — {{ $row->project->project_code }} · {{ \Illuminate\Support\Str::limit($row->project->name, 42) }}
                        @if($row->project->portfolio) ({{ $row->project->portfolio->name }})@endif
                    </option>
                @endif
            @endforeach
        </select>
    </div>
    @endif
</form>
<div class="row g-3">
@forelse($portfolios as $portfolio)
    <div class="col-md-6 col-xl-4">
        <div class="pmo-card p-3 h-100">
            <a href="{{ route('portfolios.show',$portfolio) }}" class="text-decoration-none text-dark">
                <div class="text-muted small">{{ $portfolio->portfolio_code }}</div>
                <h5 class="fw-semibold">{{ $portfolio->name }}</h5>
                <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($portfolio->description,100) }}</p>
            </a>
            @php
                $portfolioRankings = ($rankingsByPortfolio[$portfolio->id] ?? collect())->sortBy('priority_rank');
            @endphp
            @if($portfolioRankings->isNotEmpty())
                <label class="form-label small text-muted mb-1 mt-2" for="portfolioJump{{ $portfolio->id }}">Projects by priority rank</label>
                <select class="form-select form-select-sm mb-2" id="portfolioJump{{ $portfolio->id }}" onchange="if(this.value){window.location.href=this.value}">
                    <option value="">Select project (# = AI rank)…</option>
                    @foreach($portfolioRankings as $row)
                        @if($row->project)
                            <option value="{{ route('projects.show', $row->project) }}">
                                #{{ $row->priority_rank }} — {{ $row->project->project_code }} · {{ \Illuminate\Support\Str::limit($row->project->name, 36) }}
                            </option>
                        @endif
                    @endforeach
                </select>
            @else
                <p class="small text-muted mb-2 mt-2">Run analysis to see priority ranking.</p>
            @endif
            <form method="post" action="{{ route('portfolios.analyze',$portfolio) }}">@csrf
                <button class="btn btn-sm btn-outline-primary" type="submit">Analyze Portfolio</button>
            </form>
            <div class="mt-2 small text-muted">{{ $portfolio->projects_count }} projects · {{ $portfolio->status }}</div>
        </div>
    </div>
@empty
    <div class="col-12 text-muted">No portfolios yet.</div>
@endforelse
</div>
{{ $portfolios->links() }}

<div class="modal fade" id="portfolioModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="{{ route('portfolios.store') }}">@csrf
                <div class="modal-header">
                    <h5 class="modal-title">New Portfolio</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input class="form-control mb-2" name="name" placeholder="Name" required>
                    <textarea class="form-control mb-2" name="description" placeholder="Description"></textarea>
                    <input class="form-control" name="objectives" placeholder="Objectives">
                </div>
                <div class="modal-footer"><button class="btn btn-primary">Save</button></div>
            </form>
        </div>
    </div>
</div>
@endsection