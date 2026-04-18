{{--
    Shared Import Modal Partial

    Variables:
    - $title                 : string     — modal header title
    - $importRoute           : string     — form POST route name
    - $templateRoutePrefix   : string     — route prefix for template downloads (e.g. 'suppliers.import.template')
    - $event                 : string     — Alpine event to open modal (default: 'open-import-modal')
    - $showSupplierDropdown  : bool       — show Target Supplier dropdown (layup & layer)
    - $showLayupDropdown     : bool       — show Target Layup dropdown (layer only)
    - $showDryRun            : bool       — show Dry Run checkbox (supplier only)
    - $showRecommendedBadge  : bool       — show "Recommended" badge for resolve strategy
    - $strategies            : array      — [value => label] for conflict strategy select
    - $strategyDescriptions  : array      — [value => description] for strategy hint text
    - $allSuppliers          : Collection — for supplier dropdown
    - $allLayups             : Collection — for layup dropdown (layer modal)
--}}

@php
    $event                = $event                ?? 'open-import-modal';
    $showSupplierDropdown = $showSupplierDropdown ?? false;
    $showLayupDropdown    = $showLayupDropdown    ?? false;
    $showDryRun           = $showDryRun           ?? false;
    $showRecommendedBadge = $showRecommendedBadge ?? false;
    $strategies           = $strategies           ?? [];
    $strategyDescriptions = $strategyDescriptions ?? [];
    $allSuppliers         = $allSuppliers         ?? collect();
    $allLayups            = $allLayups            ?? collect();

    // --- Build Alpine x-data string ---
    $alpineBase = "
        open: false,
        file: null,
        fileName: null,
        dragging: false,
        strategy: 'resolve',
    ";

    if ($showDryRun) {
        $alpineBase .= "dryRun: false,\n";
    }

    if ($showLayupDropdown) {
        $allLayupsJson = Js::from($allLayups);
        $alpineBase .= "
        supplierId: '',
        layupId: '',
        hasLayupInFile: false,
        hasSupplierInFile: false,
        layups: {$allLayupsJson},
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
        ";
    } elseif ($showSupplierDropdown) {
        $alpineBase .= "
        hasSupplierInFile: false,
        selectedSupplier: '',
        get showSupplierOverrideWarning() {
            return this.hasSupplierInFile && this.selectedSupplier !== '';
        },
        handleFile(f) {
            this.file = f;
            this.fileName = f.name;
            this.hasSupplierInFile = false;
            const ext = f.name.split('.').pop().toLowerCase();
            if (ext === 'json') {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const data = JSON.parse(e.target.result);
                        const arr = Array.isArray(data) ? data : [data];
                        this.hasSupplierInFile = arr.length > 0 && 'supplier_name' in arr[0];
                    } catch { this.hasSupplierInFile = false; }
                };
                reader.readAsText(f);
            } else if (ext === 'csv') {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const firstLine = (e.target.result.split('\n')[0] || '');
                    const headers = firstLine.split(',').map(h => h.trim().toLowerCase().replace(/\x22/g, ''));
                    this.hasSupplierInFile = headers.includes('supplier_name');
                };
                reader.readAsText(f);
            }
        }
        ";
    } else {
        $alpineBase .= "
        handleFile(f) {
            this.file = f;
            this.fileName = f.name;
        }
        ";
    }

    $submitDisabled = $showLayupDropdown ? '!canSubmit' : '!fileName';
@endphp

