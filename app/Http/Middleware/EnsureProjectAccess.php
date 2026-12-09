<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProjectAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $project = $request->route('project');
        if ($project instanceof Project) {
            $user = $request->user();
            if (! $user || ! $project->userCanAccess($user)) {
                abort(403);
            }
        }

        return $next($request);
    }
}