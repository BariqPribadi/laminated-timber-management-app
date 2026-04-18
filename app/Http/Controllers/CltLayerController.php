<?php

namespace App\Http\Controllers;

use App\Exports\LayerExport;
use App\Exports\LayerImportTemplateExport;
use App\Exports\LayersExport;
use App\Http\Requests\Layer\ImportLayerRequest;
use App\Http\Requests\Layer\StoreLayerRequest;
use App\Http\Requests\Layer\StoreStandaloneLayerRequest;
use App\Http\Requests\Layer\UpdateLayerRequest;
use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CltLayerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $layers = CltLayer::with(['layup.supplier'])
            ->when($request->supplier, fn ($q, $s) => $q->whereHas('layup.supplier', fn ($q) => $q->where('name', 'like', "%{$s}%")))
            ->when($request->search, fn ($q, $s) => $q->whereHas('layup', fn ($q) => $q->where('name', 'like', "%{$s}%")))
            ->latest()->paginate(8)->withQueryString();

        $allSuppliers = Supplier::orderBy('name')->get();
        $allLayups    = CltLayup::orderBy('name')->get()
            ->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'supplier_id' => $l->supplier_id]);

        return view('layers.index', compact('layers', 'allSuppliers', 'allLayups'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Supplier $supplier, CltLayup $layup)
    {
        return view('suppliers.layups.layers.create', compact('supplier', 'layup'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLayerRequest $request, Supplier $supplier, CltLayup $layup)
    {
        $validated = $request->validated();

        try {
            $layer = $layup->layers()->create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create layer. Please try again.');
        }

        return redirect()->route('suppliers.layups.show', [$supplier, $layup])
            ->with('success', "Layer #{$layer->layer_order} has been created.");
    }

    public function createStandalone()
    {
        $suppliers = Supplier::orderBy('name')->get();
        $layups = CltLayup::with('supplier')->orderBy('name')->get();

        return view('layers.create', compact('suppliers', 'layups'));
    }

    public function storeStandalone(StoreStandaloneLayerRequest $request)
    {
        $validated = $request->validated();

        try {
            $layer = CltLayer::create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create layer. Please try again.');
        }

        return redirect()->route('layers.index')
            ->with('success', "Layer #{$layer->layer_order} has been created.");
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $_supplier, CltLayup $_layup, CltLayer $_layer) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        return view('suppliers.layups.layers.edit', compact('supplier', 'layup', 'layer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLayerRequest $request, Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        $validated = $request->validated();

        try {
            $layer->update($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to update layer. Please try again.');
        }

        $message = "Layer #{$layer->layer_order} has been updated.";

        return $request->redirect_back === 'index'
            ? redirect()->route('layers.index')->with('success', $message)
            : redirect()->route('suppliers.layups.show', [$supplier, $layup])->with('success', $message);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        $order = $layer->layer_order;

        try {
            $layer->delete();
        } catch (\Exception) {
            $errorTarget = $request->redirect_back === 'index'
                ? redirect()->route('layers.index')
                : redirect()->route('suppliers.layups.show', [$supplier, $layup]);

            return $errorTarget->with('error', "Failed to delete Layer #{$order}. Please try again.");
        }

        $message = "Layer #{$order} has been deleted.";

        return $request->redirect_back === 'index'
            ? redirect()->route('layers.index')->with('success', $message)
            : redirect()->route('suppliers.layups.show', [$supplier, $layup])->with('success', $message);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'json';
        $layers = CltLayer::with(['layup.supplier'])
            ->orderBy('layer_order')
            ->get();

        return match ($format) {
            'csv' => $this->exportCsv($layers),
            'xlsx' => Excel::download(new LayersExport, 'layers.xlsx'),
            default => $this->exportJson($layers),
        };
    }

    private function exportJson($layers)
    {
        $data = $layers->map(fn ($l) => [
            'layup_name' => $l->layup->name,
            'supplier_name' => $l->layup->supplier->name,
            'layer_order' => $l->layer_order,
            'thickness'   => $l->thickness,
            'width'       => $l->width,
            'angle'       => $l->angle,
        ]);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="layers.json"',
        ], JSON_PRETTY_PRINT);
    }

    private function exportCsv($layers)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="layers.csv"',
        ];

        $callback = function () use ($layers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle']);

            foreach ($layers as $l) {
                fputcsv($handle, [
                    $l->layup->name,
                    $l->layup->supplier->name,
                    $l->layer_order,
                    $l->thickness,
                    $l->width,
                    $l->angle,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSingle(Request $request, CltLayer $layer)
    {
        $layer->load('layup.supplier');
        $format = $request->format ?? 'json';
        $filename = 'layer-' . $layer->id;

        return match ($format) {
            'csv'  => $this->exportSingleCsv($layer, $filename),
            'xlsx' => Excel::download(new LayerExport($layer), "{$filename}.xlsx"),
            default => $this->exportSingleJson($layer, $filename),
        };
    }

    private function exportSingleJson(CltLayer $layer, string $filename)
    {
        $data = [
            [
                'layup_name' => $layer->layup->name,
                'supplier_name' => $layer->layup->supplier->name,
                'layer_order' => $layer->layer_order,
                'thickness'   => $layer->thickness,
                'width'       => $layer->width,
                'angle'       => $layer->angle,
            ],
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => "attachment; filename=\"{$filename}.json\"",
        ], JSON_PRETTY_PRINT);
    }

    private function exportSingleCsv(CltLayer $layer, string $filename)
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function () use ($layer) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle']);
            fputcsv($handle, [
                $layer->layup->name,
                $layer->layup->supplier->name,
                $layer->layer_order,
                $layer->thickness,
                $layer->width,
                $layer->angle,
            ]);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(ImportLayerRequest $request)
    {
        try {
            $raw    = $this->parseLayerFileRaw($request->file('file'));
            $layers = $this->extractLayerRows($raw);

            if (empty($layers)) {
                return redirect()->back()->with('error', 'The file contains no layer data.');
            }

            $ext  = strtolower($request->file('file')->getClientOriginalExtension());
            $meta = $this->extractLayerFileMeta($raw);

            if (in_array($ext, ['xlsx', 'xls']) && $request->filled('layup_id') && ($meta['layup_name'] || $meta['supplier_name'])) {
                $selectedLayup = CltLayup::with('supplier')->findOrFail($request->layup_id);
                $fileInfo      = array_filter([$meta['layup_name'], $meta['supplier_name']]);

                $isSame = $meta['layup_name'] === $selectedLayup->name
                    && (! $meta['supplier_name'] || $meta['supplier_name'] === $selectedLayup->supplier?->name);

                if (! $isSame) {
                    session(['pending_xlsx_layer_import' => [
                        'layers'            => $layers,
                        'layup_id'          => $request->layup_id,
                        'conflict_strategy' => $request->conflict_strategy,
                        'file_info'         => implode(' / ', $fileInfo),
                    ]]);

                    return redirect()->route('layers.index')
                        ->with('show_xlsx_layup_override', true)
                        ->with('xlsx_file_layup_info', implode(' / ', $fileInfo))
                        ->with('xlsx_selected_layup', $selectedLayup->name . ' (' . $selectedLayup->supplier?->name . ')');
                }
            }

            $layup = $this->resolveTargetLayup($request, $meta);

            return $this->runLayerImport($layup, $layers, $request->conflict_strategy, $request->file('file')->getClientOriginalName());

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importConfirmLayup(Request $request)
    {
        $pending = session('pending_xlsx_layer_import');
        session()->forget('pending_xlsx_layer_import');

        if ($request->action === 'cancel') {
            return redirect()->route('layers.index')->with('info', 'Import cancelled.');
        }

        if (! $pending) {
            return redirect()->route('layers.index')->with('error', 'Import session expired. Please try again.');
        }

        try {
            $layup = CltLayup::findOrFail($pending['layup_id']);
            return $this->runLayerImport($layup, $pending['layers'], $pending['conflict_strategy']);
        } catch (\Exception $e) {
            return redirect()->route('layers.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    private function resolveTargetLayup(ImportLayerRequest $request, array $meta): CltLayup
    {
        if ($request->filled('layup_id')) {
            return CltLayup::findOrFail($request->layup_id);
        }

        if ($meta['layup_name']) {
            $query = CltLayup::where('name', $meta['layup_name']);
            if ($meta['supplier_name']) {
                $query->whereHas('supplier', fn ($q) => $q->where('name', $meta['supplier_name']));
            }
            $layup = $query->first();
            if ($layup) return $layup;
            throw new \InvalidArgumentException("Layup \"{$meta['layup_name']}\" not found" . ($meta['supplier_name'] ? " under supplier \"{$meta['supplier_name']}\"" : '') . '. Please select it manually.');
        }

        throw new \InvalidArgumentException('No layup selected and the file has no layup_name. Please select a target layup.');
    }

    private function runLayerImport(CltLayup $layup, array $layers, string $strategy, string $fileName = 'uploaded file'): \Illuminate\Http\RedirectResponse
    {
        $orders     = array_column($layers, 'layer_order');
        $duplicates = array_keys(array_filter(array_count_values($orders), fn ($c) => $c > 1));
        if (! empty($duplicates)) {
            return redirect()->back()->with('error', 'File contains duplicate layer orders: ' . implode(', ', $duplicates) . '. Please fix the file before importing.');
        }

        $layup->loadMissing('supplier');
        $existingLayers = $layup->layers()->get()->keyBy('layer_order');

        if ($strategy === 'resolve') {
            $conflicts = [];
            foreach ($layers as $layerData) {
                $existing = $existingLayers->get($layerData['layer_order']);
                if ($existing && (
                    (float) $existing->thickness !== (float) $layerData['thickness'] ||
                    (float) $existing->width     !== (float) $layerData['width']     ||
                    (float) $existing->angle     !== (float) $layerData['angle']
                )) {
                    $conflicts[] = [
                        'type'        => 'layer_order',
                        'supplier'    => $layup->supplier->name,
                        'layup'       => $layup->name,
                        'layer_order' => $layerData['layer_order'],
                        'existing'    => ['thickness' => $existing->thickness, 'width' => $existing->width, 'angle' => $existing->angle],
                        'incoming'    => ['thickness' => $layerData['thickness'], 'width' => $layerData['width'], 'angle' => $layerData['angle']],
                    ];
                }
            }

            if (! empty($conflicts)) {
                session([
                    'layer_resolve_data' => ['layup_id' => $layup->id, 'layers' => $layers],
                    'import_conflicts'   => $conflicts,
                    'import_file_name'   => $fileName,
                ]);

                return redirect()->route('layers.index')->with('show_conflict_resolver', true);
            }

            $strategy = 'skip';
        }

        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($layers as $layerData) {
            $existing = $existingLayers->get($layerData['layer_order']);
            if ($existing) {
                if ($strategy === 'overwrite') {
                    $existing->update(['thickness' => $layerData['thickness'], 'width' => $layerData['width'], 'angle' => $layerData['angle']]);
                    $result['updated']++;
                } else {
                    $result['skipped']++;
                }
            } else {
                $layup->layers()->create($layerData);
                $result['created']++;
            }
        }

        if ($result['created'] === 0 && $result['updated'] === 0 && $result['skipped'] === 0) {
            return redirect()->route('layers.index')->with('info', 'Nothing to import — file is empty or all layers already exist.');
        }

        $parts = [];
        if ($result['created'] > 0) $parts[] = "{$result['created']} added";
        if ($result['updated'] > 0) $parts[] = "{$result['updated']} updated";
        if ($result['skipped'] > 0) $parts[] = "{$result['skipped']} skipped (conflict)";

        return redirect()->route('layers.index')->with('success', 'Import complete. ' . implode(', ', $parts) . '.');
    }

    public function importResolve(\Illuminate\Http\Request $request)
    {
        if ($request->action === 'cancel') {
            session()->forget(['layer_resolve_data', 'import_conflicts', 'import_file_name']);
            return redirect()->route('layers.index')->with('info', 'Import cancelled.');
        }

        $request->validate([
            'resolutions'            => 'required|array|min:1',
            'resolutions.*.supplier' => 'required|string',
            'resolutions.*.layup'    => 'required|string',
            'resolutions.*.decision' => 'required|in:keep,accept',
        ]);

        $pending = session('layer_resolve_data');
        session()->forget(['layer_resolve_data', 'import_conflicts', 'import_file_name']);

        if (! $pending) {
            return redirect()->route('layers.index')->with('error', 'Import session expired. Please upload the file again.');
        }

        try {
            $layup          = CltLayup::findOrFail($pending['layup_id']);
            $layers         = $pending['layers'];
            $existingLayers = $layup->layers()->get()->keyBy('layer_order');

            $decision = $request->resolutions[0]['decision'] ?? 'keep';

            $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];

            foreach ($layers as $layerData) {
                $existing = $existingLayers->get($layerData['layer_order']);
                if ($existing) {
                    $isConflict = (float) $existing->thickness !== (float) $layerData['thickness']
                        || (float) $existing->width     !== (float) $layerData['width']
                        || (float) $existing->angle     !== (float) $layerData['angle'];

                    if ($isConflict && $decision === 'accept') {
                        $existing->update(['thickness' => $layerData['thickness'], 'width' => $layerData['width'], 'angle' => $layerData['angle']]);
                        $result['updated']++;
                    } else {
                        $result['skipped']++;
                    }
                } else {
                    $layup->layers()->create($layerData);
                    $result['created']++;
                }
            }

            $parts = [];
            if ($result['created'] > 0) $parts[] = "{$result['created']} added";
            if ($result['updated'] > 0) $parts[] = "{$result['updated']} updated (incoming accepted)";
            if ($result['skipped'] > 0) $parts[] = "{$result['skipped']} skipped";

            if (empty($parts)) {
                return redirect()->route('layers.index')->with('info', 'Import skipped. All resolved data matches existing records.');
            }

            return redirect()->route('layers.index')->with('success', 'Import complete. ' . implode(', ', $parts) . '.');
        } catch (\Exception $e) {
            return redirect()->route('layers.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importTemplate(string $format)
    {
        return match ($format) {
            'csv'  => response()->stream(function () {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['layer_order', 'thickness', 'width', 'angle']);
                fputcsv($handle, [1, 40, 1200, 0]);
                fputcsv($handle, [2, 35, 1200, 90]);
                fputcsv($handle, [3, 40, 1000, 0]);
                fclose($handle);
            }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="layer-import-template.csv"']),
            'xlsx' => Excel::download(new LayerImportTemplateExport, 'layer-import-template.xlsx'),
            default => response()->json([
                ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
                ['layer_order' => 3, 'thickness' => 40, 'width' => 1000, 'angle' => 0],
            ], 200, ['Content-Disposition' => 'attachment; filename="layer-import-template.json"'], JSON_PRETTY_PRINT),
        };
    }

    /** Returns raw rows (all columns) from the file. */
    private function parseLayerFileRaw(\Illuminate\Http\UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'json') {
            $data = json_decode(file_get_contents($file->getRealPath()), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('Invalid JSON file.');
            }
            return array_is_list($data) ? $data : [$data];
        }

        if ($ext === 'csv') {
            $handle  = fopen($file->getRealPath(), 'r');
            $headers = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle));
            $rows    = [];
            while (($row = fgetcsv($handle)) !== false) {
                $r = array_combine($headers, $row);
                if (array_filter($r)) $rows[] = $r;
            }
            fclose($handle);
            return $rows;
        }

        if (in_array($ext, ['xlsx', 'xls'])) {
            $rows    = Excel::toArray([], $file)[0];
            $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
            $result  = [];
            foreach (array_slice($rows, 1) as $row) {
                if (array_filter($row)) $result[] = array_combine($headers, $row);
            }
            return $result;
        }

        throw new \InvalidArgumentException('Unsupported file format.');
    }

    /** Extract only the layer fields needed for import. */
    private function extractLayerRows(array $raw): array
    {
        return array_map(fn ($r) => [
            'layer_order' => (int)   ($r['layer_order']        ?? 0),
            'thickness'   => (float) ($r['thickness (mm)']     ?? $r['thickness'] ?? 0),
            'width'       => (float) ($r['width (mm)']         ?? $r['width']     ?? 0),
            'angle'       => (float) ($r['angle (°)']          ?? $r['angle']     ?? 0),
        ], $raw);
    }

    /** Extract layup/supplier metadata from the first row (if present). */
    private function extractLayerFileMeta(array $raw): array
    {
        $first = $raw[0] ?? [];
        return [
            'layup_name'    => trim($first['layup_name']    ?? ''),
            'supplier_name' => trim($first['supplier_name'] ?? ''),
        ];
    }
}
