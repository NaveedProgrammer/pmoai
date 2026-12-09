<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PmoConstants;
use App\Support\PmoPermissions;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PmoPermissions::definitions() as $slug => $meta) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $meta['name'], 'group' => $meta['group']]
            );
        }

        $all = Permission::pluck('id', 'slug');

        $admin = Role::updateOrCreate(
            ['slug' => PmoConstants::ROLE_ADMIN],
            [
                'name' => 'Administrator',
                'description' => 'Full system access',
                'is_system' => true,
            ]
        );
        $admin->permissions()->sync($all->values());

        $pmPerms = [
            PmoPermissions::MANAGE_PORTFOLIOS,
            PmoPermissions::MANAGE_PROJECTS,
            PmoPermissions::MANAGE_TASKS,
            PmoPermissions::MANAGE_STAGES,
            PmoPermissions::MANAGE_RISKS,
            PmoPermissions::MANAGE_BUDGET,
            PmoPermissions::MANAGE_RESOURCES,
            PmoPermissions::RUN_AI_ANALYSIS,
            PmoPermissions::VIEW_REPORTS,
        ];
        $pm = Role::updateOrCreate(
            ['slug' => PmoConstants::ROLE_PM],
            [
                'name' => 'Project Manager',
                'description' => 'Delivery and portfolio operations',
                'is_system' => true,
            ]
        );
        $pm->permissions()->sync($all->only($pmPerms)->values());

        $memberPerms = [
            PmoPermissions::MANAGE_TASKS,
            PmoPermissions::MANAGE_STAGES,
            PmoPermissions::MANAGE_RISKS,
            PmoPermissions::VIEW_REPORTS,
        ];
        $member = Role::updateOrCreate(
            ['slug' => PmoConstants::ROLE_MEMBER],
            [
                'name' => 'Team Member',
                'description' => 'Contribute on assigned projects',
                'is_system' => true,
            ]
        );
        $member->permissions()->sync($all->only($memberPerms)->values());

        foreach (User::whereNull('role_id')->get() as $user) {
            $roleId = Role::where('slug', $user->role)->value('id');
            if ($roleId) {
                $user->update(['role_id' => $roleId]);
            }
        }
    }
}