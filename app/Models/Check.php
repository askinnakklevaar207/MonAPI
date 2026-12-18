<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Check extends Model
{
    protected $fillable = [
        'target_id', 
        'status', 
        'http_code',
        'latency_ms', 
        'response_hash',
        'error_message', 
        'checked_at'
    ];

    protected $casts = [
        'latency_ms' => 'float',
        'checked_at' => 'datetime',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}
