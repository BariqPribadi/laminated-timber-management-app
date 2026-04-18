<?php

namespace Tests\Feature\Layer;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CltLayerImportExportTest extends TestCase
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

    private function makeJsonFile(array $layers, string $name = 'layers.json'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, json_encode($layers));
    }

    private function makeCsvFile(string $content, string $name = 'layers.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function sampleLayers(): array
    {
        return [
            ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
            ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
            ['layer_order' => 3, 'thickness' => 40, 'width' => 1000, 'angle' => 0],
        ];
    }

    public function test_export_json_returns_200(): void
    {
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export', ['format' => 'json']));

        $response->assertOk();
        $this->assertStringContainsString('layers.json', $response->headers->get('Content-Disposition'));
    }

    public function test_export_json_has_correct_fields(): void
    {
        CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export', ['format' => 'json']));

        $data = json_decode($response->getContent(), true);

        $this->assertArrayHasKey('layup_name', $data[0]);
        $this->assertArrayHasKey('supplier_name', $data[0]);
        $this->assertArrayHasKey('layer_order', $data[0]);
        $this->assertArrayHasKey('thickness', $data[0]);
        $this->assertArrayHasKey('width', $data[0]);
        $this->assertArrayHasKey('angle', $data[0]);
    }

    public function test_export_csv_returns_200_with_csv_content_type(): void
    {
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export', ['format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('layers.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_export_csv_has_correct_header_columns(): void
    {
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export', ['format' => 'csv']));

        $content = $response->streamedContent();
        $headers = str_getcsv(explode("\n", trim($content))[0]);

        $this->assertContains('layup_name', $headers);
        $this->assertContains('supplier_name', $headers);
        $this->assertContains('layer_order', $headers);
        $this->assertContains('thickness', $headers);
        $this->assertContains('width', $headers);
        $this->assertContains('angle', $headers);
    }

    public function test_export_defaults_to_json(): void
    {
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)->get(route('layers.export'));

        $this->assertStringContainsString('layers.json', $response->headers->get('Content-Disposition'));
    }

    public function test_export_single_json_returns_200(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export.single', [$layer, 'format' => 'json']));

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_export_single_json_contains_one_layer(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1, 'thickness' => 40]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export.single', [$layer, 'format' => 'json']));

        $data = json_decode($response->getContent(), true);

        $this->assertCount(1, $data);
        $this->assertEquals(40, $data[0]['thickness']);
    }

    public function test_export_single_csv_returns_200(): void
    {
        $layer = CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1]);

        $response = $this->actingAs($this->user)
            ->get(route('layers.export.single', [$layer, 'format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    public function test_import_template_json_returns_downloadable_json(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('layers.import.template', 'json'));

        $response->assertOk();
        $this->assertStringContainsString('layer-import-template.json', $response->headers->get('Content-Disposition'));

        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('layer_order', $data[0]);
        $this->assertArrayHasKey('thickness', $data[0]);
    }

    public function test_import_template_csv_returns_downloadable_csv(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('layers.import.template', 'csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('layer-import-template.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_import_requires_file(): void
    {
        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_import_fails_without_layup_id_or_layup_in_file(): void
    {
        $file = $this->makeJsonFile($this->sampleLayers());

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'conflict_strategy' => 'skip',
            ])
            ->assertSessionHas('error');
    }

    public function test_import_requires_valid_layup_id(): void
    {
        $file = $this->makeJsonFile($this->sampleLayers());

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => 9999,
                'conflict_strategy' => 'skip',
            ])
            ->assertSessionHasErrors('layup_id');
    }

    public function test_import_requires_conflict_strategy(): void
    {
        $file = $this->makeJsonFile($this->sampleLayers());

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'     => $file,
                'layup_id' => $this->layup->id,
            ])
            ->assertSessionHasErrors('conflict_strategy');
    }

    public function test_import_rejects_invalid_conflict_strategy(): void
    {
        $file = $this->makeJsonFile($this->sampleLayers());

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'invalid',
            ])
            ->assertSessionHasErrors('conflict_strategy');
    }

    public function test_import_json_creates_new_layers(): void
    {
        $file = $this->makeJsonFile($this->sampleLayers());

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layup_id' => $this->layup->id, 'layer_order' => 1, 'thickness' => 40]);
        $this->assertDatabaseHas('clt_layers', ['layup_id' => $this->layup->id, 'layer_order' => 2, 'thickness' => 35]);
        $this->assertDatabaseHas('clt_layers', ['layup_id' => $this->layup->id, 'layer_order' => 3, 'thickness' => 40]);
    }

    public function test_import_csv_creates_new_layers(): void
    {
        $csv = implode("\n", [
            'layer_order,thickness,width,angle',
            '1,40,1200,0',
            '2,35,1200,90',
        ]);

        $file = $this->makeCsvFile($csv);

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layer_order' => 1, 'thickness' => 40]);
        $this->assertDatabaseHas('clt_layers', ['layer_order' => 2, 'thickness' => 35]);
    }

    public function test_import_blocks_duplicate_layer_order_in_file(): void
    {
        $layers = [
            ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
            ['layer_order' => 1, 'thickness' => 50, 'width' => 1000, 'angle' => 90],
        ];

        $file = $this->makeJsonFile($layers);

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('clt_layers', ['layup_id' => $this->layup->id]);
    }

    public function test_import_skip_strategy_skips_existing_layers(): void
    {
        CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $layers = [
            ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
            ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
        ];

        $file = $this->makeJsonFile($layers);

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layer_order' => 1, 'thickness' => 40]);
        $this->assertDatabaseMissing('clt_layers', ['layer_order' => 1, 'thickness' => 99]);
        $this->assertDatabaseHas('clt_layers', ['layer_order' => 2, 'thickness' => 35]);
    }

    public function test_import_overwrite_strategy_updates_existing_layers(): void
    {
        CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $layers = [
            ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
        ];

        $file = $this->makeJsonFile($layers);

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'overwrite',
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layer_order' => 1, 'thickness' => 99, 'width' => 999]);
        $this->assertDatabaseMissing('clt_layers', ['layer_order' => 1, 'thickness' => 40]);
    }

    public function test_import_empty_file_returns_error(): void
    {
        $file = $this->makeJsonFile([]);

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_import_resolve_no_conflicts_creates_new_layers(): void
    {
        $file = $this->makeJsonFile($this->sampleLayers());

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'resolve',
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layup_id' => $this->layup->id, 'layer_order' => 1]);
        $this->assertDatabaseHas('clt_layers', ['layup_id' => $this->layup->id, 'layer_order' => 2]);
    }

    public function test_import_resolve_with_conflicts_shows_conflict_resolver(): void
    {
        CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        $layers = [
            ['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45],
        ];

        $file = $this->makeJsonFile($layers);

        $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'resolve',
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('show_conflict_resolver', true)
            ->assertSessionHas('import_conflicts')
            ->assertSessionHas('layer_resolve_data');
    }

    public function test_import_resolve_accept_overwrites_conflicting_layer(): void
    {
        CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        session([
            'layer_resolve_data' => [
                'layup_id' => $this->layup->id,
                'layers'   => [['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45]],
            ],
        ]);

        $this->actingAs($this->user)
            ->post(route('layers.import.resolve'), [
                'resolutions' => [
                    ['supplier' => $this->supplier->name, 'layup' => $this->layup->name, 'decision' => 'accept'],
                ],
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layer_order' => 1, 'thickness' => 99, 'width' => 999]);
        $this->assertDatabaseMissing('clt_layers', ['layer_order' => 1, 'thickness' => 40]);
    }

    public function test_import_resolve_keep_preserves_existing_layer(): void
    {
        CltLayer::factory()->create([
            'layup_id'    => $this->layup->id,
            'layer_order' => 1,
            'thickness'   => 40,
            'width'       => 1200,
            'angle'       => 0,
        ]);

        session([
            'layer_resolve_data' => [
                'layup_id' => $this->layup->id,
                'layers'   => [['layer_order' => 1, 'thickness' => 99, 'width' => 999, 'angle' => 45]],
            ],
        ]);

        $this->actingAs($this->user)
            ->post(route('layers.import.resolve'), [
                'resolutions' => [
                    ['supplier' => $this->supplier->name, 'layup' => $this->layup->name, 'decision' => 'keep'],
                ],
            ])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clt_layers', ['layer_order' => 1, 'thickness' => 40, 'width' => 1200]);
        $this->assertDatabaseMissing('clt_layers', ['layer_order' => 1, 'thickness' => 99]);
    }

    public function test_import_resolve_cancel_clears_session(): void
    {
        session(['layer_resolve_data' => ['layup_id' => $this->layup->id, 'layers' => []]]);

        $this->actingAs($this->user)
            ->post(route('layers.import.resolve'), ['action' => 'cancel'])
            ->assertRedirect(route('layers.index'))
            ->assertSessionHas('info');

        $this->assertNull(session('layer_resolve_data'));
    }

    public function test_import_success_message_contains_correct_counts(): void
    {
        CltLayer::factory()->create(['layup_id' => $this->layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $layers = [
            ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
            ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
        ];

        $file = $this->makeJsonFile($layers);

        $response = $this->actingAs($this->user)
            ->post(route('layers.import'), [
                'file'              => $file,
                'layup_id'          => $this->layup->id,
                'conflict_strategy' => 'skip',
            ]);

        $response->assertSessionHas('success');
        $this->assertStringContainsString('added', session('success'));
    }
}
