<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Target extends Model
{
    protected $fillable = [
        'team_id', 
        'name', 
        'type', 
        'url', 
        'method',
        'headers', 
        'body', 
        'expected_schema',
        'interval_seconds', 
        'is_active'
    ];

    protected $casts = [
        'headers' => 'array',
        'body' => 'array',
        'expected_schema' => 'array',
        'is_active' => 'boolean',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function schemaSnapshots(): HasMany
    {
        return $this->hasMany(SchemaSnapshot::class);
    }

    public function schemaDrifts(): HasMany
    {
        return $this->hasMany(SchemaDrift::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }
}