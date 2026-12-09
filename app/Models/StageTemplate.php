<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StageTemplate extends Model
{
    protected $fillable = ['name', 'description', 'sort_order', 'is_default', 'is_active'];
}