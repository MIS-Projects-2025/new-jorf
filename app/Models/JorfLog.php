<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JorfLog extends Model
{
    protected $table = 'jorf_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata'   => 'array',
        'action_at'  => 'datetime',
    ];

    /**
     * Yung main na record na nilagyan ng log (polymorphic).
     */
    public function loggable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Related record (polymorphic din via related_type/related_id).
     */
    public function related(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'related_type', 'related_id');
    }

    /**
     * Yung JORF record na pinatutungkulan ng log.
     * jorf_logs.loggable_id = jorf_table.jorf_id
     */
    public function jorf(): BelongsTo
    {
        return $this->belongsTo(JorfTable::class, 'loggable_id', 'jorf_id');
    }
}
