<?php

namespace App\Services;

use App\Contracts\CltImportContract;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class CltImportService implements CltImportContract
{
    public function parse(UploadedFile $file): array
    {
        return match (strtolower($file->getClientOriginalExtension())) {
            'json'        => $this->parseJson($file),
            'csv'         => $this->parseCsv($file),
            'xlsx', 'xls' => $this->parseExcel($file),
            default       => throw new \InvalidArgumentException('Unsupported file format.'),
        };
    }

    public function analyze(array $data): array
    {
        $conflicts    = [];
        $allSuppliers = Supplier::all();

        foreach ($data as $supplierData) {
            foreach ($supplierData['layups'] ?? [] as $layupData) {
                $orders     = array_column($layupData['layers'] ?? [], 'layer_order');
                $duplicates = array_keys(array_filter(array_count_values($orders), fn ($c) => $c > 1));

                if (! empty($duplicates)) {
                    $conflicts[] = [
                        'type'             => 'duplicate_layer_order_in_file',
                        'supplier'         => $supplierData['supplier_name'],
                        'layup'            => $layupData['layup_name'],
                        'duplicate_orders' => $duplicates,
                    ];
                }
            }

            $existing = $this->findInCollection($allSuppliers, $supplierData['supplier_name'], 'name');
            if (! $existing) continue;

            if (empty($supplierData['layups'])) {
                $conflicts[] = [
                    'type'     => 'supplier_no_layup',
                    'supplier' => $supplierData['supplier_name'],
                ];
                continue;
            }

            $existingLayups = CltLayup::where('supplier_id', $existing->id)->get();

            foreach ($supplierData['layups'] as $layupData) {
                $existingLayup = $this->findInCollection($existingLayups, $layupData['layup_name'], 'name');
                if (! $existingLayup) continue;

                $importedName = $layupData['layup_name'] . ' (imported)';
                if ($this->findInCollection($existingLayups, $importedName, 'name')) {
                    $conflicts[] = [
                        'type'     => 'layup_already_duplicated',
                        'supplier' => $supplierData['supplier_name'],
                        'layup'    => $layupData['layup_name'],
                    ];
                    continue;
                }

                $existingLayers = $existingLayup->layers()->get()->keyBy('layer_order');

                foreach ($layupData['layers'] ?? [] as $layerData) {
                    $existingLayer = $existingLayers->get($layerData['layer_order']);
                    if (! $existingLayer) continue;

                    if (
                        (float) $existingLayer->thickness === (float) $layerData['thickness'] &&
                        (float) $existingLayer->width     === (float) $layerData['width']     &&
                        (float) $existingLayer->angle     === (float) $layerData['angle']
                    ) {
                        continue;
                    }

                    $conflicts[] = [
                        'type'        => 'layer_order',
                        'supplier'    => $supplierData['supplier_name'],
                        'layup'       => $layupData['layup_name'],
                        'layer_order' => $layerData['layer_order'],
                        'existing'    => [
                            'thickness' => $existingLayer->thickness,
                            'width'     => $existingLayer->width,
                            'angle'     => $existingLayer->angle,
                        ],
                        'incoming'    => [
                            'thickness' => $layerData['thickness'],
                            'width'     => $layerData['width'],
                            'angle'     => $layerData['angle'],
                        ],
                    ];
                }
            }
        }

        return $conflicts;
    }

    public function execute(array $data, string $strategy = 'duplicate'): array
    {
        $result       = ['created' => 0, 'duplicated' => 0, 'updated' => 0, 'skipped' => 0, 'rejected' => 0];
        $allSuppliers = Supplier::all();

        DB::transaction(function () use ($data, &$result, $allSuppliers, $strategy) {
            foreach ($data as $supplierData) {
                $supplier = $this->findInCollection($allSuppliers, $supplierData['supplier_name'], 'name');

                if (! $supplier) {
                    $supplier = Supplier::create([
                        'name'          => $supplierData['supplier_name'],
                        'contact'       => $supplierData['contact'] ?? null,
                        'address'       => $supplierData['address'] ?? null,
                        'certification' => $supplierData['certification'] ?? null,
                    ]);
                    $result['created']++;
                } elseif ($strategy === 'overwrite') {
                    $supplier->update([
                        'contact'       => $supplierData['contact'] ?? $supplier->contact,
                        'address'       => $supplierData['address'] ?? $supplier->address,
                        'certification' => $supplierData['certification'] ?? $supplier->certification,
                    ]);
                }

                if (empty($supplierData['layups'])) {
                    $result['rejected']++;
                    continue;
                }

                $existingLayups = CltLayup::where('supplier_id', $supplier->id)->get();

                foreach ($supplierData['layups'] as $layupData) {
                    $existingLayup = $this->findInCollection($existingLayups, $layupData['layup_name'], 'name');

                    if ($existingLayup) {
                        $existingLayers = $existingLayup->layers()->get()->keyBy('layer_order');
                        $incomingLayers = $layupData['layers'] ?? [];
                        $allIdentical   = count($incomingLayers) === $existingLayers->count()
                            && collect($incomingLayers)->every(function ($layerData) use ($existingLayers) {
                                $existing = $existingLayers->get($layerData['layer_order']);
                                return $existing
                                    && (float) $existing->thickness === (float) $layerData['thickness']
                                    && (float) $existing->width     === (float) $layerData['width']
                                    && (float) $existing->angle     === (float) $layerData['angle'];
                            });

                        if ($allIdentical) {
                            $result['skipped']++;
                            continue;
                        }

                        if ($strategy === 'overwrite') {
                            $existingLayup->update([
                                'species' => $layupData['species'] ?? $existingLayup->species,
                                'status'  => $layupData['status'] ?? $existingLayup->status,
                            ]);
                            $existingLayup->layers()->delete();
                            $layup = $existingLayup;
                            $result['updated']++;
                        } else {
                            $layup = $supplier->layups()->create([
                                'name'    => $layupData['layup_name'] . ' (imported)',
                                'species' => $layupData['species'] ?? null,
                                'status'  => $layupData['status'] ?? 'draft',
                            ]);
                            $result['duplicated']++;
                        }
                    } else {
                        $layup = $supplier->layups()->create([
                            'name'    => $layupData['layup_name'],
                            'species' => $layupData['species'] ?? null,
                            'status'  => $layupData['status'] ?? 'draft',
                        ]);
                        $result['created']++;
                    }

                    foreach ($layupData['layers'] ?? [] as $layerData) {
                        $layup->layers()->create([
                            'layer_order' => $layerData['layer_order'],
                            'thickness'   => $layerData['thickness'],
                            'width'       => $layerData['width'],
                            'angle'       => $layerData['angle'],
                        ]);
                    }
                }
            }
        });

        return $result;
    }

    public function dryRun(array $data, string $strategy = 'duplicate'): array
    {
        $result = ['created' => 0, 'duplicated' => 0, 'updated' => 0, 'skipped' => 0, 'rejected' => 0, 'conflicts' => [], 'blocked' => false];

        $conflicts = $this->analyze($data);
        $result['conflicts'] = $conflicts;

        if (collect($conflicts)->where('type', 'duplicate_layer_order_in_file')->isNotEmpty()) {
            $result['blocked'] = true;
            return $result;
        }

        $allSuppliers = Supplier::all();

        foreach ($data as $supplierData) {
            $supplier      = $this->findInCollection($allSuppliers, $supplierData['supplier_name'], 'name');
            $isNewSupplier = ! $supplier;

            if ($isNewSupplier) {
                $result['created']++;
            }

            if (empty($supplierData['layups'])) {
                $result['rejected']++;
                continue;
            }

            if ($isNewSupplier) {
                $result['created'] += count($supplierData['layups']);
                continue;
            }

            $existingLayups = CltLayup::where('supplier_id', $supplier->id)->get();

            foreach ($supplierData['layups'] as $layupData) {
                $existingLayup = $this->findInCollection($existingLayups, $layupData['layup_name'], 'name');

                if (! $existingLayup) {
                    $result['created']++;
                    continue;
                }

                $existingLayers = $existingLayup->layers()->get()->keyBy('layer_order');
                $incomingLayers = $layupData['layers'] ?? [];
                $allIdentical   = count($incomingLayers) === $existingLayers->count()
                    && collect($incomingLayers)->every(function ($ld) use ($existingLayers) {
                        $e = $existingLayers->get($ld['layer_order']);
                        return $e
                            && (float) $e->thickness === (float) $ld['thickness']
                            && (float) $e->width     === (float) $ld['width']
                            && (float) $e->angle     === (float) $ld['angle'];
                    });

                if ($allIdentical) {
                    $result['skipped']++;
                    continue;
                }

                if ($strategy === 'overwrite') {
                    $result['updated']++;
                } else {
                    $result['duplicated']++;
                }
            }
        }

        return $result;
    }

    public function normalize(string $name): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }

    private function findInCollection(Collection $collection, string $name, string $field): mixed
    {
        $normalized = $this->normalize($name);
        return $collection->first(fn ($item) => $this->normalize($item->$field) === $normalized);
    }

    private function parseJson(UploadedFile $file): array
    {
        $data = json_decode(file_get_contents($file->getRealPath()), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('Invalid JSON file.');
        }

        return array_is_list($data) ? $data : [$data];
    }

    private function parseCsv(UploadedFile $file): array
    {
        $handle  = fopen($file->getRealPath(), 'r');
        $headers = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle));
        $rows    = [];

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($headers, $row);
        }
        fclose($handle);

        return $this->flatToNested($rows);
    }

    private function parseExcel(UploadedFile $file): array
    {
        $sheets  = Excel::toArray([], $file);
        $rows    = $sheets[0];
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $data    = [];

        foreach (array_slice($rows, 1) as $row) {
            if (array_filter($row)) {
                $data[] = array_combine($headers, $row);
            }
        }

        return $this->flatToNested($data);
    }

    private function flatToNested(array $rows): array
    {
        $suppliers = [];

        foreach ($rows as $row) {
            $supplierName = trim($row['supplier_name'] ?? $row['name'] ?? '');
            if (! $supplierName) continue;

            if (! isset($suppliers[$supplierName])) {
                $suppliers[$supplierName] = [
                    'supplier_name' => $supplierName,
                    'contact'       => $row['contact'] ?? null,
                    'address'       => $row['address'] ?? null,
                    'certification' => $row['certification'] ?? null,
                    'layups'        => [],
                ];
            }

            $layupName = trim($row['layup_name'] ?? '');
            if (! $layupName) continue;

            if (! isset($suppliers[$supplierName]['layups'][$layupName])) {
                $suppliers[$supplierName]['layups'][$layupName] = [
                    'layup_name' => $layupName,
                    'species'    => $row['species'] ?? null,
                    'status'     => $row['status'] ?? 'draft',
                    'layers'     => [],
                ];
            }

            $layerOrder = $row['layer_order'] ?? null;
            if ($layerOrder !== null && $layerOrder !== '') {
                $suppliers[$supplierName]['layups'][$layupName]['layers'][] = [
                    'layer_order' => (int) $layerOrder,
                    'thickness'   => (float) ($row['thickness (mm)'] ?? $row['thickness'] ?? 0),
                    'width'       => (float) ($row['width (mm)'] ?? $row['width'] ?? 0),
                    'angle'       => (float) ($row['angle (°)'] ?? $row['angle'] ?? 0),
                ];
            }
        }

        return array_values(array_map(function ($supplier) {
            $supplier['layups'] = array_values(array_map(function ($layup) {
                $layup['layers'] = array_values($layup['layers']);
                return $layup;
            }, $supplier['layups']));
            return $supplier;
        }, $suppliers));
    }

    public function executeWithResolutions(array $data, array $decisionMap): array
    {
        $result       = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'rejected' => 0];
        $allSuppliers = Supplier::all();
    
        DB::transaction(function () use ($data, &$result, $allSuppliers, $decisionMap) {
            foreach ($data as $supplierData) {
                $supplier = $this->findInCollection($allSuppliers, $supplierData['supplier_name'], 'name');
    
                if (! $supplier) {
                    $supplier = Supplier::create([
                        'name'          => $supplierData['supplier_name'],
                        'contact'       => $supplierData['contact'] ?? null,
                        'address'       => $supplierData['address'] ?? null,
                        'certification' => $supplierData['certification'] ?? null,
                    ]);
                    $result['created']++;
                }
    
                if (empty($supplierData['layups'])) {
                    $result['rejected']++;
                    continue;
                }
    
                $existingLayups = CltLayup::where('supplier_id', $supplier->id)->get();
    
                foreach ($supplierData['layups'] as $layupData) {
                    $mapKey        = "{$supplierData['supplier_name']}||{$layupData['layup_name']}";
                    $existingLayup = $this->findInCollection($existingLayups, $layupData['layup_name'], 'name');
    
                    if ($existingLayup) {
                        $decision = $decisionMap[$mapKey] ?? null;
    
                        if ($decision === 'keep') {
                            $result['skipped']++;
                            continue;
                        }
    
                        if ($decision === 'accept') {
                            $existingLayup->update([
                                'species' => $layupData['species'] ?? $existingLayup->species,
                                'status'  => $layupData['status']  ?? $existingLayup->status,
                            ]);
                            $existingLayup->layers()->delete();
    
                            foreach ($layupData['layers'] ?? [] as $layerData) {
                                $existingLayup->layers()->create([
                                    'layer_order' => $layerData['layer_order'],
                                    'thickness'   => $layerData['thickness'],
                                    'width'       => $layerData['width'],
                                    'angle'       => $layerData['angle'],
                                ]);
                            }
                            $result['updated']++;
                            continue;
                        }
    
                        $result['skipped']++;
                        continue;
                    }
    
                    $layup = $supplier->layups()->create([
                        'name'    => $layupData['layup_name'],
                        'species' => $layupData['species'] ?? null,
                        'status'  => $layupData['status']  ?? 'draft',
                    ]);
                    $result['created']++;
    
                    foreach ($layupData['layers'] ?? [] as $layerData) {
                        $layup->layers()->create([
                            'layer_order' => $layerData['layer_order'],
                            'thickness'   => $layerData['thickness'],
                            'width'       => $layerData['width'],
                            'angle'       => $layerData['angle'],
                        ]);
                    }
                }
            }
        });
    
        return $result;
    }
}
