<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JorfTable extends Model
{
    protected $table = 'jorf_table';

    protected $guarded = ['id'];

    protected $casts = [
        'cost_amount'    => 'float',
        'rating'         => 'float',
        'execution_date' => 'date',
        'created_at'     => 'datetime',
        'handled_at'     => 'datetime',
        'updated_at'     => 'datetime',
    ];

    /**
     * Lahat ng logs ng JORF record na ito.
     * jorf_table.jorf_id = jorf_logs.loggable_id
     */
    public function logs(): HasMany
    {
        return $this->hasMany(JorfLog::class, 'loggable_id', 'jorf_id');
    }
}
