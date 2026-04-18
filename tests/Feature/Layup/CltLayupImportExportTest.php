<?php

namespace Tests\Feature\Layup;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CltLayupImportExportTest extends TestCase
{
    use RefreshDatabase;

    private User     $user;
    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user     = User::factory()->create();
        $this->supplier = Supplier::factory()->create(['name' => 'Test Supplier']);
    }

    /**
     * Build a JSON UploadedFile in supplier-nested format (what parse() returns).
     * The supplier_name in the file is ignored — the controller re-wraps using the
     * supplier_id POST param.
     */
    private function makeJsonFile(array $layups, string $name = 'import.json'): UploadedFile
    {
        $payload = [[
            'supplier_name' => 'any',
            'layups'        => $layups,
        ]];

        return UploadedFile::fake()->createWithContent($name, json_encode($payload));
    }

    private function sampleLayups(): array
    {
        return [[
            'layup_name' => 'Layup A',
            'species'    => 'Pine',
            'status'     => 'active',
            'layers'     => [
                ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
            ],
        ]];
    }

    public function test_export_json_returns_200(): void
    {
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export', ['format' => 'json']));

        $response->assertOk();
        $this->assertStringContainsString('layups.json', $response->headers->get('Content-Disposition'));
    }

    public function test_export_json_has_correct_fields(): void
    {
        $layup = CltLayup::factory()->create([
            'supplier_id' => $this->supplier->id,
            'name'        => 'Export Layup',
            'species'     => 'Pine',
            'status'      => 'active',
        ]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export', ['format' => 'json']));

        $data = json_decode($response->getContent(), true);

        $this->assertArrayHasKey('layup_name', $data[0]);
        $this->assertArrayHasKey('supplier_name', $data[0]);
        $this->assertArrayHasKey('layers', $data[0]);
        $this->assertEquals('Export Layup', $data[0]['layup_name']);
        $this->assertEquals($this->supplier->name, $data[0]['supplier_name']);
    }

    public function test_export_json_filters_by_supplier_id(): void
    {
        $s2 = Supplier::factory()->create();
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'name' => 'Layup S1']);
        CltLayup::factory()->create(['supplier_id' => $s2->id, 'name' => 'Layup S2']);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export', ['format' => 'json', 'supplier_id' => $this->supplier->id]));

        $data = json_decode($response->getContent(), true);

        $this->assertCount(1, $data);
        $this->assertEquals('Layup S1', $data[0]['layup_name']);
    }

    public function test_export_csv_returns_200_with_csv_content_type(): void
    {
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export', ['format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('layups.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_export_csv_has_correct_header_columns(): void
    {
        CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export', ['format' => 'csv']));

        $content = $response->streamedContent();
        $headers = str_getcsv(explode("\n", trim($content))[0]);

        $this->assertContains('layup_name', $headers);
        $this->assertContains('supplier_name', $headers);
        $this->assertContains('layer_order', $headers);
        $this->assertContains('thickness', $headers);
    }

    public function test_export_single_json_returns_200(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export.single', [$layup, 'format' => 'json']));

        $response->assertOk();
    }

    public function test_export_single_json_contains_only_one_layup(): void
    {
        $l1 = CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'name' => 'Layup One']);
        $l2 = CltLayup::factory()->create(['supplier_id' => $this->supplier->id, 'name' => 'Layup Two']);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export.single', [$l1, 'format' => 'json']));

        $data = json_decode($response->getContent(), true);

        $this->assertCount(1, $data);
        $this->assertEquals('Layup One', $data[0]['layup_name']);
    }

    public function test_export_single_csv_returns_200(): void
    {
        $layup = CltLayup::factory()->create(['supplier_id' => $this->supplier->id]);

        $response = $this->actingAs($this->user)
            ->get(route('layups.export.single', [$layup, 'format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    public function test_import_template_json_returns_downloadable_json(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('layups.import.template', 'json'));

        $response->assertOk();
        $this->assertStringContainsString('layup-import-template.json', $response->headers->get('Content-Disposition'));

        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('layup_name', $data[0]);
    }

    public function test_import_template_csv_returns_downloadable_csv(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('layups.import.template', 'csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('layup-import-template.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_import_requires_file(): void
    {
        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_import_fails_without_supplier_id_or_supplier_in_file(): void
    {
        $file = UploadedFile::fake()->createWithContent('import.json', json_encode([
            ['layup_name' => 'Layup A', 'species' => 'Pine', 'status' => 'active', 'layers' => []],
        ]));

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertSessionHas('error');
    }

    public function test_import_requires_valid_supplier_id(): void
    {
        $file = $this->makeJsonFile($this->sampleLayups());

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => 9999,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertSessionHasErrors('supplier_id');
    }

    public function test_import_requires_conflict_strategy(): void
    {
        $file = $this->makeJsonFile($this->sampleLayups());

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'        => $file,
                'supplier_id' => $this->supplier->id,
            ])
            ->assertSessionHasErrors('conflict_strategy');
    }

    public function test_import_creates_layup_under_correct_supplier(): void
    {
        $file = $this->makeJsonFile($this->sampleLayups());

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layups', [
            'name'        => 'Layup A',
            'supplier_id' => $this->supplier->id,
        ]);
    }

    public function test_import_all_identical_shows_info_flash(): void
    {
        $layup = CltLayup::factory()->create([
            'supplier_id' => $this->supplier->id,
            'name'        => 'Layup A',
            'species'     => 'Pine',
            'status'      => 'active',
        ]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90]);

        $file = $this->makeJsonFile($this->sampleLayups());

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('info');
    }

    public function test_import_detects_duplicate_layer_order_in_file(): void
    {
        $layups = [[
            'layup_name' => 'Layup A',
            'layers'     => [
                ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
            ],
        ]];

        $file = $this->makeJsonFile($layups);

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'duplicate',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('show_layer_conflict_modal', true);
    }

    public function test_import_with_resolve_strategy_stores_session_on_conflict(): void
    {
        $layup = CltLayup::factory()->create([
            'supplier_id' => $this->supplier->id,
            'name'        => 'Layup A',
        ]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $layups = [[
            'layup_name' => 'Layup A',
            'layers'     => [['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45]],
        ]];

        $file = $this->makeJsonFile($layups);

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'resolve',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('show_conflict_resolver', true);
    }

    public function test_import_with_overwrite_strategy_updates_immediately(): void
    {
        $layup = CltLayup::factory()->create([
            'supplier_id' => $this->supplier->id,
            'name'        => 'Layup A',
        ]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $layups = [[
            'layup_name' => 'Layup A',
            'layers'     => [['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45]],
        ]];

        $file = $this->makeJsonFile($layups);

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'overwrite',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['thickness' => 99]);
    }

    public function test_import_execute_proceed_runs_import(): void
    {
        $data = [[
            'supplier_name' => $this->supplier->name,
            'layups'        => [[
                'layup_name' => 'Execute Layup',
                'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
            ]],
        ]];

        $this->actingAs($this->user)->withSession([
            'import_data'     => $data,
            'import_strategy' => 'duplicate',
        ])->post(route('layups.import.execute'), ['action' => 'proceed'])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layups', ['name' => 'Execute Layup']);
    }

    public function test_import_execute_cancel_clears_session(): void
    {
        $this->actingAs($this->user)->withSession([
            'import_data'     => [[]],
            'import_strategy' => 'duplicate',
        ])->post(route('layups.import.execute'), ['action' => 'cancel'])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('info');

        $this->assertNull(session('import_data'));
    }

    public function test_import_execute_expired_session_returns_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('layups.import.execute'), ['action' => 'proceed'])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('error');
    }

    public function test_import_resolve_with_accept_decision_updates_layup(): void
    {
        $layup = CltLayup::factory()->create([
            'supplier_id' => $this->supplier->id,
            'name'        => 'Layup A',
        ]);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => $this->supplier->name,
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45]],
            ]],
        ]];

        $this->actingAs($this->user)->withSession(['import_data' => $data])
            ->post(route('layups.import.resolve'), [
                'resolutions' => [
                    ['supplier' => $this->supplier->name, 'layup' => 'Layup A', 'decision' => 'accept'],
                ],
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['thickness' => 99]);
    }

    public function test_import_resolve_expired_session_returns_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('layups.import.resolve'), [
                'resolutions' => [
                    ['supplier' => 'X', 'layup' => 'Y', 'decision' => 'keep'],
                ],
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('error');
    }

    public function test_dry_run_previews_new_layup_without_writing(): void
    {
        $file = $this->makeJsonFile([[
            'layup_name' => 'Preview Layup',
            'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
        ]]);

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'duplicate',
                'dry_run'           => '1',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('dry_run_result');

        $preview = session('dry_run_result');
        $this->assertGreaterThan(0, $preview['created']);
        $this->assertFalse($preview['blocked']);
        $this->assertDatabaseMissing('clt_layups', ['name' => 'Preview Layup']);
    }

    public function test_dry_run_previews_blocked_when_duplicate_layer_order_in_file(): void
    {
        $file = $this->makeJsonFile([[
            'layup_name' => 'Layup X',
            'layers'     => [
                ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ['layer_order' => 1, 'thickness' => 35, 'width' => 1000, 'angle' => 90],
            ],
        ]]);

        $this->actingAs($this->user)
            ->post(route('layups.import'), [
                'file'              => $file,
                'supplier_id'       => $this->supplier->id,
                'conflict_strategy' => 'duplicate',
                'dry_run'           => '1',
            ])
            ->assertRedirect(route('layups.index'))
            ->assertSessionHas('dry_run_result');

        $preview = session('dry_run_result');
        $this->assertTrue($preview['blocked']);
        $this->assertDatabaseMissing('clt_layups', ['name' => 'Layup X']);
    }
}
