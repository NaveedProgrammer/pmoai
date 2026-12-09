<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectTabRedirect
{
    public const TABS = [
        'overview',
        'stages',
        'tasks',
        'charts',
        'money',
        'team',
        'activity',
        'alerts',
        'ai',
    ];

    public static function sanitize(?string $tab): string
    {
        $tab = strtolower(trim((string) $tab));

        return in_array($tab, self::TABS, true) ? $tab : 'overview';
    }

    public static function toProject(Project|int $project, ?string $tab = null, array $with = []): RedirectResponse
    {
        $projectId = $project instanceof Project ? $project->id : (int) $project;
        $tab = self::sanitize($tab);

        return redirect()->route('projects.show', [
            'project' => $projectId,
            'tab' => $tab,
        ])->with($with);
    }

    public static function afterProjectAction(Project|int|null $project, Request $request, array $with = []): RedirectResponse
    {
        $projectId = $project instanceof Project ? $project->id : ($project ? (int) $project : null);
        $tab = $request->input('return_tab', $request->query('tab'));

        if ($projectId && $request->filled('return_tab')) {
            return self::toProject($projectId, (string) $request->input('return_tab'), $with);
        }

        if ($projectId && $request->query('tab')) {
            return self::toProject($projectId, (string) $request->query('tab'), $with);
        }

        if ($projectId && $request->headers->get('referer') && str_contains($request->headers->get('referer'), '/projects/'.$projectId)) {
            $parsed = parse_url($request->headers->get('referer'));
            parse_str($parsed['query'] ?? '', $q);
            if (! empty($q['tab'])) {
                return self::toProject($projectId, (string) $q['tab'], $with);
            }
        }

        return back()->with($with);
    }
}