<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Material extends Model
{
    protected $table = 'material';

    protected $fillable = [
        'name',
        'material_type',
        'unit',
        'description',
    ];

    public function stock(): HasOne
    {
        return $this->hasOne(MaterialStock::class);
    }

    public function scrapItems(): HasMany
    {
        return $this->hasMany(ScrapItem::class, 'material_id');
    }
}
