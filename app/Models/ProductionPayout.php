<?php

namespace App\Models;

use Database\Factories\ProductionPayoutFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionPayout extends Model
{
    /** @use HasFactory<ProductionPayoutFactory> */
    use HasFactory;

    public const string SOURCE_GILING = 'giling';

    public const string SOURCE_KEMAS = 'kemas';

    public const string STATUS_UNPAID = 'unpaid';

    public const string STATUS_PAID = 'paid';

    protected $table = 'production_payouts';

    protected $fillable = [
        'source_type',
        'production_day_id',
        'packing_day_id',
        'employee_id',
        'station_id',
        'product_id',
        'work_date',
        'produced_qty',
        'rate',
        'total_amount',
        'status',
        'paid_at',
        'paid_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'produced_qty' => 'integer',
            'rate' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function productionDay(): BelongsTo
    {
        return $this->belongsTo(ProductionDay::class, 'production_day_id');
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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isUnpaid(): bool
    {
        return $this->status === self::STATUS_UNPAID;
    }
}
