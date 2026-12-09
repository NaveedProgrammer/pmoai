<?php

namespace App\Models;

use App\Support\PmoConstants;
use App\Support\PmoPermissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'role_id', 'designation', 'department',
        'phone', 'is_active', 'avatar',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function managedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'project_manager_id');
    }

    public function managedPortfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class, 'manager_id');
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(PmoNotification::class);
    }

    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        $role = $this->relationLoaded('assignedRole')
            ? $this->assignedRole
            : $this->assignedRole()->with('permissions')->first();

        if ($role) {
            return $role->permissions->contains('slug', $slug);
        }

        return false;
    }

    public function isAdministrator(): bool
    {
        if ($this->role === PmoConstants::ROLE_ADMIN) {
            return true;
        }

        return $this->assignedRole?->slug === PmoConstants::ROLE_ADMIN;
    }

    public function isProjectManager(): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }
        $slug = $this->assignedRole?->slug ?? $this->role;

        return $slug === PmoConstants::ROLE_PM;
    }

    public function isTeamMember(): bool
    {
        $slug = $this->assignedRole?->slug ?? $this->role;

        return $slug === PmoConstants::ROLE_MEMBER;
    }

    public function canManageUsers(): bool
    {
        return $this->hasPermission(PmoPermissions::MANAGE_USERS);
    }

    public function canManageSettings(): bool
    {
        return $this->hasPermission(PmoPermissions::MANAGE_SETTINGS);
    }
}