<div x-data="{ {!! $alpineBase !!} }" x-on:{{ $event }}.window="open = true" x-show="open"
    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150 pointer-events-none"
    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="open = false"></div>

    <div x-show="open" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95" class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">

        {{-- Header --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
                <p class="text-sm text-gray-400 mt-0.5">JSON, CSV, or Excel — up to 10MB</p>
            </div>
            <button @click="open = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                <x-heroicon-o-x-mark class="w-5 h-5" />
            </button>
        </div>

        <form action="{{ route($importRoute) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="px-6 py-5 space-y-5">

                {{-- File Upload Zone --}}
                <div class="relative border-2 border-dashed rounded-xl p-8 text-center transition-colors cursor-pointer"
                    :class="dragging ? 'border-green-500 bg-green-50' : 'border-gray-200 hover:border-gray-300 bg-gray-50'"
                    @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                    @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
                    @click="$refs.importFileInput.click()">
                    <input type="file" name="file" accept=".json,.csv,.xlsx,.xls" class="hidden"
                        x-ref="importFileInput" @change="handleFile($event.target.files[0])">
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

                {{-- Template Download Links --}}
                <div class="flex items-center gap-2 text-sm text-gray-400">
                    <x-heroicon-o-arrow-down-tray class="w-4 h-4 shrink-0" />
                    <span>Download template:</span>
                    <a href="{{ route($templateRoutePrefix, 'json') }}" class="text-green-700 hover:underline font-medium">JSON</a>
                    <span>·</span>
                    <a href="{{ route($templateRoutePrefix, 'csv') }}" class="text-green-700 hover:underline font-medium">CSV</a>
                    <span>·</span>
                    <a href="{{ route($templateRoutePrefix, 'xlsx') }}" class="text-green-700 hover:underline font-medium">Excel</a>
                </div>

                {{-- Excel Warning --}}
                <div class="flex items-start gap-2 text-sm bg-amber-50 border border-amber-200 text-amber-700 px-3 py-2.5 rounded-lg">
                    <x-heroicon-o-information-circle class="w-4 h-4 shrink-0 mt-0.5" />
                    <span>For Excel import, use <span class="font-semibold">Single Table</span> format only.
                        Multi-Sheet Excel exports are not supported for import.</span>
                </div>

                {{-- Supplier Dropdown (layup & layer) --}}
                @if ($showSupplierDropdown)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Target Supplier
                            <template x-if="!hasSupplierInFile"><span class="text-red-500">*</span></template>
                            <template x-if="hasSupplierInFile">
                                <span class="text-xs font-normal text-green-600 ml-1">(from file)</span>
                            </template>
                        </label>
                        <div class="relative">
                            @if ($showLayupDropdown)
                                {{-- Layer: supplierId (no name attr, used to filter layup dropdown) --}}
                                <select x-model="supplierId" @change="layupId = ''"
                                    :required="!hasSupplierInFile && !hasLayupInFile"
                                    :disabled="hasSupplierInFile || hasLayupInFile"
                                    :class="(hasSupplierInFile || hasLayupInFile) ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700'"
                                    class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                            @else
                                {{-- Layup: supplier_id submitted in form --}}
                                <select name="supplier_id" x-model="selectedSupplier"
                                    :required="!hasSupplierInFile"
                                    :disabled="hasSupplierInFile"
                                    :class="hasSupplierInFile ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700'"
                                    class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                            @endif
                                <option value="">-- Select Supplier --</option>
                                @foreach ($allSuppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                @endforeach
                            </select>
                            <x-heroicon-o-chevron-down
                                class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        </div>
                        @if (!$showLayupDropdown)
                            <p class="text-xs mt-1.5" :class="hasSupplierInFile ? 'text-green-600' : 'text-gray-400'">
                                <template x-if="hasSupplierInFile">
                                    <span>Supplier will be read from each row in the file — multi-supplier import supported.</span>
                                </template>
                                <template x-if="!hasSupplierInFile">
                                    <span>All layups in the file will be imported under this selected supplier.</span>
                                </template>
                            </p>
                            <div x-show="showSupplierOverrideWarning"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="mt-2 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-700">
                                <x-heroicon-o-exclamation-triangle class="w-4 h-4 shrink-0 mt-0.5 text-amber-500" />
                                <span>This file already contains <strong>supplier_name</strong> per row. Selecting a supplier
                                    above will <strong>override</strong> the file's supplier info — all layups will be
                                    imported under the selected supplier instead.</span>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Layup Dropdown (layer only) --}}
                @if ($showLayupDropdown)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Target Layup
                            <template x-if="!hasLayupInFile"><span class="text-red-500">*</span></template>
                            <template x-if="hasLayupInFile">
                                <span class="text-xs font-normal text-green-600 ml-1">(from file)</span>
                            </template>
                        </label>
                        <div class="relative">
                            <select name="layup_id" x-model="layupId"
                                :required="!hasLayupInFile"
                                :disabled="hasLayupInFile"
                                :class="hasLayupInFile ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : (!supplierId && !hasSupplierInFile ? 'bg-gray-50 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700')"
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
                        <div x-show="showOverrideWarning"
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="mt-2 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-700">
                            <x-heroicon-o-exclamation-triangle class="w-4 h-4 shrink-0 mt-0.5 text-amber-500" />
                            <span>This file already contains layup/supplier info. Selecting a layup above will
                                <strong>override</strong> the file's info — all layers will be imported into the
                                selected layup instead.</span>
                        </div>
                    </div>
                @endif

                {{-- Conflict Resolution Strategy --}}
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-medium text-gray-700">Conflict Resolution Strategy</label>
                        @if ($showRecommendedBadge)
                            <template x-if="strategy === 'resolve'">
                                <span class="text-xs font-semibold text-green-700 bg-green-50 border border-green-200 px-2 py-0.5 rounded-full">Recommended</span>
                            </template>
                        @endif
                        <template x-if="strategy === 'overwrite'">
                            <span class="text-xs font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">Destructive</span>
                        </template>
                    </div>
                    <div class="relative">
                        <select name="conflict_strategy" x-model="strategy"
                            class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                            @foreach ($strategies as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-heroicon-o-chevron-down
                            class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    </div>
                    <p class="text-sm mt-1.5" :class="strategy === 'overwrite' ? 'text-red-500' : (strategy === 'resolve' ? 'text-blue-600' : 'text-gray-400')">
                        @foreach ($strategyDescriptions as $value => $desc)
                            <template x-if="strategy === '{{ $value }}'">
                                <span>{{ $desc }}</span>
                            </template>
                        @endforeach
                    </p>
                </div>

                {{-- Dry Run (supplier only) --}}
                @if ($showDryRun)
                    <label class="flex items-start gap-3 cursor-pointer group">
                        <div class="mt-0.5">
                            <input type="checkbox" name="dry_run" value="1" x-model="dryRun"
                                class="w-4 h-4 rounded border-gray-300 text-green-700 focus:ring-green-700">
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-700 group-hover:text-gray-900 transition-colors">
                                Run as Dry Run
                            </p>
                            <p class="text-sm text-gray-400 mt-0.5">Simulate the import process without saving changes to
                                the database.</p>
                        </div>
                        <x-heroicon-o-beaker class="w-4 h-4 text-gray-300 shrink-0 ml-auto mt-0.5" />
                    </label>
                @endif

            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                <button type="button" @click="open = false"
                    class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <button type="submit" :disabled="{{ $submitDisabled }}"
                    class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white rounded-lg transition-colors"
                    :class="{{ $submitDisabled }} ? 'bg-gray-300 cursor-not-allowed' : 'bg-green-800 hover:bg-green-900'">
                    <x-heroicon-o-document-arrow-up class="w-4 h-4" />
                    @if ($showDryRun)
                        <span x-text="dryRun ? 'Run Dry Run' : 'Confirm Import'"></span>
                    @else
                        Confirm Import
                    @endif
                </button>
            </div>
        </form>
    </div>
</div>