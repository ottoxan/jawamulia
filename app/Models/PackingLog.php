<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackingLog extends Model
{
    protected $table = 'packing_logs';

    protected $fillable = [
        'packing_day_id',
        'employee_id',
        'station_id',
        'batch_number',
        'input_product_id',
        'output_product_id',
        'input_product_transaction_id',
        'product_used',
        'packed_qty',
        'pelekatan_qty',
        'non_pita_qty',
        'rejected_qty',
        'packing_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'batch_number' => 'integer',
            'product_used' => 'integer',
            'packed_qty' => 'integer',
            'pelekatan_qty' => 'integer',
            'non_pita_qty' => 'integer',
            'rejected_qty' => 'integer',
            'packing_date' => 'date',
        ];
    }

    public function packingDay(): BelongsTo
    {
        return $this->belongsTo(PackingDay::class, 'packing_day_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(WorkingStation::class, 'station_id');
    }

    public function inputProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'input_product_id');
    }

    public function outputProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'output_product_id');
    }

    public function inputProductTransaction(): BelongsTo
    {
        return $this->belongsTo(ProductTransaction::class, 'input_product_transaction_id');
    }
}
