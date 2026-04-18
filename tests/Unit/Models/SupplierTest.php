<?php

namespace Tests\Unit\Models;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_has_correct_fillable_attributes(): void
    {
        $supplier = new Supplier();

        $this->assertEquals(['name', 'contact', 'address', 'certification'], $supplier->getFillable());
    }

    public function test_supplier_can_be_created_with_all_fields(): void
    {
        $supplier = Supplier::factory()->create([
            'name'          => 'PT Test Supplier',
            'contact'       => 'John Doe - 021-123456',
            'address'       => 'Jakarta, Indonesia',
            'certification' => 'FSC',
        ]);

        $this->assertDatabaseHas('suppliers', [
            'name'          => 'PT Test Supplier',
            'contact'       => 'John Doe - 021-123456',
            'address'       => 'Jakarta, Indonesia',
            'certification' => 'FSC',
        ]);
    }

    public function test_supplier_can_be_created_with_only_name(): void
    {
        $supplier = Supplier::factory()->create([
            'name'          => 'Minimal Supplier',
            'contact'       => null,
            'address'       => null,
            'certification' => null,
        ]);

        $this->assertDatabaseHas('suppliers', ['name' => 'Minimal Supplier']);
        $this->assertNull($supplier->contact);
        $this->assertNull($supplier->address);
        $this->assertNull($supplier->certification);
    }

    public function test_supplier_has_many_layups(): void
    {
        $supplier = Supplier::factory()->create();

        CltLayup::factory()->count(3)->create(['supplier_id' => $supplier->id]);

        $this->assertCount(3, $supplier->layups);
        $this->assertInstanceOf(CltLayup::class, $supplier->layups->first());
    }

    public function test_supplier_layup_relation_returns_empty_when_no_layups(): void
    {
        $supplier = Supplier::factory()->create();

        $this->assertCount(0, $supplier->layups);
    }

    public function test_supplier_soft_deletes(): void
    {
        $supplier = Supplier::factory()->create();
        $id       = $supplier->id;

        $supplier->delete();

        $this->assertSoftDeleted('suppliers', ['id' => $id]);
        $this->assertNull(Supplier::find($id));
        $this->assertNotNull(Supplier::withTrashed()->find($id));
    }

    public function test_supplier_delete_cascades_to_layups(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);

        $supplier->delete();

        $this->assertSoftDeleted('clt_layups', ['id' => $layup->id]);
    }

    public function test_supplier_delete_cascades_to_layers_via_layup(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);
        $layer    = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);

        $supplier->delete();

        $this->assertSoftDeleted('clt_layers', ['id' => $layer->id]);
    }
}
