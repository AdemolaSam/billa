<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'code' => fake()->unique()->bothify('plan-???-##'),
            'name' => fake()->words(2, true),
            'included_units' => fake()->numberBetween(100, 10_000),
            'overage_unit_amount' => fake()->numberBetween(50, 500),
            'active' => true,
        ];
    }
}
