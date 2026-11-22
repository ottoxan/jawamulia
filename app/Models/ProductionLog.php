<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionLog extends Model
{
    protected $table = 'production_log';

    protected $fillable = [
        'production_day_id',
        'employee_id',
        'station_id',
        'batch_number',
        'output_product_id',
        'material_transaction_id',
        'tobacco_used',
        'produced_qty',
        'rejected_qty',
        'production_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tobacco_used' => 'float',
            'produced_qty' => 'integer',
            'rejected_qty' => 'integer',
            'batch_number' => 'integer',
            'production_date' => 'date',
        ];
    }

    public function productionDay(): BelongsTo
    {
        return $this->belongsTo(ProductionDay::class, 'production_day_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(WorkingStation::class, 'station_id');
    }

    public function outputProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'output_product_id');
    }

    public function materialTransaction(): BelongsTo
    {
        return $this->belongsTo(MaterialTransaction::class, 'material_transaction_id');
    }
}
