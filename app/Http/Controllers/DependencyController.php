<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\Project;
use App\Models\ProjectDependency;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class DependencyController extends Controller
{
    use ScopesProjects;

    public function __construct(private ActivityLogService $activity) {}

    public function index()
    {
        $projectIds = $this->accessibleProjectIds();
        $dependencies = ProjectDependency::with(['sourceProject', 'dependentProject'])
            ->whereIn('dependent_project_id', $projectIds)
            ->orWhereIn('source_project_id', $projectIds)
            ->latest()
            ->paginate(20);
        $projects = Project::whereIn('id', $projectIds)->get();

        return view('dependencies.index', compact('dependencies', 'projects'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'source_project_id' => 'required|exists:projects,id',
            'dependent_project_id' => 'required|exists:projects,id|different:source_project_id',
            'description' => 'nullable|string',
            'dependency_type' => 'nullable|string|max:32',
            'required_completion_date' => 'nullable|date',
        ]);

        if ($this->wouldCreateCycle((int) $data['source_project_id'], (int) $data['dependent_project_id'])) {
            return back()->with('error', 'This dependency would create a circular reference.');
        }

        $dep = ProjectDependency::create($data + ['status' => 'Active']);
        foreach ([$data['source_project_id'], $data['dependent_project_id']] as $pid) {
            $project = Project::find($pid);
            if ($project) {
                $this->activity->logAndScheduleAi(auth()->id(), 'dependency_added', $project, $dep, 'Project dependency added');
            }
        }

        return back()->with('success', 'Dependency created.');
    }

    protected function wouldCreateCycle(int $sourceId, int $dependentId): bool
    {
        $visited = [];
        $stack = [$dependentId];
        while ($stack) {
            $current = array_pop($stack);
            if ($current === $sourceId) {
                return true;
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            $next = ProjectDependency::where('dependent_project_id', $current)->pluck('source_project_id');
            foreach ($next as $n) {
                $stack[] = (int) $n;
            }
        }

        return false;
    }
}