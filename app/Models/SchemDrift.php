<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaDrift extends Model
{
    protected $fillable = [
        'target_id',
        'old_snapshot_id', 
        'new_snapshot_id',
        'diff_json', 
        'severity', 
        'detected_at'
    ];

    protected $casts = [
        'diff_json' => 'array',
        'detected_at' => 'datetime',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }

    public function oldSnapshot(): BelongsTo
    {
        return $this->belongsTo(SchemaSnapshot::class, 'old_snapshot_id');
    }

    public function newSnapshot(): BelongsTo
    {
        return $this->belongsTo(SchemaSnapshot::class, 'new_snapshot_id');
    }
}
