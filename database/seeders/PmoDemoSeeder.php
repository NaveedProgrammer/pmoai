<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AiAnalysisRun;
use App\Models\AiPortfolioAnalysis;
use App\Models\AiProjectAnalysis;
use App\Models\ExpenseCategory;
use App\Models\PmoNotification;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\ProjectBudgetHistory;
use App\Models\ProjectDependency;
use App\Models\ProjectExpense;
use App\Models\ProjectMember;
use App\Models\ProjectRisk;
use App\Models\ProjectStage;
use App\Models\Resource;
use App\Models\ResourceAllocation;
use App\Models\Setting;
use App\Models\StageTemplate;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Support\PmoConstants;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PmoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedReferenceData();
        $this->call(RolePermissionSeeder::class);
        $this->wipeOperationalData();
        $users = $this->seedUsers();
        $portfolios = $this->seedPortfolios($users['pm']);
        $categories = $this->seedExpenseCategories();

        $projects = $this->seedThreeProjects($portfolios, $users, $categories);
        $this->seedResourcesAndAllocations($users, $projects);
        $this->seedDependencies($projects);
        $this->seedActivityAndNotifications($users, $projects);
        $this->seedAiAnalyses($projects, $portfolios['digital'], $users['pm']);
    }

    protected function seedReferenceData(): void
    {
        foreach ([
            ['name' => 'Initiation', 'sort_order' => 1, 'progress_percent' => 0, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            ['name' => 'Planning', 'sort_order' => 2, 'progress_percent' => 20, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            ['name' => 'Execution', 'sort_order' => 3, 'progress_percent' => 65, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            ['name' => 'Testing & Review', 'sort_order' => 4, 'progress_percent' => 85, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            ['name' => 'Closure', 'sort_order' => 5, 'progress_percent' => 100, 'mapped_project_status' => 'Completed', 'is_terminal' => true],
        ] as $stage) {
            StageTemplate::updateOrCreate(['name' => $stage['name']], $stage + [
                'is_default' => true,
                'is_active' => true,
                'completion_criteria' => ['All phase tasks completed', 'No open blockers'],
                'watch_risks' => ['Schedule slip', 'Resource constraints'],
            ]);
        }

        $settings = [
            ['app_name', 'PMO AI'], ['company_name', 'PMO AI'], ['currency', 'PKR'],
            ['timezone', 'Asia/Karachi'], ['deadline_warning_days', '7'],
            ['budget_warning_threshold', '85'], ['project_inactivity_days', '7'],
            ['priority_weights', json_encode(PmoConstants::DEFAULT_PRIORITY_WEIGHTS)],
            ['last_successful_ai_analysis', now()->subHours(4)->toDateTimeString()],
        ];
        foreach ($settings as [$key, $value]) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string', 'group' => 'general']);
        }
    }

    protected function wipeOperationalData(): void
    {
        Schema::disableForeignKeyConstraints();
        PmoNotification::query()->delete();
        ActivityLog::query()->delete();
        AiProjectAnalysis::query()->delete();
        AiPortfolioAnalysis::query()->delete();
        AiAnalysisRun::query()->delete();
        ProjectExpense::query()->delete();
        ProjectRisk::query()->forceDelete();
        Task::query()->forceDelete();
        ProjectDependency::query()->delete();
        ResourceAllocation::query()->delete();
        ProjectBudgetHistory::query()->delete();
        ProjectMember::query()->delete();
        ProjectStage::query()->delete();
        Project::query()->forceDelete();
        Resource::query()->delete();
        Portfolio::query()->forceDelete();
        Schema::enableForeignKeyConstraints();
    }

    protected function seedUsers(): array
    {
        $roles = Role::pluck('id', 'slug');

        return [
            'admin' => User::updateOrCreate(['email' => 'admin@pmoai.com'], [
                'name' => 'PMO Administrator',
                'password' => Hash::make('Admin@12345'),
                'role' => PmoConstants::ROLE_ADMIN,
                'role_id' => $roles[PmoConstants::ROLE_ADMIN] ?? null,
                'designation' => 'Administrator',
                'is_active' => true,
            ]),
            'pm' => User::updateOrCreate(['email' => 'pm@pmoai.com'], [
                'name' => 'Sarah Hassan',
                'password' => Hash::make('password'),
                'role' => PmoConstants::ROLE_PM,
                'role_id' => $roles[PmoConstants::ROLE_PM] ?? null,
                'designation' => 'Senior Project Manager',
                'is_active' => true,
            ]),
            'dev' => User::updateOrCreate(['email' => 'dev1@pmoai.com'], [
                'name' => 'Ali Raza',
                'password' => Hash::make('password'),
                'role' => PmoConstants::ROLE_MEMBER,
                'role_id' => $roles[PmoConstants::ROLE_MEMBER] ?? null,
                'designation' => 'Lead Integration Engineer',
                'is_active' => true,
            ]),
            'qa' => User::updateOrCreate(['email' => 'qa@pmoai.com'], [
                'name' => 'Hina Malik',
                'password' => Hash::make('password'),
                'role' => PmoConstants::ROLE_MEMBER,
                'role_id' => $roles[PmoConstants::ROLE_MEMBER] ?? null,
                'designation' => 'QA Lead',
                'is_active' => true,
            ]),
            'ba' => User::updateOrCreate(['email' => 'ba@pmoai.com'], [
                'name' => 'Omar Siddiqui',
                'password' => Hash::make('password'),
                'role' => PmoConstants::ROLE_MEMBER,
                'role_id' => $roles[PmoConstants::ROLE_MEMBER] ?? null,
                'designation' => 'Business Analyst',
                'is_active' => true,
            ]),
        ];
    }

    protected function seedPortfolios(User $pm): array
    {
        return [
            'digital' => Portfolio::create([
                'portfolio_code' => 'PF-DT-01',
                'name' => 'Digital Transformation',
                'description' => 'Customer-facing platforms, integrations, and mobility programs sponsored by the COO office.',
                'manager_id' => $pm->id,
                'status' => 'Active',
                'start_date' => now()->subMonths(8),
            ]),
            'operations' => Portfolio::create([
                'portfolio_code' => 'PF-OP-01',
                'name' => 'Business Operations',
                'description' => 'Back-office modernization, ERP alignment, and process automation.',
                'manager_id' => $pm->id,
                'status' => 'Active',
                'start_date' => now()->subMonths(6),
            ]),
        ];
    }

    protected function seedExpenseCategories(): array
    {
        foreach ([
            'Human Resources', 'Development', 'Software & Tools', 'Infrastructure', 'Operations', 'Marketing', 'Miscellaneous',
        ] as $cat) {
            ExpenseCategory::firstOrCreate(['name' => $cat], ['is_default' => true]);
        }

        return [
            'hr' => ExpenseCategory::where('name', 'Human Resources')->first(),
            'dev' => ExpenseCategory::where('name', 'Development')->first(),
            'sw' => ExpenseCategory::where('name', 'Software & Tools')->first(),
            'infra' => ExpenseCategory::where('name', 'Infrastructure')->first(),
        ];
    }

    protected function seedThreeProjects(array $portfolios, array $users, array $cat): array
    {
        $pm = $users['pm'];
        $dev = $users['dev'];
        $qa = $users['qa'];
        $ba = $users['ba'];

        $configs = [
            [
                'code' => 'PRJ-0001',
                'name' => 'CRM Implementation — Northline Retail',
                'portfolio_id' => $portfolios['digital']->id,
                'client_name' => 'Northline Retail Group',
                'description' => 'Replace Salesforce Classic with a customized CRM for 180 retail sales reps and 40 inside-sales agents. Scope includes opportunity management, CPQ for bundled promotions, integration with the existing SAP pricing service, Azure AD SSO, and a two-phase cutover from the legacy on-prem CRM. Phase 1 (sales) must complete before the April board review; Phase 2 covers service cases in Q3. Success criteria: <2% data variance post-migration, pipeline reporting under 5 minutes refresh, and user satisfaction score ≥4.2/5 in the first 30 days.',
                'start_date' => now()->subWeeks(14),
                'planned_completion_date' => now()->addDays(12),
                'estimated_budget' => 4850000,
                'actual_cost' => 3920000,
                'progress' => 48.5,
                'current_stage' => 'Execution',
                'business_importance' => 'Critical',
                'status' => 'In Progress',
                'project_health' => 'At Risk',
                'notes' => 'Steering committee meets Thursdays. Vendor SOW amendment pending for API throughput tier.',
            ],
            [
                'code' => 'PRJ-0002',
                'name' => 'FieldPro Mobile — Technician App',
                'portfolio_id' => $portfolios['digital']->id,
                'client_name' => 'Internal — Service Operations',
                'description' => 'Native iOS/Android app for 95 field technicians to receive work orders, capture photos, log parts used, and work offline in low-coverage warehouses. Backend on existing Laravel APIs with push notifications via FCM. MVP targets job close-out in under 3 minutes and barcode scanning for asset tags. App Store and Play Store submission planned for end of quarter; UAT with a pilot team of 12 technicians in Lahore and Karachi hubs.',
                'start_date' => now()->subWeeks(10),
                'planned_completion_date' => now()->addDays(26),
                'estimated_budget' => 2680000,
                'actual_cost' => 1745000,
                'progress' => 61.0,
                'current_stage' => 'Execution',
                'business_importance' => 'High',
                'status' => 'In Progress',
                'project_health' => 'Needs Attention',
                'notes' => 'iOS build 0.9.4 in TestFlight. Android still on API 33 — need camera permission copy reviewed by Legal.',
            ],
            [
                'code' => 'PRJ-0003',
                'name' => 'ERP Finance Bridge — SAP to Oracle Fusion',
                'portfolio_id' => $portfolios['operations']->id,
                'client_name' => 'Group Finance',
                'description' => 'Middleware and reconciliation layer between SAP ECC (remaining plants) and Oracle Fusion Cloud for group consolidation. Deliverables: chart-of-accounts mapping tool, nightly GL balance sync, exception dashboard for controllers, and audit trail for manual adjustments. Go-live tied to fiscal year opening; CRM customer master from PRJ-0001 is an upstream dependency for revenue recognition fields. Phase 0 (discovery) complete; build starts after mapping sign-off workshop.',
                'start_date' => now()->subWeeks(6),
                'planned_completion_date' => now()->addDays(52),
                'estimated_budget' => 6200000,
                'actual_cost' => 1180000,
                'progress' => 33.5,
                'current_stage' => 'Planning',
                'business_importance' => 'Critical',
                'status' => 'In Progress',
                'project_health' => 'On Track',
                'notes' => 'Architecture review scheduled with Enterprise Security. Waiting on CRM account hierarchy export spec.',
            ],
        ];

        $projects = [];
        foreach ($configs as $cfg) {
            $project = Project::create([
                'project_code' => $cfg['code'],
                'name' => $cfg['name'],
                'description' => $cfg['description'],
                'portfolio_id' => $cfg['portfolio_id'],
                'project_manager_id' => $pm->id,
                'client_name' => $cfg['client_name'],
                'start_date' => $cfg['start_date'],
                'planned_completion_date' => $cfg['planned_completion_date'],
                'estimated_budget' => $cfg['estimated_budget'],
                'actual_cost' => $cfg['actual_cost'],
                'progress' => $cfg['progress'],
                'current_stage' => $cfg['current_stage'],
                'business_importance' => $cfg['business_importance'],
                'status' => $cfg['status'],
                'project_health' => $cfg['project_health'],
                'notes' => $cfg['notes'],
                'last_project_update' => now()->subDays(1),
                'ai_analysis_pending' => false,
            ]);
            $projects[$cfg['code']] = $project;

            $this->seedStagesForProject($project, $cfg['current_stage'], $cfg['code'] === 'PRJ-0001', $pm->id);
            foreach ([[$pm, 'Project Manager'], [$dev, 'Lead Engineer'], [$qa, 'QA Lead'], [$ba, 'Business Analyst']] as [$u, $role]) {
                ProjectMember::create(['project_id' => $project->id, 'user_id' => $u->id, 'role' => $role]);
            }
        }

        $this->seedCrmProjectData($projects['PRJ-0001'], $pm, $dev, $qa, $ba, $cat);
        $this->seedMobileProjectData($projects['PRJ-0002'], $pm, $dev, $qa, $cat);
        $this->seedErpProjectData($projects['PRJ-0003'], $pm, $dev, $ba, $cat);

        return $projects;
    }

    protected function seedStagesForProject(Project $project, string $currentStage, bool $executionBlocked, int $pmId): void
    {
        $currentSort = StageTemplate::where('name', $currentStage)->value('sort_order') ?? 3;
        foreach (StageTemplate::orderBy('sort_order')->get() as $tpl) {
            $status = 'Not Started';
            $progress = 0;
            if ($tpl->sort_order < $currentSort) {
                $status = 'Completed';
                $progress = 100;
            } elseif ($tpl->name === $currentStage) {
                $status = ($executionBlocked && $tpl->name === 'Execution') ? 'Blocked' : 'In Progress';
                $progress = (float) $project->progress;
            }
            ProjectStage::create([
                'project_id' => $project->id,
                'stage_template_id' => $tpl->id,
                'name' => $tpl->name,
                'sort_order' => $tpl->sort_order,
                'status' => $status,
                'progress' => $progress,
                'planned_completion_date' => $project->planned_completion_date,
                'blockers' => ($executionBlocked && $tpl->name === 'Execution')
                    ? 'SAP pricing API production credentials not approved by vendor; sales CPQ sandbox blocked.'
                    : null,
                'responsible_user_id' => $pmId,
            ]);
        }
    }

    protected function seedCrmProjectData(Project $p, User $pm, User $dev, User $qa, User $ba, array $cat): void
    {
        $executionStage = $p->stages()->where('name', 'Execution')->first();
        $tasks = [
            ['TSK-0001', 'Finalize CPQ rule set for retail bundles', 'Blocked', 25, 5, $dev, -3, 'Legal review on discount stacking rules'],
            ['TSK-0002', 'SAP pricing API — production credential request', 'In Progress', 60, 4, $dev, 2, null],
            ['TSK-0003', 'Sales pipeline stage migration mapping', 'In Progress', 70, 4, $ba, 4, null],
            ['TSK-0004', 'Full data migration rehearsal #2', 'In Progress', 55, 6, $dev, 6, null],
            ['TSK-0005', 'Azure AD SSO — UAT with pilot reps', 'In Review', 90, 3, $dev, -1, null],
            ['TSK-0006', 'Reporting dashboard — pipeline latency tuning', 'In Progress', 40, 3, $dev, 8, null],
            ['TSK-0007', 'Sales manager training materials', 'Pending', 0, 2, $ba, 10, null],
            ['TSK-0008', 'UAT cycle 1 — regression pack', 'In Progress', 35, 4, $qa, 7, null],
            ['TSK-0009', 'Cutover runbook draft', 'Pending', 10, 2, $pm, 11, null],
            ['TSK-0010', 'Hypercare staffing plan', 'Pending', 0, 1, $pm, 14, null],
        ];
        $this->createTasks($p, $executionStage?->id, $tasks);

        $risks = [
            ['RISK-0001', 'Deadline compression due to blocked CPQ work', 'High', 'Open', 'Risk', 'Execution blocked until pricing API is live; 12-day window to go-live.', 'Escalate vendor ticket #88421; interim manual pricing for pilot only.'],
            ['RISK-0002', 'Data quality in legacy account hierarchies', 'Medium', 'In Progress', 'Risk', '18k accounts with duplicate parent keys found in rehearsal #1.', 'Data stewards cleansing week of 15th; second rehearsal gated on <1% error rate.'],
            ['RISK-0003', 'Sales adoption if SSO rollout slips', 'Medium', 'Open', 'Risk', 'Reps may revert to spreadsheets if login friction persists.', 'Extend pilot SSO group; comms plan with Sales VP.'],
            ['RISK-0004', 'Scope creep — service case module in Phase 1', 'High', 'Open', 'Issue', 'Support team requesting case management in April build.', 'Defer to Phase 2 per charter; change request logged CR-044.'],
        ];
        $this->createRisks($p, $pm, $risks);

        $this->createExpenses($p, $pm, [
            [$cat['hr'], 'CRM functional consultant (Jan–Mar)', 1420000, 75],
            [$cat['dev'], 'Customization sprint — CPQ & APIs', 1280000, 55],
            [$cat['sw'], 'Salesforce licenses & sandboxes', 620000, 40],
            [$cat['dev'], 'Migration tooling subscription', 280000, 30],
            [$cat['hr'], 'Training vendor — sales enablement', 190000, 20],
            [$cat['infra'], 'Azure AD premium seats', 130000, 15],
        ]);

        ProjectBudgetHistory::create([
            'project_id' => $p->id,
            'previous_budget' => 4500000,
            'new_budget' => 4850000,
            'reason' => 'Steering approval CR-038: additional CPQ complexity for outlet promotions',
            'changed_by' => $pm->id,
            'created_at' => now()->subWeeks(3),
        ]);
    }

    protected function seedMobileProjectData(Project $p, User $pm, User $dev, User $qa, array $cat): void
    {
        $executionStage = $p->stages()->where('name', 'Execution')->first();
        $tasks = [
            ['TSK-0011', 'Offline sync conflict resolution', 'In Progress', 75, 5, $dev, 5, null],
            ['TSK-0012', 'Barcode scanner — rugged device testing', 'In Progress', 65, 3, $qa, 3, null],
            ['TSK-0013', 'FCM push — job assignment notifications', 'In Review', 85, 2, $dev, -2, null],
            ['TSK-0014', 'Photo upload compression & retry', 'Completed', 100, 2, $dev, -8, null],
            ['TSK-0015', 'Parts catalog cache refresh', 'In Progress', 50, 3, $dev, 7, null],
            ['TSK-0016', 'iOS TestFlight build 0.9.4 defects', 'In Progress', 45, 4, $qa, 4, null],
            ['TSK-0017', 'Android Play internal track submission', 'Pending', 15, 3, $dev, 12, null],
            ['TSK-0018', 'Pilot technician feedback synthesis', 'In Progress', 30, 2, $pm, 6, null],
            ['TSK-0019', 'App Store privacy nutrition labels', 'Pending', 0, 1, $pm, 14, null],
        ];
        $this->createTasks($p, $executionStage?->id, $tasks);

        $risks = [
            ['RISK-0005', 'Shared developer over-allocated across CRM and mobile', 'High', 'Open', 'Risk', 'Ali at 44h/week across two critical path projects.', 'Shift parts catalog task to contractor for 3 weeks; CRM blocked work deprioritized for Ali.'],
            ['RISK-0006', 'App store review timeline uncertain', 'Medium', 'Open', 'Risk', 'First enterprise MDM deployment; Apple review historically 5–8 days.', 'Submit 18 days before deadline; prepare expedite justification.'],
            ['RISK-0007', 'Offline mode data loss in field tests', 'Medium', 'In Progress', 'Issue', 'Two pilot users lost draft job notes when switching towers.', 'Patch 0.9.5 queued; mandatory upgrade before pilot expansion.'],
        ];
        $this->createRisks($p, $pm, $risks);

        $this->createExpenses($p, $pm, [
            [$cat['dev'], 'Mobile squad contractor (Q1)', 720000, 60],
            [$cat['sw'], 'Firebase, Apple & Google developer programs', 95000, 50],
            [$cat['hr'], 'QA device lab — handset leases', 180000, 45],
            [$cat['dev'], 'CI/CD Mac mini build agent', 240000, 35],
            [$cat['infra'], 'CDN egress — photo uploads', 110000, 20],
            [$cat['hr'], 'Pilot technician stipends', 75000, 10],
        ]);
    }

    protected function seedErpProjectData(Project $p, User $pm, User $dev, User $ba, array $cat): void
    {
        $planStage = $p->stages()->where('name', 'Planning')->first();
        $tasks = [
            ['TSK-0020', 'COA mapping workshop — sign-off pack', 'In Progress', 55, 5, $ba, 10, null],
            ['TSK-0021', 'SAP extractor performance baseline', 'In Progress', 40, 4, $dev, 14, null],
            ['TSK-0022', 'Oracle Fusion GL sandbox access', 'Completed', 100, 2, $dev, -5, null],
            ['TSK-0023', 'Reconciliation exception UX wireframes', 'In Progress', 50, 3, $ba, 8, null],
            ['TSK-0024', 'Security architecture review responses', 'Pending', 5, 2, $pm, 18, null],
            ['TSK-0025', 'CRM account hierarchy import spec', 'In Progress', 30, 3, $ba, 12, null],
            ['TSK-0026', 'Audit trail retention policy alignment', 'Pending', 0, 2, $pm, 22, null],
            ['TSK-0027', 'Vendor middleware PoC environment', 'In Progress', 65, 4, $dev, 6, null],
        ];
        $this->createTasks($p, $planStage?->id, $tasks);

        $risks = [
            ['RISK-0008', 'Dependency on CRM master data completion', 'High', 'Open', 'Risk', 'Revenue recognition fields need PRJ-0001 account model by May 1.', 'Joint weekly sync with CRM BA; interim CSV extract if slip >1 week.'],
            ['RISK-0009', 'Scope creep from operations — manual journal rules', 'Medium', 'Open', 'Risk', 'Controllers requesting 40+ ad-hoc rules in phase 1.', 'Cap at 15 rules; backlog remainder for phase 1.1.'],
            ['RISK-0010', 'SAP team capacity for extractor changes', 'Medium', 'Open', 'Risk', 'Basis team booked until month-end for unrelated patching.', 'Book extractor window April 7–11; escalate if patching slips.'],
        ];
        $this->createRisks($p, $pm, $risks);

        $this->createExpenses($p, $pm, [
            [$cat['hr'], 'Solution architect — discovery phase', 480000, 35],
            [$cat['sw'], 'Middleware vendor PoC licenses', 220000, 28],
            [$cat['hr'], 'Finance SME workshops', 160000, 20],
            [$cat['dev'], 'Integration spike — GL balance sync', 180000, 15],
            [$cat['infra'], 'Secure file transfer appliance', 140000, 8],
        ]);
    }

    protected function createTasks(Project $p, ?int $stageId, array $rows): void
    {
        foreach ($rows as $t) {
            Task::create([
                'task_code' => $t[0],
                'project_id' => $p->id,
                'project_stage_id' => $stageId,
                'title' => $t[1],
                'status' => $t[2],
                'progress' => $t[3],
                'weight' => $t[4],
                'assigned_user_id' => $t[5]->id,
                'due_date' => now()->addDays($t[6]),
                'blocker_reason' => $t[7],
                'priority' => in_array($t[2], ['Blocked', 'In Progress'], true) ? 'High' : 'Medium',
                'estimated_hours' => $t[4] * 16,
                'actual_hours' => round($t[3] / 100 * $t[4] * 16, 1),
                'start_date' => now()->subDays(20),
            ]);
        }
    }

    protected function createRisks(Project $p, User $pm, array $rows): void
    {
        foreach ($rows as $r) {
            ProjectRisk::create([
                'risk_code' => $r[0],
                'project_id' => $p->id,
                'title' => $r[1],
                'severity' => $r[2],
                'status' => $r[3],
                'type' => $r[4],
                'description' => $r[5],
                'mitigation_action' => $r[6],
                'identified_date' => now()->subDays(rand(8, 25)),
                'responsible_user_id' => $pm->id,
                'ai_suggested' => false,
            ]);
        }
    }

    protected function createExpenses(Project $p, User $pm, array $rows): void
    {
        foreach ($rows as $row) {
            [$category, $desc, $amount, $daysAgo] = $row;
            ProjectExpense::create([
                'project_id' => $p->id,
                'expense_category_id' => $category->id,
                'description' => $desc,
                'amount' => $amount,
                'expense_date' => now()->subDays($daysAgo),
                'created_by' => $pm->id,
            ]);
        }
    }

    protected function seedResourcesAndAllocations(array $users, array $projects): void
    {
        $devRes = Resource::create([
            'user_id' => $users['dev']->id,
            'employee_name' => 'Ali Raza',
            'email' => 'dev1@pmoai.com',
            'designation' => 'Lead Integration Engineer',
            'skills' => 'Salesforce, SAP APIs, Laravel, iOS/Android integrations',
            'available_hours_per_week' => 40,
            'availability_status' => 'Allocated',
        ]);
        Resource::create([
            'user_id' => $users['qa']->id,
            'employee_name' => 'Hina Malik',
            'email' => 'qa@pmoai.com',
            'designation' => 'QA Lead',
            'skills' => 'Test automation, mobile UAT, CRM regression',
            'available_hours_per_week' => 40,
            'availability_status' => 'Available',
        ]);

        ResourceAllocation::create(['resource_id' => $devRes->id, 'project_id' => $projects['PRJ-0001']->id, 'allocated_hours_per_week' => 24, 'start_date' => now()->subMonths(3)]);
        ResourceAllocation::create(['resource_id' => $devRes->id, 'project_id' => $projects['PRJ-0002']->id, 'allocated_hours_per_week' => 20, 'start_date' => now()->subMonths(2)]);
        ResourceAllocation::create(['resource_id' => $devRes->id, 'project_id' => $projects['PRJ-0003']->id, 'allocated_hours_per_week' => 12, 'start_date' => now()->subWeeks(5)]);
    }

    protected function seedDependencies(array $projects): void
    {
        ProjectDependency::create([
            'source_project_id' => $projects['PRJ-0001']->id,
            'dependent_project_id' => $projects['PRJ-0003']->id,
            'description' => 'ERP Finance Bridge requires finalized CRM account hierarchy and revenue attribution fields.',
            'dependency_type' => 'Finish-to-Start',
            'required_completion_date' => $projects['PRJ-0001']->planned_completion_date,
            'status' => 'Active',
        ]);
    }

    protected function seedActivityAndNotifications(array $users, array $projects): void
    {
        $pm = $users['pm'];
        $crm = $projects['PRJ-0001'];
        $mobile = $projects['PRJ-0002'];

        $logs = [
            [now()->subDays(14), 'stage_updated', $crm, 'Planning stage marked complete after baseline sign-off'],
            [now()->subDays(12), 'task_updated', $crm, 'TSK-0002 SAP pricing API — vendor ticket opened'],
            [now()->subDays(10), 'risk_added', $crm, 'Logged data quality risk after migration rehearsal #1'],
            [now()->subDays(8), 'expense_added', $crm, 'Posted Q1 consulting invoice'],
            [now()->subDays(6), 'task_updated', $crm, 'TSK-0001 blocked pending Legal on discount rules'],
            [now()->subDays(5), 'project_updated', $mobile, 'Updated TestFlight build notes for pilot group'],
            [now()->subDays(4), 'task_updated', $mobile, 'Offline sync patch tested on Samsung A53'],
            [now()->subDays(3), 'resource_allocated', $mobile, 'Adjusted Ali allocation — CRM critical path'],
            [now()->subDays(2), 'task_updated', $projects['PRJ-0003'], 'COA mapping workshop deck circulated to Finance'],
            [now()->subDays(1), 'project_updated', $crm, 'Steering communique: go-live date reaffirmed with caveats'],
        ];
        foreach ($logs as [$at, $action, $project, $desc]) {
            ActivityLog::create([
                'user_id' => $pm->id,
                'subject_type' => Project::class,
                'subject_id' => $project->id,
                'action' => $action,
                'description' => $desc,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }

        PmoNotification::create([
            'user_id' => $users['admin']->id,
            'project_id' => $crm->id,
            'type' => 'Deadline Risk',
            'severity' => 'High',
            'title' => 'CRM go-live in 12 days with blocked CPQ task',
            'message' => 'TSK-0001 and pricing API work are on the critical path. Budget at 81% with hypercare not yet staffed.',
            'current_stage' => $crm->current_stage,
            'recommended_action' => 'Chair escalation call with vendor and Legal before Thursday steering.',
            'dedupe_key' => 'seed_crm_deadline_'.now()->format('Y-m-d'),
            'is_read' => false,
        ]);

        PmoNotification::create([
            'user_id' => $pm->id,
            'project_id' => $mobile->id,
            'type' => 'AI Project Update',
            'severity' => 'Medium',
            'title' => 'FieldPro: resource overallocation flagged',
            'message' => 'Ali Raza scheduled 44h/week across CRM and mobile until contractor starts.',
            'current_stage' => $mobile->current_stage,
            'recommended_action' => 'Approve contractor SOW or defer parts catalog task.',
            'dedupe_key' => 'seed_mobile_resource',
            'is_read' => false,
        ]);
    }

    protected function seedAiAnalyses(array $projects, Portfolio $portfolio, User $pm): void
    {
        $crm = $projects['PRJ-0001'];
        $mobile = $projects['PRJ-0002'];
        $erp = $projects['PRJ-0003'];

        $olderRun = AiAnalysisRun::create([
            'scope_type' => 'global',
            'scope_id' => null,
            'status' => 'completed',
            'trigger' => 'manual',
            'projects_analyzed' => 3,
            'initiated_by' => $pm->id,
            'started_at' => now()->subDays(10),
            'completed_at' => now()->subDays(10)->addMinutes(6),
        ]);

        $latestRun = AiAnalysisRun::create([
            'scope_type' => 'global',
            'scope_id' => null,
            'status' => 'completed',
            'trigger' => 'scheduler',
            'projects_analyzed' => 3,
            'initiated_by' => null,
            'started_at' => now()->subHours(5),
            'completed_at' => now()->subHours(4),
        ]);

        $analyses = [
            'PRJ-0001' => [
                'rank' => 1,
                'score' => 91.5,
                'health' => 'At Risk',
                'risk' => 'High',
                'attention' => true,
                'understanding' => 'Northline CRM program is in execution with CPQ and SAP pricing integration on the critical path to an April go-live for 180 field reps.',
                'past' => 'Through February, migration rehearsals improved error rates from 4.2% to 1.8%; SSO pilot succeeded with 22 users.',
                'current' => 'Execution stage is blocked on CPQ discount rules and production pricing API credentials. Budget is at 81% with hypercare planning not started.',
                'future' => 'Without API approval within 5 business days, go-live likely slips 2–3 weeks; hypercare staffing must be confirmed before cutover runbook sign-off.',
                'changes' => ['CPQ task blocked by Legal', 'Migration rehearsal #2 in progress', 'Budget increased via CR-038'],
                'reason' => 'Nearest deadline with active blockers and highest business criticality in the portfolio.',
                'stage' => 'Execution is blocked while Planning and Initiation artifacts remain baseline-approved.',
                'cost' => 'Spend PKR 3.92M of 4.85M; EAC trending within 5% if no further scope.',
                'resource' => 'Lead engineer split with mobile program; consider contractor for non-blocked CRM streams.',
                'dep' => 'ERP program waiting on account hierarchy export — slip here cascades to May 1 dependency.',
                'actions' => ['Escalate SAP pricing API ticket with vendor', 'Complete rehearsal #2 before cutover dry-run', 'Finalize hypercare roster and war-room schedule'],
                'trigger' => 'project_updated',
            ],
            'PRJ-0002' => [
                'rank' => 2,
                'score' => 74.0,
                'health' => 'Needs Attention',
                'risk' => 'Medium',
                'attention' => true,
                'understanding' => 'FieldPro delivers offline-capable mobile work orders for 95 technicians with store submission at end of quarter.',
                'past' => 'Photo upload and pilot TestFlight builds stabilized after sync defect fixes in build 0.9.3.',
                'current' => 'Offline conflict handling and iOS defect burn-down in progress; developer shared with CRM at 44h/week.',
                'future' => 'Store review and pilot expansion depend on 0.9.5 patch and MDM profile approval within 18 days.',
                'changes' => ['TestFlight 0.9.4 issued to pilot', 'Resource contention noted with CRM'],
                'reason' => 'Release window is manageable but capacity risk could slip Android track if CRM blockers pull Ali back.',
                'stage' => 'Execution on track functionally; quality and release governance need focus.',
                'cost' => '65% budget consumed; spend pace aligned with MVP scope.',
                'resource' => 'Overallocation on Ali Raza — approve contractor or defer TSK-0015.',
                'dep' => 'No hard external dependency; soft coupling to shared engineering capacity only.',
                'actions' => ['Ship offline sync patch 0.9.5 to pilot', 'Submit Play internal track 12 days before deadline', 'Lock App Store privacy metadata with Legal'],
                'trigger' => 'task_updated',
            ],
            'PRJ-0003' => [
                'rank' => 3,
                'score' => 58.5,
                'health' => 'On Track',
                'risk' => 'Medium',
                'attention' => false,
                'understanding' => 'Finance bridge between SAP ECC and Oracle Fusion with CRM-fed customer master for consolidation.',
                'past' => 'Discovery closed; Fusion sandbox access and middleware PoC environment operational.',
                'current' => 'Planning stage — COA mapping workshop in progress; security review responses due in two weeks.',
                'future' => 'Build phase should start after mapping sign-off; CRM dependency is the main external schedule threat for May.',
                'changes' => ['Workshop deck sent to controllers', 'CRM import spec drafting started'],
                'reason' => 'Adequate float today but dependency on CRM master data requires active coordination.',
                'stage' => 'Planning aligns with 34% progress; no stage blockers.',
                'cost' => 'Early spend at 19% of budget — appropriate for discovery/planning burn.',
                'resource' => 'Part-time engineering sufficient until build gate; watch SAP basis availability in April.',
                'dep' => 'Finish-to-start on CRM account model — monitor weekly with PRJ-0001 BA.',
                'actions' => ['Secure mapping workshop sign-off date', 'Book SAP extractor window April 7–11', 'Cap manual journal rules at 15 for phase 1'],
                'trigger' => 'project_intake',
            ],
        ];

        foreach ([$olderRun, $latestRun] as $runIndex => $run) {
            foreach ($analyses as $code => $a) {
                $project = $projects[$code];
                $rankBump = $runIndex === 0 ? 1 : 0;
                AiProjectAnalysis::create([
                    'ai_analysis_run_id' => $run->id,
                    'project_id' => $project->id,
                    'priority_rank' => $a['rank'],
                    'previous_priority_rank' => $runIndex === 0 ? $a['rank'] + $rankBump : $a['rank'],
                    'priority_score' => $a['score'] - ($runIndex === 0 ? 3 : 0),
                    'priority_score_breakdown' => PmoConstants::DEFAULT_PRIORITY_WEIGHTS,
                    'project_health' => $a['health'],
                    'risk_level' => $a['risk'],
                    'confidence' => 'High',
                    'analysis' => $a['current'].' '.$a['future'],
                    'temporal_insights' => [
                        'understanding' => $a['understanding'],
                        'past' => $a['past'],
                        'current' => $a['current'],
                        'future' => $a['future'],
                    ],
                    'change_trigger' => $runIndex === 1 ? $a['trigger'] : 'manual',
                    'changes_detected' => $a['changes'],
                    'priority_reason' => $a['reason'],
                    'stage_analysis' => $a['stage'],
                    'costing_analysis' => $a['cost'],
                    'resource_analysis' => $a['resource'],
                    'dependency_analysis' => $a['dep'],
                    'recommended_actions' => $a['actions'],
                    'missing_information' => $code === 'PRJ-0003' ? ['Final CRM account export schema from PRJ-0001'] : [],
                    'requires_attention' => $a['attention'],
                    'created_at' => $run->completed_at,
                    'updated_at' => $run->completed_at,
                ]);
            }
        }

        AiPortfolioAnalysis::create([
            'ai_analysis_run_id' => $latestRun->id,
            'portfolio_id' => $portfolio->id,
            'executive_summary' => 'The portfolio has three active programs. CRM Implementation (Northline) is the immediate priority: blocked CPQ work and a 12-day go-live window drive enterprise risk. FieldPro Mobile is feature-complete for MVP but needs capacity relief on shared engineering. ERP Finance Bridge remains in planning with healthy float yet depends on CRM master data timing for a May gate.',
            'portfolio_health' => 'At Risk',
            'top_priority_project_id' => $crm->id,
            'major_risks' => [
                'CRM go-live jeopardy from pricing API and Legal CPQ rules',
                'Developer overallocation between CRM and FieldPro',
                'ERP downstream dependency on CRM account hierarchy',
            ],
            'recommended_actions' => [
                'Run vendor escalation on CRM pricing API this week',
                'Approve mobile contractor SOW or resequence tasks',
                'Hold joint CRM–ERP dependency sync every Monday',
            ],
            'full_response' => [
                'executive_summary' => 'The portfolio has three active programs. CRM Implementation (Northline) is the immediate priority: blocked CPQ work and a 12-day go-live window drive enterprise risk. FieldPro Mobile is feature-complete for MVP but needs capacity relief on shared engineering. ERP Finance Bridge remains in planning with healthy float yet depends on CRM master data timing for a May gate.',
                'predictive_summary' => 'If current blockers persist, CRM is likely to slip 2–3 weeks within the next month while FieldPro store dates hold only if engineering capacity is protected. ERP planning can continue on track but will lose its May integration gate if CRM master data exports move beyond April.',
                'decision_recommendations' => [
                    'Authorize executive escalation with SAP on CRM pricing API within 5 business days',
                    'Approve contingency contractor budget for FieldPro or formally deprioritize CRM non-blocking streams',
                    'Commit to a weekly CRM–ERP dependency board review through May',
                ],
                'portfolio_health' => 'At Risk',
                'top_priority_project_id' => $crm->id,
                'major_risks' => [
                    'CRM go-live jeopardy from pricing API and Legal CPQ rules',
                    'Developer overallocation between CRM and FieldPro',
                    'ERP downstream dependency on CRM account hierarchy',
                ],
                'recommended_actions' => [
                    'Run vendor escalation on CRM pricing API this week',
                    'Approve mobile contractor SOW or resequence tasks',
                    'Hold joint CRM–ERP dependency sync every Monday',
                ],
            ],
        ]);
    }
}