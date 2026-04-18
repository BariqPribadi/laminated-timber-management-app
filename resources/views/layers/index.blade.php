@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <x-page.header :href="route('layers.create')">
            <x-slot:title>{{ __('Layers') }}</x-slot:title>
            <x-slot:subtitle>{{ __('All CLT layers across all layups.') }}</x-slot:subtitle>
            <x-slot:button>{{ __('Add Layer') }}</x-slot:button>
        </x-page.header>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <x-page.search-form :action="route('layers.index')" placeholder="Search by layup name..." />
                <x-page.search-form :action="route('layers.index')" param="supplier" placeholder="Search by supplier..." />
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <x-ui.import-button />
                <x-page.export-menu route="layers.export" />
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                ID</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Layup</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Supplier</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Order</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Thickness</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Width</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Angle</th>
                            <th class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($layers as $layer)
                            <tr class="hover:bg-gray-50 transition-colors" x-data>
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm font-mono text-gray-500">#{{ str_pad($layer->id, 3, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-gray-900">{{ $layer->layup->name }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('suppliers.show', $layer->layup->supplier) }}"
                                        class="text-sm text-gray-600 hover:text-green-700 transition-colors">
                                        {{ $layer->layup->supplier->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 text-xs font-semibold text-gray-700">
                                        {{ $layer->layer_order }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ number_format($layer->thickness, 0) }}mm</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ number_format($layer->width, 0) }}mm</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ number_format($layer->angle, 0) }}°</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('suppliers.layups.layers.edit', [$layer->layup->supplier, $layer->layup, $layer]) }}?from=index"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            Edit
                                        </a>
                                        <div class="relative" x-data="{ open: false }">
                                            <button @click="open = !open" @click.outside="open = false" type="button"
                                                class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-1">
                                                Export
                                                <x-heroicon-o-chevron-down class="w-3 h-3 text-gray-400" />
                                            </button>
                                            <div x-show="open" x-transition:enter="transition ease-out duration-150"
                                                x-transition:enter-start="opacity-0 scale-95"
                                                x-transition:enter-end="opacity-100 scale-100"
                                                x-transition:leave="transition ease-in duration-100"
                                                x-transition:leave-start="opacity-100 scale-100"
                                                x-transition:leave-end="opacity-0 scale-95"
                                                class="absolute right-0 top-full mt-1 w-40 bg-white border border-gray-200 rounded-xl shadow-lg p-2 z-30"
                                                style="display: none;">
                                                <p
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1">
                                                    Format</p>
                                                <a href="{{ route('layers.export.single', [$layer, 'format' => 'json']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-blue-600">{ }</span> JSON
                                                </a>
                                                <a href="{{ route('layers.export.single', [$layer, 'format' => 'csv']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-green-600">CSV</span> CSV
                                                </a>
                                                <a href="{{ route('layers.export.single', [$layer, 'format' => 'xlsx']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-emerald-600">XLS</span> Excel
                                                </a>
                                            </div>
                                        </div>
                                        <button type="button"
                                            @click="$dispatch('delete-layer', { action: '{{ route('suppliers.layups.layers.destroy', [$layer->layup->supplier, $layer->layup, $layer]) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center text-sm text-gray-400">No layers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($layers->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $layers->firstItem() }}–{{ $layers->lastItem() }} of {{ $layers->total() }} results
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($layers->onFirstPage())
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </span>
                        @else
                            <a href="{{ $layers->previousPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </a>
                        @endif
                        @if ($layers->hasMorePages())
                            <a href="{{ $layers->nextPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-right class="w-4 h-4" />
                            </a>
                        @else
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-right class="w-4 h-4" />
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    @include('partials.import-modal', [
        'title' => 'Import Layers',
        'importRoute' => 'layers.import',
        'templateRoutePrefix' => 'layers.import.template',
        'showSupplierDropdown' => true,
        'showLayupDropdown' => true,
        'strategies' => [
            'resolve' => 'Resolve Manually (review conflicts)',
            'skip' => 'Add New Only (skip conflicting orders)',
            'overwrite' => 'Overwrite Conflicts',
        ],
        'strategyDescriptions' => [
            'resolve' =>
                'You will review each conflict side-by-side and decide to keep existing or accept incoming data.',
            'skip' => 'Only new layer orders will be added. Existing orders are left untouched.',
            'overwrite' => 'Existing layers with the same order will have their values permanently replaced.',
        ],
        'allSuppliers' => $allSuppliers,
        'allLayups' => $allLayups,
    ])

    @if (false)
        {{-- Old inline import modal — kept for reference --}}
        <div x-data="{
            open: false,
            file: null,
            fileName: null,
            dragging: false,
            supplierId: '',
            layupId: '',
            strategy: 'resolve',
            layups: {{ Js::from($allLayups) }},
            hasLayupInFile: false,
            hasSupplierInFile: false,
            get filteredLayups() {
                if (this.hasLayupInFile) return [];
                if (!this.supplierId) return this.layups;
                return this.layups.filter(l => String(l.supplier_id) === String(this.supplierId));
            },
            get showOverrideWarning() {
                return (this.hasLayupInFile || this.hasSupplierInFile) && this.layupId !== '';
            },
            get canSubmit() {
                return this.fileName && (this.layupId || this.hasLayupInFile);
            },
            handleFile(f) {
                this.file = f;
                this.fileName = f.name;
                this.hasLayupInFile = false;
                this.hasSupplierInFile = false;
        
                const ext = f.name.split('.').pop().toLowerCase();
                if (ext === 'json') {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        try {
                            const data = JSON.parse(e.target.result);
                            const arr = Array.isArray(data) ? data : [data];
                            if (arr.length > 0) {
                                this.hasLayupInFile = 'layup_name' in arr[0];
                                this.hasSupplierInFile = 'supplier_name' in arr[0];
                            }
                        } catch {}
                    };
                    reader.readAsText(f);
                } else if (ext === 'csv') {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const headers = (e.target.result.split('\n')[0] || '').split(',').map(h => h.trim().toLowerCase().replace(/\x22/g, ''));
                        this.hasLayupInFile = headers.includes('layup_name');
                        this.hasSupplierInFile = headers.includes('supplier_name');
                    };
                    reader.readAsText(f);
                }
            }
        }" x-on:open-import-modal.window="open = true" x-show="open"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150 pointer-events-none"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">
            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="open = false"></div>
            <div x-show="open" x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Import Layers</h3>
                        <p class="text-sm text-gray-400 mt-0.5">JSON, CSV, or Excel — up to 10MB</p>
                    </div>
                    <button @click="open = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>

                <form action="{{ route('layers.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="px-6 py-5 space-y-4">
                        <div class="relative border-2 border-dashed rounded-xl p-7 text-center transition-colors cursor-pointer"
                            :class="dragging ? 'border-green-500 bg-green-50' :
                                'border-gray-200 hover:border-gray-300 bg-gray-50'"
                            @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                            @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
                            @click="$refs.layerFileInput.click()">
                            <input type="file" name="file" accept=".json,.csv,.xlsx,.xls" class="hidden"
                                x-ref="layerFileInput" @change="handleFile($event.target.files[0])">
                            <template x-if="!fileName">
                                <div>
                                    <x-heroicon-o-arrow-up-tray class="w-8 h-8 text-gray-300 mx-auto mb-3" />
                                    <p class="text-base font-medium text-gray-600">
                                        <span class="text-green-700">Click to upload</span> or drag and drop
                                    </p>
                                    <p class="text-sm text-gray-400 mt-1">JSON, CSV, or Excel (.xlsx)</p>
                                </div>
                            </template>
                            <template x-if="fileName">
                                <div>
                                    <x-heroicon-o-document-check class="w-8 h-8 text-green-600 mx-auto mb-2" />
                                    <p class="text-base font-medium text-gray-800" x-text="fileName"></p>
                                    <p class="text-sm text-green-600 mt-1">File ready to import</p>
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center gap-2 text-sm text-gray-400">
                            <x-heroicon-o-arrow-down-tray class="w-4 h-4 shrink-0" />
                            <span>Download template:</span>
                            <a href="{{ route('layers.import.template', 'json') }}"
                                class="text-green-700 hover:underline font-medium">JSON</a>
                            <span>·</span>
                            <a href="{{ route('layers.import.template', 'csv') }}"
                                class="text-green-700 hover:underline font-medium">CSV</a>
                            <span>·</span>
                            <a href="{{ route('layers.import.template', 'xlsx') }}"
                                class="text-green-700 hover:underline font-medium">Excel</a>
                        </div>
                        <div
                            class="flex items-start gap-2 text-sm bg-amber-50 border border-amber-200 text-amber-700 px-3 py-2.5 rounded-lg">
                            <x-heroicon-o-information-circle class="w-4 h-4 shrink-0 mt-0.5" />
                            <span>For Excel import, use <span class="font-semibold">Single Table</span> format only.
                                Multi-Sheet Excel exports are not supported for import.</span>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Target Supplier
                                <template x-if="!hasSupplierInFile"><span class="text-red-500">*</span></template>
                                <template x-if="hasSupplierInFile"><span
                                        class="text-xs font-normal text-green-600 ml-1">(from
                                        file)</span></template>
                            </label>
                            <div class="relative">
                                <select x-model="supplierId" @change="layupId = ''"
                                    :required="!hasSupplierInFile && !hasLayupInFile"
                                    :disabled="hasSupplierInFile || hasLayupInFile"
                                    :class="(hasSupplierInFile || hasLayupInFile) ?
                                    'bg-gray-100 text-gray-400 cursor-not-allowed' :
                                    'bg-white text-gray-700'"
                                    class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                                    <option value="">-- Select Supplier --</option>
                                    @foreach ($allSuppliers as $sup)
                                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                                <x-heroicon-o-chevron-down
                                    class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">
                                Target Layup
                                <template x-if="!hasLayupInFile"><span class="text-red-500">*</span></template>
                                <template x-if="hasLayupInFile"><span
                                        class="text-xs font-normal text-green-600 ml-1">(from
                                        file)</span></template>
                            </label>
                            <div class="relative">
                                <select name="layup_id" x-model="layupId" :required="!hasLayupInFile"
                                    :disabled="hasLayupInFile"
                                    :class="hasLayupInFile ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : (!supplierId && !
                                        hasSupplierInFile ? 'bg-gray-50 text-gray-400 cursor-not-allowed' :
                                        'bg-white text-gray-700')"
                                    class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                                    <option value=""
                                        x-text="hasLayupInFile ? 'Auto-detected from file' : (!supplierId && !hasSupplierInFile ? '-- Select a supplier first --' : '-- Select Layup --')">
                                    </option>
                                    <template x-for="layup in filteredLayups" :key="layup.id">
                                        <option :value="layup.id" x-text="layup.name"></option>
                                    </template>
                                </select>
                                <x-heroicon-o-chevron-down
                                    class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                            <p class="text-xs mt-1.5" :class="hasLayupInFile ? 'text-green-600' : 'text-gray-400'">
                                <template x-if="hasLayupInFile">
                                    <span>Layup and supplier will be auto-detected from the file.</span>
                                </template>
                                <template x-if="!hasLayupInFile">
                                    <span>Layers will be imported into this layup.</span>
                                </template>
                            </p>
                            <div x-show="showOverrideWarning" x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="mt-2 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-700">
                                <x-heroicon-o-exclamation-triangle class="w-4 h-4 shrink-0 mt-0.5 text-amber-500" />
                                <span>This file already contains layup/supplier info. Selecting a layup above will
                                    <strong>override</strong> the file's info — all layers will be imported into the
                                    selected
                                    layup instead.</span>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-sm font-medium text-gray-700">Conflict Strategy</label>
                                <template x-if="strategy === 'overwrite'">
                                    <span
                                        class="text-xs font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">Destructive</span>
                                </template>
                            </div>
                            <div class="relative">
                                <select name="conflict_strategy" x-model="strategy"
                                    class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                                    <option value="resolve">Resolve Manually (review conflicts)</option>
                                    <option value="skip">Add New Only (skip conflicting orders)</option>
                                    <option value="overwrite">Overwrite Conflicts</option>
                                </select>
                                <x-heroicon-o-chevron-down
                                    class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                            <p class="text-sm mt-1.5"
                                :class="strategy === 'overwrite' ? 'text-red-500' : (strategy === 'resolve' ?
                                    'text-blue-600' :
                                    'text-gray-400')">
                                <template x-if="strategy === 'resolve'">
                                    <span>You will review each conflict side-by-side and decide to keep existing or accept
                                        incoming data.</span>
                                </template>
                                <template x-if="strategy === 'skip'">
                                    <span>Only new layer orders will be added. Existing orders are left untouched.</span>
                                </template>
                                <template x-if="strategy === 'overwrite'">
                                    <span>Existing layers with the same order will have their values permanently
                                        replaced.</span>
                                </template>
                            </p>
                        </div>

                    </div>
                    <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                        <button type="button" @click="open = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                            Cancel
                        </button>
                        <button type="submit" :disabled="!canSubmit"
                            class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white rounded-lg transition-colors"
                            :class="canSubmit ? 'bg-green-800 hover:bg-green-900' : 'bg-gray-300 cursor-not-allowed'">
                            <x-heroicon-o-document-arrow-up class="w-4 h-4" />
                            Confirm Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    {{-- End old inline import modal --}}

    <div x-data="{ open: false, action: '' }" x-on:delete-layer.window="open = true; action = $event.detail.action" x-show="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150 pointer-events-none"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="open = false"></div>
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative bg-white rounded-2xl shadow-xl p-6 w-full max-w-sm">
            <div class="w-12 h-12 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <x-heroicon-o-trash class="w-6 h-6 text-red-600" />
            </div>
            <h3 class="text-base font-semibold text-gray-900 text-center">Delete Layer?</h3>
            <p class="text-sm text-gray-500 text-center mt-1">This action cannot be undone.</p>
            <div class="flex gap-3 mt-6">
                <button @click="open = false"
                    class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <form :action="action" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_back" value="index">
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    @include('partials.conflict-resolution-modal', [
        'resolveRoute' => 'layers.import.resolve',
        'cancelRoute' => 'layers.import.resolve',
    ])

    @if (session('show_xlsx_layup_override'))
        <div x-data="{ open: true }" x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>
            <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center gap-3">
                    <div class="flex-shrink-0 w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center">
                        <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-amber-600" />
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Layup Conflict in Excel File</h3>
                        <p class="text-sm text-gray-400 mt-0.5">The file has different layup info than your selection</p>
                    </div>
                </div>
                <div class="px-6 py-5 space-y-4">
                    <p class="text-sm text-gray-600">
                        Your Excel file contains layers belonging to:
                        <strong class="text-gray-900">{{ session('xlsx_file_layup_info') }}</strong>
                    </p>
                    <p class="text-sm text-gray-600">
                        You selected: <strong class="text-gray-900">{{ session('xlsx_selected_layup') }}</strong>
                    </p>
                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                        Proceeding will <strong>override</strong> the file's layup info — all layers will be imported into
                        <strong>{{ session('xlsx_selected_layup') }}</strong>.
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                    <form action="{{ route('layers.import.confirm-layup') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                    </form>
                    <form action="{{ route('layers.import.confirm-layup') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="action" value="proceed">
                        <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-white bg-amber-600 hover:bg-amber-700 rounded-lg transition-colors">
                            Override & Import
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection
