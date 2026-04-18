<?php

namespace Tests\Unit\Models;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CltLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_layer_has_correct_fillable_attributes(): void
    {
        $layer = new CltLayer();

        $this->assertEquals(['layup_id', 'layer_order', 'thickness', 'width', 'angle'], $layer->getFillable());
    }

    public function test_layer_belongs_to_layup(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);
        $layer    = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);

        $this->assertInstanceOf(CltLayup::class, $layer->layup);
        $this->assertEquals($layup->id, $layer->layup->id);
    }

    public function test_layer_can_be_created_with_all_fields(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        $layer = CltLayer::factory()->create([
            'layup_id'    => $layup->id,
            'layer_order' => 1,
            'thickness'   => 40.0,
            'width'       => 1200.0,
            'angle'       => 0.0,
        ]);

        $this->assertDatabaseHas('clt_layers', [
            'layup_id'    => $layup->id,
            'layer_order' => 1,
            'thickness'   => 40.0,
            'width'       => 1200.0,
            'angle'       => 0.0,
        ]);
    }

    public function test_layer_soft_deletes(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);
        $layer    = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);
        $id       = $layer->id;

        $layer->delete();

        $this->assertSoftDeleted('clt_layers', ['id' => $id]);
        $this->assertNull(CltLayer::find($id));
        $this->assertNotNull(CltLayer::withTrashed()->find($id));
    }

    public function test_layer_stores_decimal_values_accurately(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        $layer = CltLayer::factory()->create([
            'layup_id'    => $layup->id,
            'layer_order' => 1,
            'thickness'   => 40.5,
            'width'       => 1200.75,
            'angle'       => 90.0,
        ]);

        $layer->refresh();

        $this->assertEquals(40.5,    (float) $layer->thickness);
        $this->assertEquals(1200.75, (float) $layer->width);
        $this->assertEquals(90.0,    (float) $layer->angle);
    }
}
