<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $table = 'products';

    protected $fillable = [
        'code',
        'name',
        'unit',
        'product_type',
        'description',
        'status',
    ];

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class, 'product_id');
    }

    public function goodStock(): HasOne
    {
        return $this->hasOne(ProductStock::class, 'product_id')->where('stock_type', 'good');
    }

    public function rejectedStock(): HasOne
    {
        return $this->hasOne(ProductStock::class, 'product_id')->where('stock_type', 'rejected');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ProductTransaction::class, 'product_id');
    }

    public function bomItems(): HasMany
    {
        return $this->hasMany(BomItem::class, 'product_id');
    }

    public function productionStandard(): HasOne
    {
        return $this->hasOne(ProductionStandards::class, 'product_id');
    }

    public function productionRate(): HasOne
    {
        return $this->hasOne(ProductionRate::class, 'product_id');
    }

    public function scrapRecords(): HasMany
    {
        return $this->hasMany(ScrapRecord::class, 'product_id');
    }
}
