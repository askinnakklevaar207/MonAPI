<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaSnapshot extends Model
{
    protected $fillable = [
        'target_id', 
        'schema_json', 
        'hash', 
        'detected_at'
    ];

    protected $casts = [
        'schema_json' => 'array',
        'detected_at' => 'datetime',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}
