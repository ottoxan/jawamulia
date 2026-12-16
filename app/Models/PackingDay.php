<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PackingDay extends Model
{
    protected $table = 'packing_days';

    protected $fillable = [
        'packing_date',
        'input_product_id',
        'output_product_id',
        'sticks_per_pack',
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
            'packing_date' => 'date',
            'sticks_per_pack' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    public function inputProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'input_product_id');
    }

    public function outputProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'output_product_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PackingLog::class, 'packing_day_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(ProductionPayout::class, 'packing_day_id');
    }

    public function workingStations(): BelongsToMany
    {
        return $this->belongsToMany(WorkingStation::class, 'packing_day_working_station')
            ->withTimestamps();
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
