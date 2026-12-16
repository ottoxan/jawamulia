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

    public function payouts(): HasMany
    {
        return $this->hasMany(ProductionPayout::class, 'production_day_id');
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

    public function hasProductStandard(): bool
    {
        return $this->outputProduct?->productionStandard !== null;
    }

    public function getStandardMinPerKg(): int
    {
        return (int) ($this->outputProduct?->productionStandard?->min ?? self::STANDARD_STICKS_PER_KG);
    }

    public function getStandardMaxPerKg(): int
    {
        return (int) ($this->outputProduct?->productionStandard?->max ?? self::STANDARD_STICKS_PER_KG);
    }

    public function getStandardRangeLabel(): string
    {
        $min = $this->getStandardMinPerKg();
        $max = $this->getStandardMaxPerKg();

        if ($min === $max) {
            return number_format($min, 0, ',', '.');
        }

        return number_format($min, 0, ',', '.').'–'.number_format($max, 0, ',', '.');
    }

    /**
     * @return array{std_min: int, std_max: int, diff: int, status: string}
     */
    public function evaluateStandard(float $kg, int $real): array
    {
        $stdMin = (int) round($kg * $this->getStandardMinPerKg());
        $stdMax = (int) round($kg * $this->getStandardMaxPerKg());

        if ($kg <= 0) {
            return [
                'std_min' => 0,
                'std_max' => 0,
                'diff' => 0,
                'status' => 'none',
            ];
        }

        if ($real < $stdMin) {
            return [
                'std_min' => $stdMin,
                'std_max' => $stdMax,
                'diff' => $real - $stdMin,
                'status' => 'below',
            ];
        }

        if ($real > $stdMax) {
            return [
                'std_min' => $stdMin,
                'std_max' => $stdMax,
                'diff' => $real - $stdMax,
                'status' => 'above',
            ];
        }

        return [
            'std_min' => $stdMin,
            'std_max' => $stdMax,
            'diff' => 0,
            'status' => 'within',
        ];
    }
}
