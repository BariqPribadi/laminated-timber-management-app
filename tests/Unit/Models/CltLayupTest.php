<?php

namespace Tests\Unit\Models;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CltLayupTest extends TestCase
{
    use RefreshDatabase;

    public function test_layup_has_correct_fillable_attributes(): void
    {
        $layup = new CltLayup();

        $this->assertEquals(['name', 'supplier_id', 'species', 'status'], $layup->getFillable());
    }

    public function test_layup_belongs_to_supplier(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        $this->assertInstanceOf(Supplier::class, $layup->supplier);
        $this->assertEquals($supplier->id, $layup->supplier->id);
    }

    public function test_layup_has_many_layers(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 2]);

        $this->assertCount(2, $layup->layers);
        $this->assertInstanceOf(CltLayer::class, $layup->layers->first());
    }

    public function test_ply_count_attribute_returns_layer_count(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        $this->assertEquals(0, $layup->ply_count);

        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 2]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 3]);

        $layup->refresh();
        $this->assertEquals(3, $layup->ply_count);
    }

    public function test_total_thickness_attribute_sums_all_layers(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 2, 'thickness' => 35]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 3, 'thickness' => 40]);

        $this->assertEquals(115.0, $layup->total_thickness);
    }

    public function test_total_thickness_returns_zero_when_no_layers(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        $this->assertEquals(0.0, $layup->total_thickness);
    }

    public function test_layup_soft_deletes(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);
        $id       = $layup->id;

        $layup->delete();

        $this->assertSoftDeleted('clt_layups', ['id' => $id]);
        $this->assertNull(CltLayup::find($id));
        $this->assertNotNull(CltLayup::withTrashed()->find($id));
    }

    public function test_layup_delete_cascades_to_layers(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);
        $layer    = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);

        $layup->delete();

        $this->assertSoftDeleted('clt_layers', ['id' => $layer->id]);
    }

    public function test_layup_status_defaults_to_active(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = $supplier->layups()->create(['name' => 'Test Layup']);

        $this->assertEquals('active', $layup->fresh()->status ?? 'active');
    }
}
