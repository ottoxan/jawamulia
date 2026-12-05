<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Material extends Model
{
    protected $table = 'material';

    protected $fillable = [
        'code',
        'name',
        'material_type',
        'unit',
        'description',
    ];

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => filled($value) ? strtoupper(trim($value)) : null,
        );
    }

    public function stock(): HasOne
    {
        return $this->hasOne(MaterialStock::class);
    }

    public function scrapItems(): HasMany
    {
        return $this->hasMany(ScrapItem::class, 'material_id');
    }
}
