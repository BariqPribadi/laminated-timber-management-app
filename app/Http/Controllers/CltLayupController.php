<?php

namespace App\Http\Controllers;

use App\Contracts\CltImportContract;
use App\Exports\LayupImportTemplateExport;
use App\Exports\LayupFlatExport;
use App\Exports\LayupFullExport;
use App\Exports\LayupsExport;
use App\Exports\LayupsFullExport;
use App\Http\Controllers\Concerns\BuildsImportMessage;
use App\Http\Requests\ImportExecuteRequest;
use App\Http\Requests\Layup\ImportLayupRequest;
use App\Http\Requests\Layup\StoreLayupRequest;
use App\Http\Requests\Layup\StoreStandaloneLayupRequest;
use App\Http\Requests\Layup\UpdateLayupRequest;
use App\Http\Requests\ResolveImportRequest;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CltLayupController extends Controller
{
    use BuildsImportMessage;

    public function __construct(private CltImportContract $importService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $allSpecies = CltLayup::distinct()
            ->orderBy('species')
            ->pluck('species')
            ->filter()
            ->values();

        $allSuppliers = Supplier::orderBy('name')->get();

        $layups = CltLayup::with('supplier')
            ->withCount('layers')
            ->withSum('layers', 'thickness')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->supplier, fn ($q, $s) => $q->whereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$s}%")))
            ->when($request->sort === 'layers_asc', fn ($q) => $q->orderBy('layers_count', 'asc'))
            ->when($request->sort === 'layers_desc', fn ($q) => $q->orderBy('layers_count', 'desc'))
            ->when($request->species, fn ($q, $s) => $q->where('species', $s))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when(! $request->sort, fn ($q) => $q->latest())
            ->paginate(8)
            ->withQueryString();

        return view('layups.index', compact('layups', 'allSpecies', 'allSuppliers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Supplier $supplier)
    {
        return view('suppliers.layups.create', compact('supplier'));
    }

    public function createStandalone()
    {
        $suppliers = Supplier::orderBy('name')->get();

        return view('layups.create', compact('suppliers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLayupRequest $request, Supplier $supplier)
    {
        $validated = $request->validated();

        try {
            $layup = $supplier->layups()->create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create layup. Please try again.');
        }

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', "Layup \"{$layup->name}\" has been created.");
    }

    public function storeStandalone(StoreStandaloneLayupRequest $request)
    {
        $validated = $request->validated();

        try {
            $layup = CltLayup::create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create layup. Please try again.');
        }

        return redirect()->route('layups.index')
            ->with('success', "Layup \"{$layup->name}\" has been created.");
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier, CltLayup $layup)
    {
        $layup->load(['layers' => fn ($q) => $q->orderBy('layer_order')]);

        return view('suppliers.layups.show', compact('supplier', 'layup'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier, CltLayup $layup)
    {
        return view('suppliers.layups.edit', compact('supplier', 'layup'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLayupRequest $request, Supplier $supplier, CltLayup $layup)
    {
        $validated = $request->validated();

        try {
            $layup->update($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to update layup. Please try again.');
        }

        $message = "Layup \"{$layup->name}\" has been updated.";

        return match ($request->redirect_back) {
            'index'      => redirect()->route('layups.index')->with('success', $message),
            'layup_show' => redirect()->route('suppliers.layups.show', [$supplier, $layup])->with('success', $message),
            default      => redirect()->route('suppliers.show', $supplier)->with('success', $message),
        };
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier, CltLayup $layup)
    {
        $name = $layup->name;

        try {
            $layup->delete();
        } catch (\Exception) {
            $errorTarget = $request->redirect_back === 'layups_index'
                ? redirect()->route('layups.index')
                : redirect()->route('suppliers.show', $supplier);

            return $errorTarget->with('error', "Failed to delete layup \"{$name}\". Please try again.");
        }

        $message = "Layup \"{$name}\" has been deleted.";

        return $request->redirect_back === 'layups_index'
            ? redirect()->route('layups.index')->with('success', $message)
            : redirect()->route('suppliers.show', $supplier)->with('success', $message);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'json';
        $layups = CltLayup::with(['supplier', 'layers' => fn ($q) => $q->orderBy('layer_order')])
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->latest()
            ->get();

        $supplierId = $request->supplier_id ? (int) $request->supplier_id : null;

        return match ($format) {
            'csv'       => $this->exportCsv($layups),
            'xlsx'      => Excel::download(new LayupsFullExport($supplierId), 'layups.xlsx'),
            'xlsx_flat' => Excel::download(new LayupsExport($supplierId), 'layups-flat.xlsx'),
            default     => $this->exportJson($layups),
        };
    }

    private function exportJson($layups)
    {
        $data = $layups->map(fn ($l) => [
            'layup_name'   => $l->name,
            'supplier_name' => $l->supplier->name,
            'species'      => $l->species,
            'status'       => $l->status,
            'layers_count' => $l->layers->count(),
            'layers'       => $l->layers->map(fn ($r) => [
                'layer_order' => $r->layer_order,
                'thickness'   => $r->thickness,
                'width'       => $r->width,
                'angle'       => $r->angle,
            ]),
        ]);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="layups.json"',
        ], JSON_PRETTY_PRINT);
    }

    private function exportCsv($layups)
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="layups.csv"',
        ];

        $callback = function () use ($layups) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['layup_name', 'supplier_name', 'species', 'status', 'layers_count', 'layer_order', 'thickness', 'width', 'angle']);

            foreach ($layups as $l) {
                $layersCount = $l->layers->count();

                if ($l->layers->isEmpty()) {
                    fputcsv($handle, [$l->name, $l->supplier->name, $l->species ?? '', $l->status, $layersCount, '', '', '', '']);
                    continue;
                }

                foreach ($l->layers as $r) {
                    fputcsv($handle, [$l->name, $l->supplier->name, $l->species ?? '', $l->status, $layersCount, $r->layer_order, $r->thickness, $r->width, $r->angle]);
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSingle(Request $request, CltLayup $layup)
    {
        $layup->load(['supplier', 'layers' => fn ($q) => $q->orderBy('layer_order')]);
        $format = $request->format ?? 'json';
        $filename = str($layup->name)->slug()->toString();

        return match ($format) {
            'csv'       => $this->exportSingleCsv($layup, $filename),
            'xlsx'      => Excel::download(new LayupFullExport($layup), "{$filename}.xlsx"),
            'xlsx_flat' => Excel::download(new LayupFlatExport($layup), "{$filename}-flat.xlsx"),
            default     => $this->exportSingleJson($layup, $filename),
        };
    }

    private function exportSingleJson(CltLayup $layup, string $filename)
    {
        $data = [
            [
                'layup_name'   => $layup->name,
                'supplier_name' => $layup->supplier->name,
                'species'      => $layup->species,
                'status'       => $layup->status,
                'layers_count' => $layup->layers->count(),
                'layers'       => $layup->layers->map(fn ($l) => [
                    'layer_order' => $l->layer_order,
                    'thickness'   => $l->thickness,
                    'width'       => $l->width,
                    'angle'       => $l->angle,
                ]),
            ],
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => "attachment; filename=\"{$filename}.json\"",
        ], JSON_PRETTY_PRINT);
    }

    private function exportSingleCsv(CltLayup $layup, string $filename)
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function () use ($layup) {
            $handle = fopen('php://output', 'w');
            $layersCount = $layup->layers->count();
            fputcsv($handle, ['layup_name', 'supplier_name', 'species', 'status', 'layers_count', 'layer_order', 'thickness', 'width', 'angle']);
            if ($layup->layers->isEmpty()) {
                fputcsv($handle, [$layup->name, $layup->supplier->name, $layup->species ?? '', $layup->status, $layersCount, '', '', '', '']);
            } else {
                foreach ($layup->layers as $layer) {
                    fputcsv($handle, [
                        $layup->name, $layup->supplier->name, $layup->species ?? '', $layup->status, $layersCount,
                        $layer->layer_order, $layer->thickness, $layer->width, $layer->angle,
                    ]);
                }
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(ImportLayupRequest $request)
    {
        try {
            $rawParsed = $this->importService->parse($request->file('file'));

            if (empty($rawParsed)) {
                return redirect()->back()->with('error', 'The file contains no data. Please check the file format and content.');
            }

            $ext = strtolower($request->file('file')->getClientOriginalExtension());
            if (in_array($ext, ['xlsx', 'xls']) && $request->filled('supplier_id')) {
                $selectedSupplier   = Supplier::findOrFail($request->supplier_id);
                $fileSupplierNames  = collect($rawParsed)->pluck('supplier_name')->filter()->unique()->values();
                $hasConflict        = $fileSupplierNames->isNotEmpty()
                    && ! ($fileSupplierNames->count() === 1 && $fileSupplierNames->first() === $selectedSupplier->name);

                if ($hasConflict) {
                    session(['pending_xlsx_import' => [
                        'raw_parsed'        => $rawParsed,
                        'supplier_id'       => $request->supplier_id,
                        'conflict_strategy' => $request->conflict_strategy,
                        'dry_run'           => $request->boolean('dry_run'),
                    ]]);

                    return redirect()->route('layups.index')
                        ->with('show_xlsx_supplier_override', true)
                        ->with('xlsx_file_suppliers', $fileSupplierNames->implode(', '))
                        ->with('xlsx_selected_supplier', $selectedSupplier->name);
                }
            }

            $data = $this->resolveImportData($request, $rawParsed);

            return $this->runImportFlow($data, $request->conflict_strategy, $request->boolean('dry_run'), $request->file('file')->getClientOriginalName());

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importConfirmSupplier(Request $request)
    {
        $pending = session('pending_xlsx_import');
        session()->forget('pending_xlsx_import');

        if ($request->action === 'cancel') {
            return redirect()->route('layups.index')->with('info', 'Import cancelled.');
        }

        if (! $pending) {
            return redirect()->route('layups.index')->with('error', 'Import session expired. Please try again.');
        }

        try {
            $supplier  = Supplier::findOrFail($pending['supplier_id']);
            $rawParsed = $pending['raw_parsed'];
            $layups    = collect($rawParsed)->flatMap(fn ($s) => $s['layups'] ?? [])->values()->all();

            $data = [[
                'supplier_name' => $supplier->name,
                'contact'       => $supplier->contact,
                'address'       => $supplier->address,
                'certification' => $supplier->certification,
                'layups'        => $layups,
            ]];

            return $this->runImportFlow($data, $pending['conflict_strategy'], $pending['dry_run']);

        } catch (\Exception $e) {
            return redirect()->route('layups.index')->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importExecute(ImportExecuteRequest $request)
    {

        if ($request->action === 'cancel') {
            session()->forget(['import_data', 'import_strategy', 'import_conflicts', 'import_file_name']);
            return redirect()->route('layups.index')->with('info', 'Import cancelled.');
        }

        $strategy = session('import_strategy', 'duplicate');
        $data     = session('import_data');
        session()->forget(['import_data', 'import_strategy', 'import_conflicts', 'import_file_name']);

        if (! $data) {
            return redirect()->route('layups.index')->with('error', 'Import session expired. Please try again.');
        }

        $effectiveStrategy = $strategy === 'resolve' ? 'duplicate' : $strategy;
        $result = $this->importService->execute($data, $effectiveStrategy);

        if ($result['created'] === 0 && $result['duplicated'] === 0 && $result['updated'] === 0 && $result['rejected'] === 0) {
            return redirect()->route('layups.index')
                ->with('info', 'Import skipped. All data in the file is perfectly identical to existing records.');
        }

        return redirect()->route('layups.index')->with('success', $this->buildImportMessage($result));
    }

    public function importResolve(ResolveImportRequest $request)
    {
        $data = session('import_data');

        if (! $data) {
            return redirect()->route('layups.index')
                ->with('error', 'Import session expired. Please upload the file again.');
        }

        $decisionMap = collect($request->resolutions)
            ->mapWithKeys(fn ($r) => ["{$r['supplier']}||{$r['layup']}" => $r['decision']])
            ->all();

        session()->forget(['import_data', 'import_strategy', 'import_conflicts', 'import_file_name']);

        $result = $this->importService->executeWithResolutions($data, $decisionMap);

        if ($result['created'] === 0 && $result['updated'] === 0 && $result['skipped'] === 0) {
            return redirect()->route('layups.index')
                ->with('info', 'Import skipped. All resolved data matches existing records.');
        }

        $parts = [];
        if ($result['created']  > 0) $parts[] = "{$result['created']} created";
        if ($result['updated']  > 0) $parts[] = "{$result['updated']} updated (incoming accepted)";
        if ($result['skipped']  > 0) $parts[] = "{$result['skipped']} kept existing";
        if ($result['rejected'] > 0) $parts[] = "{$result['rejected']} rejected";

        return redirect()->route('layups.index')
            ->with('success', 'Import complete. ' . implode(', ', $parts) . '.');
    }

    private function resolveImportData(ImportLayupRequest $request, array $rawParsed): array
    {
        $firstItem = $rawParsed[0] ?? [];

        if ($request->filled('supplier_id')) {
            $supplier = Supplier::findOrFail($request->supplier_id);

            if (isset($firstItem['layup_name']) && ! isset($firstItem['layups'])) {
                $layups = collect($rawParsed)->map(fn ($item) => [
                    'layup_name' => $item['layup_name'] ?? '',
                    'species'    => $item['species'] ?? null,
                    'status'     => $item['status'] ?? 'draft',
                    'layers'     => $item['layers'] ?? [],
                ])->values()->all();
            } else {
                $layups = collect($rawParsed)->flatMap(fn ($s) => $s['layups'] ?? [])->values()->all();
            }

            if (empty($layups)) {
                throw new \InvalidArgumentException('The file contains no layup data.');
            }

            return [[
                'supplier_name' => $supplier->name,
                'contact'       => $supplier->contact,
                'address'       => $supplier->address,
                'certification' => $supplier->certification,
                'layups'        => $layups,
            ]];
        }

        if (empty($firstItem['supplier_name'])) {
            throw new \InvalidArgumentException('No supplier selected and the file has no supplier_name. Please select a supplier or use a file that includes supplier_name.');
        }

        if (isset($firstItem['layup_name']) && ! isset($firstItem['layups'])) {
            $grouped = [];
            foreach ($rawParsed as $item) {
                $supplierName = trim($item['supplier_name'] ?? '');
                if (! $supplierName) continue;

                $grouped[$supplierName] ??= ['supplier_name' => $supplierName, 'layups' => []];
                $grouped[$supplierName]['layups'][] = [
                    'layup_name' => $item['layup_name'] ?? '',
                    'species'    => $item['species'] ?? null,
                    'status'     => $item['status'] ?? 'active',
                    'layers'     => $item['layers'] ?? [],
                ];
            }

            if (empty($grouped)) {
                throw new \InvalidArgumentException('File has no valid layup data with supplier info.');
            }

            return array_values($grouped);
        }

        return $rawParsed;
    }

    private function runImportFlow(array $data, string $strategy, bool $dryRun, ?string $fileName = null)
    {
        if ($dryRun) {
            $effectiveStrategy = $strategy === 'resolve' ? 'duplicate' : $strategy;
            $preview           = $this->importService->dryRun($data, $effectiveStrategy);

            return redirect()->route('layups.index')->with('dry_run_result', $preview);
        }

        $conflicts         = $this->importService->analyze($data);
        $layerConflicts    = collect($conflicts)->where('type', 'layer_order')->values();
        $alreadyDuplicated = in_array($strategy, ['overwrite', 'resolve'])
            ? collect()
            : collect($conflicts)->where('type', 'layup_already_duplicated')->values();
        $duplicateInFile   = collect($conflicts)->where('type', 'duplicate_layer_order_in_file')->values();

        if ($duplicateInFile->isNotEmpty()) {
            session(['import_conflicts' => $conflicts]);
            return redirect()->route('layups.index')
                ->with('show_layer_conflict_modal', true)
                ->with('layer_conflict_count', 0)
                ->with('already_duplicated_count', 0)
                ->with('duplicate_in_file_count', $duplicateInFile->count())
                ->with('no_layup_count', 0);
        }

        $hasDbConflict = $layerConflicts->isNotEmpty() || $alreadyDuplicated->isNotEmpty();

        if ($hasDbConflict && $strategy !== 'overwrite') {
            session([
                'import_data'      => $data,
                'import_strategy'  => $strategy,
                'import_conflicts' => $conflicts,
                'import_file_name' => $fileName,
            ]);

            if ($strategy === 'resolve') {
                return redirect()->route('layups.index')
                    ->with('show_conflict_resolver', true)
                    ->with('layer_conflict_count', $layerConflicts->count())
                    ->with('no_layup_count', 0);
            }

            return redirect()->route('layups.index')
                ->with('show_layer_conflict_modal', true)
                ->with('layer_conflict_count', $layerConflicts->count())
                ->with('already_duplicated_count', $alreadyDuplicated->count())
                ->with('duplicate_in_file_count', 0)
                ->with('no_layup_count', 0);
        }

        $effectiveStrategy = $strategy === 'resolve' ? 'duplicate' : $strategy;
        $result            = $this->importService->execute($data, $effectiveStrategy);

        if ($result['created'] === 0 && $result['duplicated'] === 0 && $result['updated'] === 0 && $result['rejected'] === 0) {
            return redirect()->route('layups.index')
                ->with('info', 'Import skipped. All data in the file is perfectly identical to existing records.');
        }

        return redirect()->route('layups.index')->with('success', $this->buildImportMessage($result));
    }

    public function importTemplate(string $format)
    {
        return match ($format) {
            'csv'  => $this->templateCsv(),
            'xlsx' => Excel::download(new LayupImportTemplateExport, 'layup-import-template.xlsx'),
            default => response()->json([
                [
                    'layup_name' => 'Layup A', 'species' => 'Pine', 'status' => 'active',
                    'layers'     => [
                        ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                        ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
                    ],
                ],
            ], 200, ['Content-Disposition' => 'attachment; filename="layup-import-template.json"'], JSON_PRETTY_PRINT),
        };
    }

    private function templateCsv()
    {
        $headers = ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="layup-import-template.csv"'];
        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['supplier_name', 'layup_name', 'species', 'status', 'layer_order', 'thickness', 'width', 'angle']);
            fputcsv($handle, ['any', 'Layup A', 'Pine', 'active', 1, 40, 1200, 0]);
            fputcsv($handle, ['any', 'Layup A', 'Pine', 'active', 2, 35, 1200, 90]);
            fputcsv($handle, ['any', 'Layup B', 'Oak',  'draft',  1, 50, 1000, 0]);
            fclose($handle);
        }, 200, $headers);
    }
}

