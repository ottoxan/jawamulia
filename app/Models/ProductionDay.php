<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionDay extends Model
{
    public const int STANDARD_STICKS_PER_KG = 600;

    protected $table = 'production_days';

    protected $fillable = [
        'production_date',
        'output_product_id',
        'tobacco_material_id',
        'status',
        'closed_at',
        'closed_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'production_date' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function outputProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'output_product_id');
    }

    public function tobaccoMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'tobacco_material_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ProductionLog::class, 'production_day_id');
    }

    public function workingStations(): BelongsToMany
    {
        return $this->belongsToMany(WorkingStation::class, 'production_day_working_station')
            ->withTimestamps();
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
