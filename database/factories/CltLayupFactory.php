<?php

namespace Database\Factories;

use App\Models\CltLayup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CltLayup>
 */
class CltLayupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $species = ['Spruce', 'Pine', 'Fir', 'Larch', 'Douglas Fir', 'Hemlock'];

        return [
            'name' => 'Layup '.$this->faker->bothify('??-###'),
            'species' => $this->faker->randomElement($species),
            'status' => $this->faker->randomElement(['active', 'draft', 'archived']),
            'supplier_id' => null,
        ];
    }
}
