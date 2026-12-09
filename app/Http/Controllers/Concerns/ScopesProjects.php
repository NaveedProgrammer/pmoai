<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Project;
use App\Support\PmoConstants;
use Illuminate\Database\Eloquent\Builder;

trait ScopesProjects
{
    protected function scopeProjectsForUser(Builder $query): Builder
    {
        $user = auth()->user();
        if ($user->isAdministrator()) {
            return $query;
        }
        if ($user->isProjectManager()) {
            return $query->where(function ($q) use ($user) {
                $q->where('project_manager_id', $user->id)
                    ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id));
            });
        }

        return $query->whereHas('members', fn ($m) => $m->where('user_id', $user->id));
    }

    protected function accessibleProjectIds(): array
    {
        return $this->scopeProjectsForUser(Project::query())->pluck('id')->all();
    }
}