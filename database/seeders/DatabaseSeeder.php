<?php

namespace Database\Seeders;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Supplier::factory(10)->create()->each(function ($supplier) {
            CltLayup::factory(rand(2, 6))->create([
                'supplier_id' => $supplier->id,
            ])->each(function ($layup) {
                $layerCount = rand(3, 7);
                foreach (range(1, $layerCount) as $order) {
                    CltLayer::factory()->create([
                        'layup_id' => $layup->id,
                        'layer_order' => $order,
                        'angle' => ($order % 2 === 0) ? 90 : 0,
                    ]);
                }
            });
        });

        $this->call([
        ]);
    }
}
