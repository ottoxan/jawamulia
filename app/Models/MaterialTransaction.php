<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialTransaction extends Model
{
    protected $table = 'material_transaction';

    protected $fillable = [
        'material_id',
        'transaction_type',
        'quantity',
        'status',
        'notes',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::deleting(function (MaterialTransaction $transaction): bool {
            return $transaction->status !== 'approved' && ! $transaction->isLinkedToLog();
        });
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function productionLogs(): HasMany
    {
        return $this->hasMany(ProductionLog::class, 'material_transaction_id');
    }

    public function scrapItems(): HasMany
    {
        return $this->hasMany(ScrapItem::class, 'material_transaction_id');
    }

    public function isLinkedToLog(): bool
    {
        return $this->productionLogs()->exists() || $this->scrapItems()->exists();
    }
}
