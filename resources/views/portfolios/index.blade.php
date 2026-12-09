@extends('layouts.app')
@section('title','Portfolios')
@section('content')
<div class="pmo-portfolio-page">
    <div class="pmo-portfolio-head">
        <div>
            <p class="pmo-portfolio-eyebrow">Portfolio office</p>
            <h2>Portfolios</h2>
            <p>Open any project by name. Every project in a portfolio is listed, whether or not AI has ranked it.</p>
        </div>
        @if(auth()->user()->isAdministrator() || auth()->user()->isProjectManager())
            <button class="btn btn-primary pmo-portfolio-add" data-bs-toggle="modal" data-bs-target="#portfolioModal">
                <i class="bi bi-plus-lg"></i> Add portfolio
            </button>
        @endif
    </div>

    <form class="pmo-portfolio-toolbar" method="get">
        <label class="pmo-portfolio-search">
            <i class="bi bi-search"></i>
            <input name="search" value="{{ request('search') }}" placeholder="Search portfolios" aria-label="Search portfolios">
        </label>
        <button class="btn btn-light border" type="submit">Filter</button>
        @if($jumpProjects->isNotEmpty())
            <label class="pmo-portfolio-jump">
                <span class="visually-hidden">Open a project</span>
                <select onchange="if(this.value){window.location.href=this.value}">
                    <option value="">All projects</option>
                    @foreach($jumpProjects as $project)
                        <option value="{{ route('projects.show', $project) }}">{{ $project->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </form>

    <div class="row g-3">
        @forelse($portfolios as $portfolio)
            @php
                $projectCount = $portfolio->projects->count();
                $status = $portfolio->status ?: 'Active';
            @endphp
            <div class="col-md-6 col-xl-4">
                <article class="pmo-portfolio-card">
                    <div class="pmo-portfolio-card__top">
                        <span class="pmo-portfolio-code">{{ $portfolio->portfolio_code }}</span>
                        <span class="pmo-portfolio-status @if(strtolower($status) !== 'active') is-muted @endif">{{ $status }}</span>
                    </div>
                    <h3><a href="{{ route('portfolios.show', $portfolio) }}">{{ $portfolio->name }}</a></h3>
                    <p class="pmo-portfolio-card__desc">{{ \Illuminate\Support\Str::limit($portfolio->description, 120) ?: 'No description yet.' }}</p>

                    @if($projectCount > 0)
                        <label class="pmo-portfolio-field" for="portfolioJump{{ $portfolio->id }}">
                            <span>Projects</span>
                            <select id="portfolioJump{{ $portfolio->id }}" onchange="if(this.value){window.location.href=this.value}">
                                <option value="">Choose a project</option>
                                @foreach($portfolio->projects as $project)
                                    <option value="{{ route('projects.show', $project) }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @else
                        <p class="pmo-portfolio-empty">No projects in this portfolio yet.</p>
                    @endif

                    <div class="pmo-portfolio-card__foot">
                        <span>{{ $projectCount }} {{ \Illuminate\Support\Str::plural('project', $projectCount) }}</span>
                        <form method="post" action="{{ route('portfolios.analyze', $portfolio) }}">@csrf
                            <button type="submit"><i class="bi bi-stars"></i> Analyze portfolio</button>
                        </form>
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="pmo-portfolio-empty-state">No portfolios yet.</div>
            </div>
        @endforelse
    </div>
    <div class="mt-3">{{ $portfolios->links() }}</div>
</div>

<div class="modal fade" id="portfolioModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="{{ route('portfolios.store') }}">@csrf
                <div class="modal-header">
                    <h5 class="modal-title">New portfolio</h5>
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
