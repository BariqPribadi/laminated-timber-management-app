<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $certifications = ['FSC', 'PEFC', 'SFI', 'ATFS', null];

        return [
            'name' => $this->faker->company(),
            'contact' => $this->faker->name().' - '.$this->faker->phoneNumber(),
            'address' => $this->faker->address(),
            'certification' => $this->faker->randomElement($certifications),
        ];
    }
}
