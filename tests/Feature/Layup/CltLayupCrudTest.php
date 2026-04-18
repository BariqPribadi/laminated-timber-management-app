<?php

namespace Tests\Feature\Layup;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CltLayupCrudTest extends TestCase
{
    use RefreshDatabase;

    private User     $user;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user     = User::factory()->create();
        $this->supplier = Supplier::factory()->create();
    }

    public function test_index_redirects_guests(): void
    {
        $this->get(route('layups.index'))->assertRedirect(route('login'));
    }

    public function test_index_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('layups.index'))
            ->assertOk();
    }

    public function test_index_shows_layups_with_supplier(): void
    {
        CltLayup::factory()->count(3)->create(['supplier_id' => $this->supplier->id]);

        $this->actingAs($this->user)
            ->get(route('layups.index'))
            ->assertOk()
            ->assertViewHas('layups');
    }

    public function test_index_paginates_to_8_per_page(): void
    {
        CltLayup::factory()->count(12)->create(['supplier_id' => $this->supplier->id]);

        $response = $this->actingAs($this->user)->get(route('layups.index'));
        $layups   = $response->viewData('layups');

        $this->assertEquals(8, $layups->perPage());
    }

    public function test_index_filters_by_supplier(): void
    {
        $s2 = Supplier::factory()->create(['name' => 'Other Supplier']);
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'name' => 'Layup from S1']);
        CltLayup::factory()->create(['supplier_id' => $s2->id, 'name' => 'Layup from S2']);

        $response = $this->actingAs($this->user)
            ->get(route('layups.index', ['supplier' => $this->supplier->name]));

        $layups = $response->viewData('layups');
        $this->assertEquals(1, $layups->total());
        $this->assertEquals('Layup from S1', $layups->first()->name);
    }

    public function test_index_filters_by_status(): void
    {
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'status' => 'active']);
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'status' => 'archived']);

        $response = $this->actingAs($this->user)
            ->get(route('layups.index', ['status' => 'archived']));

        $layups = $response->viewData('layups');
        $this->assertEquals(1, $layups->total());
    }

    public function test_create_nested_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('suppliers.layups.create', $this->supplier))
            ->assertOk();
    }

    public function test_create_standalone_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('layups.create'))
            ->assertOk();
    }

    public function test_store_nested_creates_layup_under_supplier(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.store', $this->supplier), [
                'name'    => 'New Layup',
                'species' => 'Pine',
                'status'  => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layups', [
            'name'        => 'New Layup',
            'supplier_id' => $this->supplier->id,
        ]);
    }

    public function test_store_validates_name_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.store', $this->supplier), [
                'name'   => '',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_status_enum(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.store', $this->supplier), [
                'name'   => 'Layup',
                'status' => 'invalid_status',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_store_validates_status_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.store', $this->supplier), [
                'name' => 'Layup',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_store_standalone_creates_layup_with_supplier_id(): void
    {
        $this->actingAs($this->user)
            ->post(route('layups.store'), [
                'name'        => 'Standalone Layup',
                'species'     => 'Oak',
                'status'      => 'draft',
                'supplier_id' => $this->supplier->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layups', [
            'name'        => 'Standalone Layup',
            'supplier_id' => $this->supplier->id,
        ]);
    }

    public function test_store_standalone_validates_supplier_exists(): void
    {
        $this->actingAs($this->user)
            ->post(route('layups.store'), [
                'name'        => 'Layup',
                'status'      => 'active',
                'supplier_id' => 9999,
            ])
            ->assertSessionHasErrors('supplier_id');
    }

    public function test_show_returns_200(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $this->actingAs($this->user)
            ->get(route('suppliers.layups.show', [$this->supplier, $layup]))
            ->assertOk()
            ->assertViewHas('layup');
    }

    public function test_show_displays_layers_ordered_by_layer_order(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 3, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 35, 'width' => 1200, 'angle' => 90]);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.layups.show', [$this->supplier, $layup]));

        $layupData = $response->viewData('layup');
        $this->assertEquals(1, $layupData->layers->first()->layer_order);
    }

    public function test_edit_returns_200(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $this->actingAs($this->user)
            ->get(route('suppliers.layups.edit', [$this->supplier, $layup]))
            ->assertOk()
            ->assertViewHas('layup');
    }

    public function test_update_updates_layup_and_redirects_to_show(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'name' => 'Old Name', 'status' => 'draft']);

        $this->actingAs($this->user)
            ->patch(route('suppliers.layups.update', [$this->supplier, $layup]), [
                'name'    => 'Updated Layup',
                'species' => 'Spruce',
                'status'  => 'active',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layups', ['id' => $layup->id, 'name' => 'Updated Layup', 'status' => 'active']);
    }

    public function test_update_with_redirect_back_index_redirects_to_layups_index(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $this->actingAs($this->user)
            ->patch(route('suppliers.layups.update', [$this->supplier, $layup]), [
                'name'          => 'Updated',
                'status'        => 'active',
                'redirect_back' => 'index',
            ])
            ->assertRedirect(route('layups.index'));
    }

    public function test_update_validates_status_enum(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $this->actingAs($this->user)
            ->patch(route('suppliers.layups.update', [$this->supplier, $layup]), [
                'name'   => 'Layup',
                'status' => 'unknown',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_destroy_soft_deletes_layup(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $this->actingAs($this->user)
            ->delete(route('suppliers.layups.destroy', [$this->supplier, $layup]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('clt_layups', ['id' => $layup->id]);
    }

    public function test_destroy_cascades_to_layers(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);
        $layer = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->delete(route('suppliers.layups.destroy', [$this->supplier, $layup]));

        $this->assertSoftDeleted('clt_layers', ['id' => $layer->id]);
    }
}
