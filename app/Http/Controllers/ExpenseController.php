<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\ExpenseCategory;
use App\Models\Project;
use App\Models\ProjectExpense;
use App\Services\ActivityLogService;
use App\Services\ProjectHealthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    use ScopesProjects;

    public function __construct(
        private ActivityLogService $activity,
        private ProjectHealthService $projectHealth,
    ) {}

    public function index(Request $request)
    {
        $projectIds = $this->accessibleProjectIds();
        $query = ProjectExpense::with(['project', 'category'])->whereIn('project_id', $projectIds);
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        $expenses = $query->latest('expense_date')->paginate(20)->withQueryString();
        $projects = Project::whereIn('id', $projectIds)->get();
        $categories = ExpenseCategory::orderBy('name')->get();

        return view('expenses.index', compact('expenses', 'projects', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'reference_number' => 'nullable|string|max:64',
            'notes' => 'nullable|string',
            'receipt' => 'nullable|file|max:4096|mimes:jpg,jpeg,png,pdf',
        ]);

        DB::transaction(function () use ($request, $data) {
            if ($request->hasFile('receipt')) {
                $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
            }
            $data['created_by'] = auth()->id();
            $expense = ProjectExpense::create($data);
            $project = Project::find($data['project_id']);
            $total = ProjectExpense::where('project_id', $project->id)->sum('amount');
            $project->update([
                'actual_cost' => $total,
                'last_project_update' => now(),
            ]);
            $this->projectHealth->syncBudgetHealth($project);
            $this->activity->logAndScheduleAi(auth()->id(), 'expense_added', $project, $expense, 'Expense recorded');
        });

        return back()->with('success', 'Expense recorded.');
    }
}