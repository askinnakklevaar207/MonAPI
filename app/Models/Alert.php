<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = [
        'target_id', 
        'incident_id', 
        'type',
        'severity', 
        'dedup_key', 
        'payload',
        'created_at', 
        'resolved_at'
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public $timestamps = false;

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}