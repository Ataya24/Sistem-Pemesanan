<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Part extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'project_id',
        'part_name',
        'quantity',
        'unit',
        'unit_price',
        'amount',
    ];

    protected $casts = [
        'quantity'   => 'integer',
        'unit_price' => 'float',
        'amount'     => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
