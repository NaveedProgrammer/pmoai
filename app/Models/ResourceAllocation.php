<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceAllocation extends Model
{
    protected $fillable = [
        'resource_id', 'project_id', 'allocated_hours_per_week',
        'start_date', 'end_date', 'notes',
    ];

    protected $casts = [
        'allocated_hours_per_week' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}