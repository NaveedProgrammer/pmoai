<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\Project;
use App\Models\Resource;
use App\Models\ResourceAllocation;
use App\Services\ActivityLogService;
use App\Services\ProjectMetricsService;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    use ScopesProjects;

    public function __construct(private ActivityLogService $activity, private ProjectMetricsService $metrics) {}

    public function index()
    {
        $resources = Resource::with('allocations.project')->latest()->paginate(20);
        $stats = $this->metrics->resourceStats();
        $projects = Project::whereIn('id', $this->accessibleProjectIds())->orderBy('name')->get();

        return view('resources.index', compact('resources', 'stats', 'projects'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_name' => 'required|string|max:255',
            'email' => 'nullable|email',
            'designation' => 'nullable|string',
            'department' => 'nullable|string',
            'skills' => 'nullable|string',
            'available_hours_per_week' => 'nullable|numeric|min:0',
            'availability_status' => 'nullable|string|max:32',
            'user_id' => 'nullable|exists:users,id',
        ]);
        $resource = Resource::create($data);

        return back()->with('success', 'Resource added.');
    }

    public function allocate(Request $request)
    {
        $data = $request->validate([
            'resource_id' => 'required|exists:resources,id',
            'project_id' => 'required|exists:projects,id',
            'allocated_hours_per_week' => 'required|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        ResourceAllocation::create($data);
        $project = Project::find($data['project_id']);
        if ($project) {
            $this->activity->logAndScheduleAi(auth()->id(), 'resource_allocated', $project, null, 'Resource allocated');
        }

        return back()->with('success', 'Allocation saved.');
    }
}