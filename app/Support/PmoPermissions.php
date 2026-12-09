<?php

namespace App\Support;

class PmoPermissions
{
    public const MANAGE_SETTINGS = 'manage_settings';

    public const MANAGE_USERS = 'manage_users';

    public const MANAGE_ROLES = 'manage_roles';

    public const MANAGE_PORTFOLIOS = 'manage_portfolios';

    public const MANAGE_PROJECTS = 'manage_projects';

    public const MANAGE_TASKS = 'manage_tasks';

    public const MANAGE_STAGES = 'manage_stages';

    public const MANAGE_RISKS = 'manage_risks';

    public const MANAGE_BUDGET = 'manage_budget';

    public const MANAGE_RESOURCES = 'manage_resources';

    public const RUN_AI_ANALYSIS = 'run_ai_analysis';

    public const VIEW_REPORTS = 'view_reports';

  /**
     * @return array<string, array{name: string, group: string}>
     */
    public static function definitions(): array
    {
        return [
            self::MANAGE_SETTINGS => ['name' => 'Manage application settings', 'group' => 'Administration'],
            self::MANAGE_USERS => ['name' => 'Create and edit users', 'group' => 'Administration'],
            self::MANAGE_ROLES => ['name' => 'Create roles and assign permissions', 'group' => 'Administration'],
            self::MANAGE_PORTFOLIOS => ['name' => 'Manage portfolios', 'group' => 'PMO'],
            self::MANAGE_PROJECTS => ['name' => 'Create and edit projects', 'group' => 'PMO'],
            self::MANAGE_TASKS => ['name' => 'Create, edit, and complete tasks', 'group' => 'Delivery'],
            self::MANAGE_STAGES => ['name' => 'Update project stages', 'group' => 'Delivery'],
            self::MANAGE_RISKS => ['name' => 'Create, edit, and resolve risks & issues', 'group' => 'Delivery'],
            self::MANAGE_BUDGET => ['name' => 'Manage expenses and budget', 'group' => 'Financial'],
            self::MANAGE_RESOURCES => ['name' => 'Manage team resources', 'group' => 'PMO'],
            self::RUN_AI_ANALYSIS => ['name' => 'Run AI portfolio and project analysis', 'group' => 'AI'],
            self::VIEW_REPORTS => ['name' => 'View reports', 'group' => 'PMO'],
        ];
    }

    public static function slugs(): array
    {
        return array_keys(self::definitions());
    }
}