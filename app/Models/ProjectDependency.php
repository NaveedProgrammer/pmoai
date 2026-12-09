<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDependency extends Model
{
    protected $fillable = [
        'source_project_id', 'dependent_project_id', 'description',
        'dependency_type', 'required_completion_date', 'status',
    ];

    protected $casts = ['required_completion_date' => 'date'];

    public function sourceProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'source_project_id');
    }

    public function dependentProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'dependent_project_id');
    }
}