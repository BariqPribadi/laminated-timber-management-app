<?php

namespace Tests\Feature\Supplier;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_index_redirects_guests_to_login(): void
    {
        $this->get(route('suppliers.index'))->assertRedirect(route('login'));
    }

    public function test_create_redirects_guests_to_login(): void
    {
        $this->get(route('suppliers.create'))->assertRedirect(route('login'));
    }

    public function test_store_redirects_guests_to_login(): void
    {
        $this->post(route('suppliers.store'), [])->assertRedirect(route('login'));
    }

    public function test_index_returns_200_for_authenticated_user(): void
    {
        $this->actingAs($this->user)
            ->get(route('suppliers.index'))
            ->assertOk();
    }

    public function test_index_shows_suppliers(): void
    {
        Supplier::factory()->count(3)->create();

        $this->actingAs($this->user)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertViewHas('suppliers');
    }

    public function test_index_paginates_to_7_per_page(): void
    {
        Supplier::factory()->count(10)->create();

        $response = $this->actingAs($this->user)->get(route('suppliers.index'));
        $suppliers = $response->viewData('suppliers');

        $this->assertEquals(7, $suppliers->perPage());
    }

    public function test_index_filters_by_search(): void
    {
        Supplier::factory()->create(['name' => 'PT Kayu Indah']);
        Supplier::factory()->create(['name' => 'CV Baja Kuat']);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.index', ['search' => 'Kayu']));

        $suppliers = $response->viewData('suppliers');
        $this->assertEquals(1, $suppliers->total());
        $this->assertEquals('PT Kayu Indah', $suppliers->first()->name);
    }

    public function test_index_sorts_by_layups_asc(): void
    {
        $s1 = Supplier::factory()->create(['name' => 'Supplier A']);
        $s2 = Supplier::factory()->create(['name' => 'Supplier B']);
        CltLayup::factory()->count(3)->create(['supplier_id' => $s1->id]);
        CltLayup::factory()->count(1)->create(['supplier_id' => $s2->id]);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.index', ['sort' => 'layups_asc']));

        $names = $response->viewData('suppliers')->pluck('name')->toArray();
        $this->assertEquals('Supplier B', $names[0]);
    }

    public function test_create_returns_200(): void
    {
        $this->actingAs($this->user)
            ->get(route('suppliers.create'))
            ->assertOk();
    }

    public function test_store_creates_supplier_and_redirects(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.store'), [
                'name'          => 'PT New Supplier',
                'contact'       => '021-123456',
                'address'       => 'Jakarta',
                'certification' => 'FSC',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', ['name' => 'PT New Supplier']);
    }

    public function test_store_with_only_name_succeeds(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.store'), ['name' => 'Minimal Supplier'])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['name' => 'Minimal Supplier']);
    }

    public function test_store_validates_name_is_required(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_store_validates_name_max_length(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.store'), ['name' => str_repeat('a', 256)])
            ->assertSessionHasErrors('name');
    }

    public function test_show_returns_200(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->user)
            ->get(route('suppliers.show', $supplier))
            ->assertOk()
            ->assertViewHas('supplier');
    }

    public function test_show_contains_supplier_data(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'PT Show Supplier']);

        $this->actingAs($this->user)
            ->get(route('suppliers.show', $supplier))
            ->assertSee('PT Show Supplier');
    }

    public function test_show_paginates_layups_to_4_per_page(): void
    {
        $supplier = Supplier::factory()->create();
        CltLayup::factory()->count(6)->create(['supplier_id' => $supplier->id]);

        $response = $this->actingAs($this->user)->get(route('suppliers.show', $supplier));
        $layups = $response->viewData('layups');

        $this->assertEquals(4, $layups->perPage());
    }

    public function test_edit_returns_200(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->user)
            ->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertViewHas('supplier');
    }

    public function test_update_updates_supplier_and_redirects_to_show(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Old Name']);

        $this->actingAs($this->user)
            ->patch(route('suppliers.update', $supplier), [
                'name'    => 'New Name',
                'contact' => '021-999',
            ])
            ->assertRedirect(route('suppliers.show', $supplier))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'name' => 'New Name']);
    }

    public function test_update_with_redirect_back_index_redirects_to_index(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->user)
            ->patch(route('suppliers.update', $supplier), [
                'name'          => 'Updated',
                'redirect_back' => 'index',
            ])
            ->assertRedirect(route('suppliers.index'));
    }

    public function test_update_validates_name_is_required(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->user)
            ->patch(route('suppliers.update', $supplier), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_destroy_soft_deletes_supplier(): void
    {
        $supplier = Supplier::factory()->create();

        $this->actingAs($this->user)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);
    }

    public function test_destroy_cascades_to_layups_and_layers(): void
    {
        $supplier = Supplier::factory()->create();
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id]);
        $layer    = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1]);

        $this->actingAs($this->user)->delete(route('suppliers.destroy', $supplier));

        $this->assertSoftDeleted('clt_layups', ['id' => $layup->id]);
        $this->assertSoftDeleted('clt_layers', ['id' => $layer->id]);
    }

    public function test_destroy_returns_404_for_nonexistent_supplier(): void
    {
        $this->actingAs($this->user)
            ->delete(route('suppliers.destroy', 9999))
            ->assertNotFound();
    }
}
