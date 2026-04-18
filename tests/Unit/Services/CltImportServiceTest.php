<?php

namespace Tests\Unit\Services;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Services\CltImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CltImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private CltImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CltImportService();
    }

    public function test_normalize_lowercases_string(): void
    {
        $this->assertEquals('pt supplier', $this->service->normalize('PT SUPPLIER'));
    }

    public function test_normalize_trims_leading_trailing_whitespace(): void
    {
        $this->assertEquals('supplier a', $this->service->normalize('  Supplier A  '));
    }

    public function test_normalize_collapses_internal_spaces(): void
    {
        $this->assertEquals('supplier a b', $this->service->normalize('Supplier  A   B'));
    }

    public function test_normalize_handles_already_normalized_string(): void
    {
        $this->assertEquals('supplier', $this->service->normalize('supplier'));
    }

    public function test_parse_json_file_returns_correct_structure(): void
    {
        $json = json_encode([[
            'supplier_name' => 'Supplier A',
            'contact'       => '021-000',
            'address'       => 'Jakarta',
            'certification' => 'FSC',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'species'    => 'Pine',
                'status'     => 'active',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]]);

        $file   = UploadedFile::fake()->createWithContent('data.json', $json);
        $result = $this->service->parse($file);

        $this->assertCount(1, $result);
        $this->assertEquals('Supplier A', $result[0]['supplier_name']);
        $this->assertCount(1, $result[0]['layups']);
        $this->assertEquals('Layup A', $result[0]['layups'][0]['layup_name']);
        $this->assertCount(1, $result[0]['layups'][0]['layers']);
        $this->assertEquals(1, $result[0]['layups'][0]['layers'][0]['layer_order']);
    }

    public function test_parse_json_wraps_single_object_in_array(): void
    {
        $json = json_encode([
            'supplier_name' => 'Supplier A',
            'layups'        => [],
        ]);

        $file   = UploadedFile::fake()->createWithContent('single.json', $json);
        $result = $this->service->parse($file);

        $this->assertIsArray($result);
        $this->assertEquals('Supplier A', $result[0]['supplier_name']);
    }

    public function test_parse_invalid_json_throws_exception(): void
    {
        $file = UploadedFile::fake()->createWithContent('bad.json', '{invalid json}');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid JSON file.');

        $this->service->parse($file);
    }

    public function test_parse_csv_file_returns_nested_structure(): void
    {
        $csv = implode("\n", [
            'supplier_name,contact,address,certification,layup_name,species,status,layer_order,thickness,width,angle',
            'Supplier A,021-000,Jakarta,FSC,Layup A,Pine,active,1,40,1200,0',
            'Supplier A,021-000,Jakarta,FSC,Layup A,Pine,active,2,35,1200,90',
        ]);

        $file   = UploadedFile::fake()->createWithContent('data.csv', $csv);
        $result = $this->service->parse($file);

        $this->assertCount(1, $result);
        $this->assertEquals('Supplier A', $result[0]['supplier_name']);
        $this->assertCount(1, $result[0]['layups']);
        $this->assertCount(2, $result[0]['layups'][0]['layers']);
    }

    public function test_parse_csv_multiple_suppliers(): void
    {
        $csv = implode("\n", [
            'supplier_name,layup_name,species,status,layer_order,thickness,width,angle',
            'Supplier A,Layup A,Pine,active,1,40,1200,0',
            'Supplier B,Layup B,Oak,draft,1,50,1000,90',
        ]);

        $file   = UploadedFile::fake()->createWithContent('data.csv', $csv);
        $result = $this->service->parse($file);

        $this->assertCount(2, $result);
        $this->assertEquals('Supplier A', $result[0]['supplier_name']);
        $this->assertEquals('Supplier B', $result[1]['supplier_name']);
    }

    public function test_parse_unsupported_format_throws_exception(): void
    {
        $file = UploadedFile::fake()->createWithContent('data.txt', 'some content');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported file format.');

        $this->service->parse($file);
    }

    public function test_analyze_returns_empty_for_brand_new_data(): void
    {
        $data = [[
            'supplier_name' => 'New Supplier',
            'layups'        => [[
                'layup_name' => 'New Layup',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]];

        $conflicts = $this->service->analyze($data);

        $this->assertEmpty($conflicts);
    }

    public function test_analyze_detects_duplicate_layer_order_in_file(): void
    {
        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 1, 'thickness' => 35, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $conflicts = $this->service->analyze($data);

        $this->assertCount(1, $conflicts);
        $this->assertEquals('duplicate_layer_order_in_file', $conflicts[0]['type']);
        $this->assertContains(1, $conflicts[0]['duplicate_orders']);
    }

    public function test_analyze_detects_supplier_no_layup_conflict(): void
    {
        Supplier::factory()->create(['name' => 'Existing Supplier']);

        $data = [[
            'supplier_name' => 'Existing Supplier',
            'layups'        => [],
        ]];

        $conflicts = $this->service->analyze($data);

        $this->assertCount(1, $conflicts);
        $this->assertEquals('supplier_no_layup', $conflicts[0]['type']);
        $this->assertEquals('Existing Supplier', $conflicts[0]['supplier']);
    }

    public function test_analyze_detects_layup_already_duplicated(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A (imported)']);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]];

        $conflicts = $this->service->analyze($data);

        $types = array_column($conflicts, 'type');
        $this->assertContains('layup_already_duplicated', $types);
    }

    public function test_analyze_detects_layer_order_conflict_with_different_values(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create([
            'layup_id'    => $layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $conflicts = $this->service->analyze($data);

        $layerConflicts = array_filter($conflicts, fn ($c) => $c['type'] === 'layer_order');
        $this->assertNotEmpty($layerConflicts);

        $conflict = array_values($layerConflicts)[0];
        $this->assertEquals(1, $conflict['layer_order']);
        $this->assertEquals(40.0, (float) $conflict['existing']['thickness']);
        $this->assertEquals(50.0, (float) $conflict['incoming']['thickness']);
    }

    public function test_analyze_no_conflict_when_layer_values_are_identical(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create([
            'layup_id'    => $layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]];

        $conflicts = $this->service->analyze($data);

        $layerConflicts = array_filter($conflicts, fn ($c) => $c['type'] === 'layer_order');
        $this->assertEmpty($layerConflicts);
    }

    public function test_execute_creates_new_supplier_and_layup_with_layers(): void
    {
        $data = [[
            'supplier_name' => 'New Supplier',
            'contact'       => '021-000',
            'address'       => 'Jakarta',
            'certification' => 'FSC',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'species'    => 'Pine',
                'status'     => 'active',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
                ],
            ]],
        ]];

        $result = $this->service->execute($data, 'duplicate');

        $this->assertEquals(2, $result['created']);
        $this->assertDatabaseHas('suppliers', ['name' => 'New Supplier']);
        $this->assertDatabaseHas('clt_layups', ['name' => 'Layup A']);
        $this->assertDatabaseHas('clt_layers', ['layer_order' => 1, 'thickness' => 40]);
        $this->assertDatabaseHas('clt_layers', ['layer_order' => 2, 'thickness' => 35]);
    }

    public function test_execute_duplicate_strategy_creates_imported_copy_on_conflict(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $result = $this->service->execute($data, 'duplicate');

        $this->assertEquals(1, $result['duplicated']);
        $this->assertDatabaseHas('clt_layups', ['name' => 'Layup A (imported)']);
    }

    public function test_execute_skips_layup_when_all_layers_are_identical(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]];

        $result = $this->service->execute($data, 'duplicate');

        $this->assertEquals(1, $result['skipped']);
        $this->assertEquals(0, $result['duplicated']);
        $this->assertDatabaseMissing('clt_layups', ['name' => 'Layup A (imported)']);
    }

    public function test_execute_rejects_supplier_with_no_layups(): void
    {
        Supplier::factory()->create(['name' => 'Existing Supplier']);

        $data = [[
            'supplier_name' => 'Existing Supplier',
            'layups'        => [],
        ]];

        $result = $this->service->execute($data, 'duplicate');

        $this->assertEquals(1, $result['rejected']);
    }

    public function test_execute_overwrite_strategy_updates_existing_layup(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $result = $this->service->execute($data, 'overwrite');

        $this->assertEquals(1, $result['updated']);
        $this->assertDatabaseHas('clt_layers', ['thickness' => 50, 'width' => 1000, 'angle' => 90]);
        $this->assertDatabaseMissing('clt_layups', ['name' => 'Layup A (imported)']);
    }

    public function test_execute_overwrite_soft_deletes_old_layers_before_replacing(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        $oldLayer = CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $this->service->execute($data, 'overwrite');

        $this->assertSoftDeleted('clt_layers', ['id' => $oldLayer->id]);
    }

    public function test_execute_with_resolutions_keep_decision_skips_layup(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $decisionMap = ['Supplier A||Layup A' => 'keep'];
        $result      = $this->service->executeWithResolutions($data, $decisionMap);

        $this->assertEquals(1, $result['skipped']);
        $this->assertDatabaseHas('clt_layers', ['id' => $layup->layers->first()->id, 'thickness' => 40]);
    }

    public function test_execute_with_resolutions_accept_decision_updates_layup(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $decisionMap = ['Supplier A||Layup A' => 'accept'];
        $result      = $this->service->executeWithResolutions($data, $decisionMap);

        $this->assertEquals(1, $result['updated']);
        $this->assertDatabaseHas('clt_layers', ['thickness' => 50, 'width' => 1000, 'angle' => 90]);
    }

    public function test_execute_with_resolutions_creates_new_layup_when_not_in_db(): void
    {
        Supplier::factory()->create(['name' => 'New Supplier']);

        $data = [[
            'supplier_name' => 'New Supplier',
            'layups'        => [[
                'layup_name' => 'Brand New Layup',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]];

        $result = $this->service->executeWithResolutions($data, []);

        $this->assertEquals(1, $result['created']);
        $this->assertDatabaseHas('clt_layups', ['name' => 'Brand New Layup']);
    }

    public function test_execute_with_resolutions_creates_supplier_if_missing(): void
    {
        $data = [[
            'supplier_name' => 'Completely New Supplier',
            'contact'       => '021-999',
            'layups'        => [[
                'layup_name' => 'Layup X',
                'layers'     => [],
            ]],
        ]];

        $this->service->executeWithResolutions($data, []);

        $this->assertDatabaseHas('suppliers', ['name' => 'Completely New Supplier']);
    }

    public function test_execute_with_resolutions_rejects_supplier_with_no_layups(): void
    {
        Supplier::factory()->create(['name' => 'Existing Supplier']);

        $data = [[
            'supplier_name' => 'Existing Supplier',
            'layups'        => [],
        ]];

        $result = $this->service->executeWithResolutions($data, []);

        $this->assertEquals(1, $result['rejected']);
    }

    public function test_execute_matches_supplier_name_case_insensitively(): void
    {
        Supplier::factory()->create(['name' => 'Supplier A']);

        $data = [[
            'supplier_name' => 'supplier a',
            'layups'        => [[
                'layup_name' => 'Layup X',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ],
            ]],
        ]];

        $result = $this->service->execute($data, 'duplicate');

        $this->assertEquals(1, $this->countSuppliers('Supplier A'));
        $this->assertEquals(1, $result['created']);
    }

    public function test_dry_run_returns_created_count_for_new_supplier(): void
    {
        $data = [[
            'supplier_name' => 'Brand New Supplier',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
            ]],
        ]];

        $result = $this->service->dryRun($data, 'duplicate');

        $this->assertEquals(2, $result['created']);
        $this->assertEquals(0, $result['updated']);
        $this->assertEquals(0, $result['duplicated']);
        $this->assertFalse($result['blocked']);
        $this->assertDatabaseMissing('suppliers', ['name' => 'Brand New Supplier']);
    }

    public function test_dry_run_returns_skipped_for_identical_existing_layup(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
            ]],
        ]];

        $result = $this->service->dryRun($data, 'duplicate');

        $this->assertEquals(1, $result['skipped']);
        $this->assertEquals(0, $result['created']);
        $this->assertFalse($result['blocked']);
    }

    public function test_dry_run_returns_duplicated_for_conflicting_layup_with_duplicate_strategy(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 99, 'width' => 1200, 'angle' => 0]],
            ]],
        ]];

        $result = $this->service->dryRun($data, 'duplicate');

        $this->assertEquals(1, $result['duplicated']);
        $this->assertEquals(0, $result['updated']);
        $this->assertDatabaseMissing('clt_layups', ['name' => 'Layup A (imported)']);
    }

    public function test_dry_run_returns_updated_for_conflicting_layup_with_overwrite_strategy(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Supplier A']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup A']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [['layer_order' => 1, 'thickness' => 99, 'width' => 1200, 'angle' => 0]],
            ]],
        ]];

        $result = $this->service->dryRun($data, 'overwrite');

        $this->assertEquals(1, $result['updated']);
        $this->assertEquals(0, $result['duplicated']);
        $this->assertDatabaseHas('clt_layers', ['thickness' => 40]);
    }

    public function test_dry_run_returns_blocked_when_duplicate_layer_order_in_file(): void
    {
        $data = [[
            'supplier_name' => 'Supplier A',
            'layups'        => [[
                'layup_name' => 'Layup A',
                'layers'     => [
                    ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                    ['layer_order' => 1, 'thickness' => 35, 'width' => 1000, 'angle' => 90],
                ],
            ]],
        ]];

        $result = $this->service->dryRun($data, 'duplicate');

        $this->assertTrue($result['blocked']);
        $this->assertEquals(0, $result['created']);
    }

    public function test_dry_run_does_not_write_anything_to_database(): void
    {
        $data = [[
            'supplier_name' => 'Preview Supplier',
            'layups'        => [[
                'layup_name' => 'Preview Layup',
                'layers'     => [['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]],
            ]],
        ]];

        $this->service->dryRun($data, 'duplicate');

        $this->assertDatabaseMissing('suppliers', ['name' => 'Preview Supplier']);
        $this->assertDatabaseMissing('clt_layups', ['name' => 'Preview Layup']);
    }

    private function countSuppliers(string $name): int
    {
        return Supplier::where('name', $name)->count();
    }
}
