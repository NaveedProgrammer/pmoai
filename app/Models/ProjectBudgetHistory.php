<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectBudgetHistory extends Model
{
    protected $table = 'project_budget_history';

    protected $fillable = ['project_id', 'previous_budget', 'new_budget', 'reason', 'changed_by'];

    protected $casts = [
        'previous_budget' => 'decimal:2',
        'new_budget' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}