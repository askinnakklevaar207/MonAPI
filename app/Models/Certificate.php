<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    protected $fillable = [
        'target_id',
        'issuer', 
        'subject', 
        'fingerprint',
        'valid_from', 
        'valid_to', 
        'days_left', 
        'checked_at'
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'checked_at' => 'datetime',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}