<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'project_number',
        'project_name',
        'customer_name',
        'customer_id',
        'customer_address',
        'quotation_number',
        'po_number',
        'po_date',
        'invoice_number',
        'delivery_date',
        'total_payment_exclude_ppn',
        'ppn_rate',
        'dp_90_percent',
        'dp_90_payment_date',
        'pelunasan_10_percent',
        'pelunasan_10_payment_date',
        'status',
        'current_stage',
        'due_date_settlement',
        'dp_received_at',
        'created_by',
    ];

    protected $casts = [
        'total_payment_exclude_ppn' => 'float',
        'ppn_rate'                  => 'float',
        'dp_90_percent'             => 'float',
        'pelunasan_10_percent'      => 'float',
        'dp_received_at'            => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(Part::class)->orderBy('id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class)->orderBy('created_at')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->customer_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('projects.customer_id', $user->customer_id);
    }
}
