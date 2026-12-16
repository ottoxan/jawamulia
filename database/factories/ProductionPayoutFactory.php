<?php

namespace Database\Factories;

use App\Models\ProductionPayout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductionPayout>
 */
class ProductionPayoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $qty = $this->faker->numberBetween(200, 1500);
        $rate = 45.00;

        return [
            'source_type' => ProductionPayout::SOURCE_GILING,
            'production_day_id' => null,
            'packing_day_id' => null,
            'employee_id' => null,
            'station_id' => null,
            'product_id' => null,
            'work_date' => now()->toDateString(),
            'produced_qty' => $qty,
            'rate' => $rate,
            'total_amount' => round($qty * $rate, 2),
            'status' => ProductionPayout::STATUS_UNPAID,
            'paid_at' => null,
            'paid_by' => null,
        ];
    }

    public function paid(?int $paidBy = null): static
    {
        return $this->state(fn (): array => [
            'status' => ProductionPayout::STATUS_PAID,
            'paid_at' => now(),
            'paid_by' => $paidBy,
        ]);
    }
}
