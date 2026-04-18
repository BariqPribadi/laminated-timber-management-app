<?php

namespace Tests\Feature\Layer;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CltLayerCrudTest extends TestCase
{
    use RefreshDatabase;

    private User     $user;
    private Supplier $supplier;
    private CltLayup $layup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user     = User::factory()->create();
        $this->supplier = Supplier::factory()->create();
        $this->layup    = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);
    }

    public function test_index_redirects_guests(): void
    {
        $this->get(route('layers.index'))->assertRedirect(route('login'));
    }

    public function test_index_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('layers.index'))
            ->assertOk();
    }

    public function test_index_shows_layers_view_data(): void
    {
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->get(route('layers.index'))
            ->assertOk()
            ->assertViewHas('layers')
            ->assertViewHas('allSuppliers')
            ->assertViewHas('allLayups');
    }

    public function test_index_paginates_to_8_per_page(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => $i]);
        }

        $response = $this->actingAs($this->user)->get(route('layers.index'));
        $layers   = $response->viewData('layers');

        $this->assertEquals(8, $layers->perPage());
    }

    public function test_index_filters_by_supplier(): void
    {
        $s2    = Supplier::factory()->create(['name' => 'Other Supplier']);
        $l2    = CltLayup::factory()->create(['supplier_id' => $s2->id]);
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);
        CltLayer::factory()->create(['layup_id' => $l2->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.index', ['supplier' => $this->supplier->name]));

        $layers = $response->viewData('layers');
        $this->assertEquals(1, $layers->total());
    }

    public function test_create_nested_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('suppliers.layups.layers.create', [$this->supplier, $this->layup]))
            ->assertOk();
    }

    public function test_create_standalone_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('layers.create'))
            ->assertOk();
    }

    public function test_store_nested_creates_layer(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.layers.store', [$this->supplier, $this->layup]), [
                'layer_order' => 1,
                'thickness'   => 40,
                'width'       => 1200,
                'angle'       => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', [
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
        ]);
    }

    public function test_store_validates_layer_order_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.layers.store', [$this->supplier, $this->layup]), [
                'thickness' => 40,
                'width'     => 1200,
                'angle'     => 0,
            ])
            ->assertSessionHasErrors('layer_order');
    }

    public function test_store_validates_layer_order_is_integer(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.layers.store', [$this->supplier, $this->layup]), [
                'layer_order' => 'abc',
                'thickness'   => 40,
                'width'       => 1200,
                'angle'       => 0,
            ])
            ->assertSessionHasErrors('layer_order');
    }

    public function test_store_validates_thickness_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.layers.store', [$this->supplier, $this->layup]), [
                'layer_order' => 1,
                'width'       => 1200,
                'angle'       => 0,
            ])
            ->assertSessionHasErrors('thickness');
    }

    public function test_store_validates_width_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.layers.store', [$this->supplier, $this->layup]), [
                'layer_order' => 1,
                'thickness'   => 40,
                'angle'       => 0,
            ])
            ->assertSessionHasErrors('width');
    }

    public function test_store_validates_angle_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.layups.layers.store', [$this->supplier, $this->layup]), [
                'layer_order' => 1,
                'thickness'   => 40,
                'width'       => 1200,
            ])
            ->assertSessionHasErrors('angle');
    }

    public function test_store_standalone_creates_layer_with_layup_id(): void
    {
        $this->actingAs($this->user)
            ->post(route('layers.store'), [
                'layup_id'    => $this->layup->id,
                'layer_order' => 1,
                'thickness'   => 45,
                'width'       => 1000,
                'angle'       => 90,
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', [
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 45,
        ]);
    }

    public function test_store_standalone_validates_layup_exists(): void
    {
        $this->actingAs($this->user)
            ->post(route('layers.store'), [
                'layup_id'    => 9999,
                'layer_order' => 1,
                'thickness'   => 40,
                'width'       => 1200,
                'angle'       => 0,
            ])
            ->assertSessionHasErrors('layup_id');
    }

    public function test_edit_returns_200(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->get(route('suppliers.layups.layers.edit', [$this->supplier, $this->layup, $layer]))
            ->assertOk()
            ->assertViewHas('layer');
    }

    public function test_update_updates_layer_and_redirects_to_layup_show(): void
    {
        $layer = CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $this->actingAs($this->user)
            ->patch(route('suppliers.layups.layers.update', [$this->supplier, $this->layup, $layer]), [
                'layer_order' => 1,
                'thickness'   => 50,
                'width'       => 1000,
                'angle'       => 90,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['id' => $layer->id, 'thickness' => 50, 'width' => 1000]);
    }

    public function test_update_with_redirect_back_index_redirects_to_layers_index(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->patch(route('suppliers.layups.layers.update', [$this->supplier, $this->layup, $layer]), [
                'layer_order'   => 1,
                'thickness'     => 40,
                'width'         => 1200,
                'angle'         => 0,
                'redirect_back' => 'index',
            ])
            ->assertRedirect(route('layers.index'));
    }

    public function test_update_validates_layer_order_required(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->patch(route('suppliers.layups.layers.update', [$this->supplier, $this->layup, $layer]), [
                'thickness' => 40,
                'width'     => 1200,
                'angle'     => 0,
            ])
            ->assertSessionHasErrors('layer_order');
    }

    public function test_destroy_soft_deletes_layer(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->delete(route('suppliers.layups.layers.destroy', [$this->supplier, $this->layup, $layer]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('clt_layers', ['id' => $layer->id]);
    }

    public function test_destroy_with_redirect_back_index_redirects_to_layers_index(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)
            ->delete(route('suppliers.layups.layers.destroy', [$this->supplier, $this->layup, $layer]), [
                'redirect_back' => 'index',
            ])
            ->assertRedirect(route('layers.index'));
    }

    public function test_destroy_returns_404_for_nonexistent_layer(): void
    {
        $this->actingAs($this->user)
            ->delete(route('suppliers.layups.layers.destroy', [$this->supplier, $this->layup, 9999]))
            ->assertNotFound();
    }
}
