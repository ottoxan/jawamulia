<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrapRecord extends Model
{
    protected $table = 'scrap_records';

    protected $fillable = [
        'product_id',
        'rejected_qty',
        'scrapped_by',
        'scrap_date',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rejected_qty' => 'integer',
            'scrap_date' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function scrappedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scrapped_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ScrapItem::class, 'scrap_id');
    }

    public function getPrimaryItem(): ?ScrapItem
    {
        return $this->items->first();
    }

    public function getTransactionStatus(): string
    {
        return $this->getPrimaryItem()?->materialTransaction?->status ?? 'pending';
    }

    public function getRejectionReason(): ?string
    {
        $transaction = $this->getPrimaryItem()?->materialTransaction;

        if ($transaction?->status !== 'rejected') {
            return null;
        }

        return $transaction->notes;
    }
}
