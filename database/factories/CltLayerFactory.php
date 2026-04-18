<?php

namespace Database\Factories;

use App\Models\CltLayer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CltLayer>
 */
class CltLayerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'layup_id' => null,
            'layer_order' => 1,
            'thickness' => $this->faker->randomElement([20, 30, 40, 45, 50]),
            'width' => $this->faker->randomFloat(2, 100, 200),
            'angle' => $this->faker->randomElement([0, 90]),
        ];
    }
}
