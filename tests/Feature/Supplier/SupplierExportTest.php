<?php

namespace Tests\Feature\Supplier;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_export_json_returns_200_with_attachment_header(): void
    {
        Supplier::factory()->create();

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export', ['format' => 'json']));

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('suppliers.json', $response->headers->get('Content-Disposition'));
    }

    public function test_export_json_has_correct_structure(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'PT Export Test', 'certification' => 'FSC']);
        $layup    = CltLayup::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Layup X', 'species' => 'Pine', 'status' => 'active']);
        CltLayer::factory()->create(['layup_id' => $layup->id, 'layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0]);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export', ['format' => 'json']));

        $data = json_decode($response->getContent(), true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('supplier_name', $data[0]);
        $this->assertArrayHasKey('layups', $data[0]);
        $this->assertEquals('PT Export Test', $data[0]['supplier_name']);
        $this->assertEquals('FSC', $data[0]['certification']);
        $this->assertCount(1, $data[0]['layups']);
        $this->assertEquals('Layup X', $data[0]['layups'][0]['layup_name']);
        $this->assertCount(1, $data[0]['layups'][0]['layers']);
        $this->assertEquals(1, $data[0]['layups'][0]['layers'][0]['layer_order']);
        $this->assertEquals(40, $data[0]['layups'][0]['layers'][0]['thickness']);
    }

    public function test_export_json_includes_layups_count(): void
    {
        $supplier = Supplier::factory()->create();
        CltLayup::factory()->count(2)->create(['supplier_id' => $supplier->id]);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export', ['format' => 'json']));

        $data = json_decode($response->getContent(), true);
        $this->assertEquals(2, $data[0]['layups_count']);
    }

    public function test_export_csv_returns_200_with_csv_content_type(): void
    {
        Supplier::factory()->create();

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export', ['format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('suppliers.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_export_csv_has_correct_headers(): void
    {
        $supplier = Supplier::factory()->create();

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export', ['format' => 'csv']));

        $content = $response->streamedContent();
        $lines   = explode("\n", trim($content));
        $headers = str_getcsv($lines[0]);

        $this->assertContains('supplier_name', $headers);
        $this->assertContains('layup_name', $headers);
        $this->assertContains('layer_order', $headers);
        $this->assertContains('thickness', $headers);
    }

    public function test_export_defaults_to_json_format(): void
    {
        Supplier::factory()->create();

        $response = $this->actingAs($this->user)->get(route('suppliers.export'));

        $this->assertStringContainsString('suppliers.json', $response->headers->get('Content-Disposition'));
    }

    public function test_export_single_json_returns_200(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'Single Supplier']);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export.single', [$supplier, 'format' => 'json']));

        $response->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_export_single_json_contains_only_that_supplier(): void
    {
        $s1 = Supplier::factory()->create(['name' => 'Supplier One']);
        $s2 = Supplier::factory()->create(['name' => 'Supplier Two']);

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export.single', [$s1, 'format' => 'json']));

        $data = json_decode($response->getContent(), true);

        $this->assertCount(1, $data);
        $this->assertEquals('Supplier One', $data[0]['supplier_name']);
    }

    public function test_export_single_csv_returns_200(): void
    {
        $supplier = Supplier::factory()->create();

        $response = $this->actingAs($this->user)
            ->get(route('suppliers.export.single', [$supplier, 'format' => 'csv']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    public function test_import_template_json_returns_downloadable_json(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('suppliers.import.template', 'json'));

        $response->assertOk();
        $this->assertStringContainsString('import-template.json', $response->headers->get('Content-Disposition'));

        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('supplier_name', $data[0]);
        $this->assertArrayHasKey('layups', $data[0]);
    }

    public function test_import_template_csv_returns_downloadable_csv(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('suppliers.import.template', 'csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('import-template.csv', $response->headers->get('Content-Disposition'));
    }
}
