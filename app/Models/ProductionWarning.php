<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionWarning extends Model
{
    protected $table = 'production_warning';

    protected $fillable = [
        'source_type',
        'production_day_id',
        'production_log_id',
        'packing_day_id',
        'packing_log_id',
        'employee_id',
        'product_id',
        'deviation_type',
        'material_used',
        'actual_output',
        'expected_min',
        'expected_max',
        'diff',
        'status',
        'message',
        'resolved_at',
        'resolved_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'material_used' => 'decimal:2',
            'actual_output' => 'integer',
            'expected_min' => 'integer',
            'expected_max' => 'integer',
            'diff' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', 'resolved');
    }

    public function productionDay(): BelongsTo
    {
        return $this->belongsTo(ProductionDay::class, 'production_day_id');
    }

    public function productionLog(): BelongsTo
    {
        return $this->belongsTo(ProductionLog::class, 'production_log_id');
    }

    public function packingDay(): BelongsTo
    {
        return $this->belongsTo(PackingDay::class, 'packing_day_id');
    }

    public function packingLog(): BelongsTo
    {
        return $this->belongsTo(PackingLog::class, 'packing_log_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
