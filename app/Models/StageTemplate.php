<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StageTemplate extends Model
{
    protected $fillable = [
        'name', 'description', 'progress_percent', 'mapped_project_status',
        'completion_criteria', 'watch_risks', 'is_terminal',
        'sort_order', 'is_default', 'is_active',
    ];

    protected $casts = [
        'progress_percent' => 'integer',
        'completion_criteria' => 'array',
        'watch_risks' => 'array',
        'is_terminal' => 'boolean',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];
}