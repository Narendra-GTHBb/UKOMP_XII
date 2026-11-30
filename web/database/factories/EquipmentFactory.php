<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        $equipmentValue = fake()->numberBetween(200000, 3000000);
        $depositPercentage = fake()->randomElement([20, 30, 50]);

        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'price_per_day' => fake()->numberBetween(20000, 150000),
            'equipment_value' => $equipmentValue,
            'deposit_percentage' => $depositPercentage,
            'deposit_amount' => $equipmentValue * $depositPercentage / 100,
            'stock' => fake()->numberBetween(1, 10),
            'is_active' => true,
            'created_by' => User::factory()->state(['role' => 'admin']),
        ];
    }
}
