<?php

namespace Tests\Feature\Supplier;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SupplierImportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeJsonFile(array $data, string $name = 'import.json'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, json_encode($data));
    }

    private function makeCsvFile(string $content, string $name = 'import.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function sampleData(string $supplier = 'Supplier A', string $layup = 'Layup A'): array
    {
        return [[
            'supplier_name' => $supplier,
            'contact'       => '021-000',
            'address'       => 'Jakarta',
            'certification' => 'FSC',
            'layups'        => [[
                'layup_name' => $layup,
                'species'    => 'Pine',
                'status'     => 'active',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
                ],
            ]],
        ]];
    }

    public function test_import_requires_file(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.import'), ['conflict_strategy' => 'duplicate'])
            ->assertSessionHasErrors('file');
    }

    public function test_import_requires_conflict_strategy(): void
    {
        $file = $this->makeJsonFile($this->sampleData());

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), ['file' => $file])
            ->assertSessionHasErrors('conflict_strategy');
    }

    public function test_import_rejects_invalid_conflict_strategy(): void
    {
        $file = $this->makeJsonFile($this->sampleData());

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'invalid_strategy',
            ])
            ->assertSessionHasErrors('conflict_strategy');
    }

    public function test_import_creates_supplier_and_layup_when_no_conflicts(): void
    {
        $file = $this->makeJsonFile($this->sampleData());

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', ['name' => 'Supplier A']);
        $this->assertDatabaseHas('clt_layups', ['name' => 'Layup A']);
    }

    public function test_import_with_csv_file_works(): void
    {
        $csv = implode("\n", [
            'supplier_name,contact,address,certification,layup_name,species,status,layer_order,thickness,width,angle',
            'CSV Supplier,021-001,Jakarta,FSC,Layup CSV,Pine,active,1,40,1200,0',
        ]);

        $file = $this->makeCsvFile($csv);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['name' => 'CSV Supplier']);
    }

    public function test_import_all_identical_data_shows_info_flash(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A', 'species' => 'Pine', 'status' => 'active']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90]);

        $file = $this->makeJsonFile($this->sampleData());

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('info');
    }

    public function test_import_detects_duplicate_layer_order_in_file_and_shows_modal(): void
    {
        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $file = $this->makeJsonFile($data);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('show_layer_conflict_modal', true);
    }

    public function test_import_with_resolve_strategy_and_conflicts_stores_session_and_shows_resolver(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
                ],
            ]],
        ]];

        $file = $this->makeJsonFile($data);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'resolve',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('show_conflict_resolver', true);

        $this->assertEquals($data, session('import_data'));
    }

    public function test_import_with_duplicate_strategy_and_conflicts_shows_conflict_modal(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
                ],
            ]],
        ]];

        $file = $this->makeJsonFile($data);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('show_layer_conflict_modal', true);
    }

    public function test_import_with_overwrite_strategy_executes_immediately(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
                ],
            ]],
        ]];

        $file = $this->makeJsonFile($data);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'overwrite',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['thickness' => 99, 'width' => 999]);
    }

    public function test_import_execute_with_proceed_runs_import_from_session(): void
    {
        $data = $this->sampleData('Execute Supplier', 'Execute Layup');

        $this->actingAs($this->user)->withSession([
            'import_data'     => $data,
            'import_strategy' => 'duplicate',
        ])->post(route('suppliers.import.execute'), ['action' => 'proceed'])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', ['name' => 'Execute Supplier']);
    }

    public function test_import_execute_cancel_clears_session_and_redirects(): void
    {
        $this->actingAs($this->user)->withSession([
            'import_data'     => [['supplier_name' => 'X', 'layups' => []]],
            'import_strategy' => 'duplicate',
        ])->post(route('suppliers.import.execute'), ['action' => 'cancel'])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('info');

        $this->assertNull(session('import_data'));
    }

    public function test_import_execute_with_expired_session_returns_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.import.execute'), ['action' => 'proceed'])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('error');
    }

    public function test_import_resolve_applies_decisions_correctly(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
                ],
            ]],
        ]];

        $this->actingAs($this->user)->withSession(['import_data' => $data])
            ->post(route('suppliers.import.resolve'), [
                'resolutions' => [
                    ['supplier' => 'Supplier A', 'layup' => 'Layup A', 'decision' => 'accept'],
                ],
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['thickness' => 99, 'width' => 999]);
    }

    public function test_import_resolve_with_keep_decision_preserves_existing_data(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
                ],
            ]],
        ]];

        $this->actingAs($this->user)->withSession(['import_data' => $data])
            ->post(route('suppliers.import.resolve'), [
                'resolutions' => [
                    ['supplier' => 'Supplier A', 'layup' => 'Layup A', 'decision' => 'keep'],
                ],
            ])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('clt_layers', ['thickness' => 40, 'width' => 1200]);
        $this->assertDatabaseMissing('clt_layers', ['thickness' => 99]);
    }

    public function test_import_resolve_with_expired_session_returns_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('suppliers.import.resolve'), [
                'resolutions' => [
                    ['supplier' => 'X', 'layup' => 'Y', 'decision' => 'keep'],
                ],
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('error');
    }

    public function test_import_resolve_validates_resolutions_required(): void
    {
        $this->actingAs($this->user)->withSession(['import_data' => []])
            ->post(route('suppliers.import.resolve'), [])
            ->assertSessionHasErrors('resolutions');
    }

    public function test_dry_run_previews_new_supplier_without_writing(): void
    {
        $file = $this->makeJsonFile([[
            'supplier_name' => 'Preview Supplier',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
            ]],
        ]]);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
                'dry_run'           => '1',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('dry_run_result');

        $preview = session('dry_run_result');
        $this->assertGreaterThan(0, $preview['created']);
        $this->assertFalse($preview['blocked']);
        $this->assertDatabaseMissing('suppliers', ['name' => 'Preview Supplier']);
    }

    public function test_dry_run_previews_blocked_when_duplicate_layer_order_in_file(): void
    {
        $file = $this->makeJsonFile([[
            'supplier_name' => 'Supplier X',
            'layups'        => [[
                'layup_name' => 'Layup X',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 1, 'thickness' => 35, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]]);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
                'dry_run'           => '1',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('dry_run_result');

        $preview = session('dry_run_result');
        $this->assertTrue($preview['blocked']);
        $this->assertDatabaseMissing('suppliers', ['name' => 'Supplier X']);
    }

    public function test_dry_run_previews_skipped_for_identical_existing_data(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Existing Supplier']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $file = $this->makeJsonFile([[
            'supplier_name' => 'Existing Supplier',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
            ]],
        ]]);

        $this->actingAs($this->user)
            ->post(route('suppliers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
                'dry_run'           => '1',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('dry_run_result');

        $preview = session('dry_run_result');
        $this->assertEquals(1, $preview['skipped']);
        $this->assertEquals(0, $preview['duplicated']);
    }
}
