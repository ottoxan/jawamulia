<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrapItem extends Model
{
    protected $table = 'scrap_items';

    protected $fillable = [
        'scrap_id',
        'material_id',
        'material_transaction_id',
        'recovered_qty',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recovered_qty' => 'decimal:2',
        ];
    }

    public function scrapRecord(): BelongsTo
    {
        return $this->belongsTo(ScrapRecord::class, 'scrap_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function materialTransaction(): BelongsTo
    {
        return $this->belongsTo(MaterialTransaction::class, 'material_transaction_id');
    }
}
