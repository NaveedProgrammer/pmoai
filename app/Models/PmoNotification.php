<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PmoNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id', 'project_id', 'type', 'severity', 'title', 'message',
        'current_stage', 'recommended_action', 'dedupe_key', 'is_read', 'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}