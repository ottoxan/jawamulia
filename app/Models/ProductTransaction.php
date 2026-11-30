<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductTransaction extends Model
{
    protected $table = 'product_transaction';

    protected $fillable = [
        'product_id',
        'stock_type',
        'transaction_type',
        'quantity',
        'transaction_date',
        'status',
        'created_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (ProductTransaction $transaction): bool {
            return $transaction->status !== 'approved' && ! $transaction->isLinkedToLog();
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function packingLog(): HasOne
    {
        return $this->hasOne(PackingLog::class, 'input_product_transaction_id');
    }

    public function isLinkedToLog(): bool
    {
        return $this->packingLog()->exists();
    }
}
