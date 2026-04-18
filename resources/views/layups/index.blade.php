@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <x-page.header :href="route('layups.create')">
            <x-slot:title>{{ __('Layups') }}</x-slot:title>
            <x-slot:subtitle>{{ __('All CLT layup configurations across suppliers.') }}</x-slot:subtitle>
            <x-slot:button>{{ __('Add Layup') }}</x-slot:button>
        </x-page.header>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <x-page.search-form :action="route('layups.index')" placeholder="Search by layup name..." />
                <x-page.search-form :action="route('layups.index')" param="supplier" placeholder="Search by supplier..." />

                {{-- <form method="GET" action="{{ route('layups.index') }}" class="w-full sm:w-56">
                    <div class="relative">
                        <x-heroicon-o-magnifying-glass
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Search by layup name..."
                            class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                        @foreach (request()->except('search', 'page') as $key => $val)
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endforeach
                    </div>
                </form>
                <form method="GET" action="{{ route('layups.index') }}" class="w-full sm:w-56">
                    <div class="relative">
                        <x-heroicon-o-building-office-2
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <input type="text" name="supplier" value="{{ request('supplier') }}"
                            placeholder="Search by supplier..."
                            class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                        @foreach (request()->except('supplier', 'page') as $key => $val)
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endforeach
                    </div>
                </form> --}}

            </div>

            <div class="flex items-center gap-2 shrink-0">
                @php $hasFilter = request()->hasAny(['sort', 'species', 'status']); @endphp
                <x-page.dropdown :active="$hasFilter" width="w-56">
                    <x-heroicon-o-funnel class="w-4 h-4" />
                    Filter
                    @if ($hasFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span>
                    @endif

                    <x-slot name="panel">
                        <x-page.filter-section label="Ply Count" :divider="false">
                            <a href="{{ route('layups.index', array_merge(request()->query(), ['sort' => 'layers_asc', 'page' => 1])) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                    {{ request('sort') === 'layers_asc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                <x-heroicon-o-arrow-up class="w-4 h-4" /> Ascending
                            </a>
                            <a href="{{ route('layups.index', array_merge(request()->query(), ['sort' => 'layers_desc', 'page' => 1])) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                    {{ request('sort') === 'layers_desc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                <x-heroicon-o-arrow-down class="w-4 h-4" /> Descending
                            </a>
                        </x-page.filter-section>

                        <x-page.filter-section label="Status">
                            @foreach (['active' => 'Active', 'draft' => 'Draft', 'archived' => 'Archived'] as $val => $label)
                                <a href="{{ route('layups.index', array_merge(request()->query(), ['status' => $val, 'page' => 1])) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                        {{ request('status') === $val ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </x-page.filter-section>

                        @if ($allSpecies->isNotEmpty())
                            <x-page.filter-section label="Species">
                                @foreach ($allSpecies as $species)
                                    <a href="{{ route('layups.index', array_merge(request()->query(), ['species' => $species, 'page' => 1])) }}"
                                        class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                            {{ request('species') === $species ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                        {{ $species }}
                                    </a>
                                @endforeach
                            </x-page.filter-section>
                        @endif

                        @if ($hasFilter)
                            <x-page.filter-section>
                                <a href="{{ route('layups.index', array_filter(request()->query(), fn($k) => !in_array($k, ['sort', 'species', 'status']), ARRAY_FILTER_USE_KEY)) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-xs text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" /> Clear filters
                                </a>
                            </x-page.filter-section>
                        @endif
                    </x-slot>
                </x-page.dropdown>

                <x-ui.import-button />
                <x-page.export-menu route="layups.export" />
            </div>
        </div>
        @if (session('dry_run_result'))
            @php $preview = session('dry_run_result'); @endphp
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 10000)"
                x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-5">
                <div class="flex items-start gap-3">
                    <x-heroicon-o-beaker class="w-5 h-5 text-blue-600 mt-0.5 shrink-0" />
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-blue-800 mb-1">Dry Run Complete — No data was written</p>
                        @if ($preview['blocked'])
                            <p class="text-sm text-blue-700">
                                Import would be <strong>blocked</strong>: duplicate <code>layer_order</code> values detected
                                within the file.
                                Please fix the file and try again.
                            </p>
                        @else
                            <p class="text-sm text-blue-700 mb-3">Here is what would happen if you run this import:</p>
                            <div class="flex flex-wrap gap-3">
                                @if ($preview['created'] > 0)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-green-100 text-green-800 text-xs font-medium">
                                        <x-heroicon-o-plus-circle class="w-3.5 h-3.5" />
                                        {{ $preview['created'] }} created
                                    </span>
                                @endif
                                @if ($preview['updated'] > 0)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-yellow-100 text-yellow-800 text-xs font-medium">
                                        <x-heroicon-o-arrow-path class="w-3.5 h-3.5" />
                                        {{ $preview['updated'] }} overwritten
                                    </span>
                                @endif
                                @if ($preview['duplicated'] > 0)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-purple-100 text-purple-800 text-xs font-medium">
                                        <x-heroicon-o-document-duplicate class="w-3.5 h-3.5" />
                                        {{ $preview['duplicated'] }} duplicated
                                    </span>
                                @endif
                                @if ($preview['skipped'] > 0)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-100 text-gray-600 text-xs font-medium">
                                        <x-heroicon-o-minus-circle class="w-3.5 h-3.5" />
                                        {{ $preview['skipped'] }} skipped (identical)
                                    </span>
                                @endif
                                @if ($preview['rejected'] > 0)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-100 text-red-700 text-xs font-medium">
                                        <x-heroicon-o-x-circle class="w-3.5 h-3.5" />
                                        {{ $preview['rejected'] }} rejected (existing supplier, no layups in file)
                                    </span>
                                @endif
                                @if (
                                    $preview['created'] === 0 &&
                                        $preview['updated'] === 0 &&
                                        $preview['duplicated'] === 0 &&
                                        $preview['rejected'] === 0)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-100 text-gray-600 text-xs font-medium">
                                        <x-heroicon-o-check-circle class="w-3.5 h-3.5" />
                                        All data identical — nothing to import
                                    </span>
                                @endif
                            </div>
                            @if (collect($preview['conflicts'])->where('type', 'layer_order')->isNotEmpty())
                                <p class="text-xs text-blue-600 mt-2">
                                    {{ collect($preview['conflicts'])->where('type', 'layer_order')->count() }} layer
                                    conflict(s) detected — strategy will apply during actual import.
                                </p>
                            @endif
                        @endif
                    </div>
                    <button @click="show = false" type="button"
                        class="shrink-0 -mt-0.5 -mr-1 p-1 rounded-md text-blue-400 hover:text-blue-600 hover:bg-blue-100 transition-colors">
                        <x-heroicon-o-x-mark class="w-4 h-4" />
                    </button>
                </div>
            </div>
        @endif

        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                ID</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Name</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Supplier</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Thickness</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Ply Count</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Species</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Status</th>
                            <th class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($layups as $layup)
                            @php
                                $statusConfig = match ($layup->status) {
                                    'active' => [
                                        'dot' => 'bg-green-500',
                                        'text' => 'text-green-700',
                                        'bg' => 'bg-green-50',
                                        'label' => 'Active',
                                    ],
                                    'draft' => [
                                        'dot' => 'bg-yellow-500',
                                        'text' => 'text-yellow-700',
                                        'bg' => 'bg-yellow-50',
                                        'label' => 'Draft',
                                    ],
                                    'archived' => [
                                        'dot' => 'bg-gray-400',
                                        'text' => 'text-gray-600',
                                        'bg' => 'bg-gray-100',
                                        'label' => 'Archived',
                                    ],
                                    default => [
                                        'dot' => 'bg-gray-400',
                                        'text' => 'text-gray-600',
                                        'bg' => 'bg-gray-100',
                                        'label' => ucfirst($layup->status),
                                    ],
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors" x-data>
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm font-mono text-gray-500">L-{{ str_pad($layup->id, 3, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-gray-900">{{ $layup->name }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('suppliers.show', $layup->supplier) }}"
                                        class="text-sm text-gray-600 hover:text-green-700 transition-colors">
                                        {{ $layup->supplier->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">
                                        {{ $layup->layers_sum_thickness ? number_format($layup->layers_sum_thickness, 0) . 'mm' : '—' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 text-xs font-semibold text-gray-700">
                                        {{ $layup->layers_count }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ $layup->species ?? '—' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                                        {{ $statusConfig['label'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('suppliers.layups.show', [$layup->supplier, $layup]) }}"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ route('suppliers.layups.edit', [$layup->supplier, $layup]) }}?from=index"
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
                                                <a href="{{ route('layups.export.single', [$layup, 'format' => 'json']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-blue-600">{ }</span> JSON
                                                </a>
                                                <a href="{{ route('layups.export.single', [$layup, 'format' => 'csv']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-green-600">CSV</span> CSV
                                                </a>
                                                <p
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1 mt-1">
                                                    Excel</p>
                                                <a href="{{ route('layups.export.single', [$layup, 'format' => 'xlsx']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-emerald-600">XLS</span> Multi-Sheet
                                                </a>
                                                <a href="{{ route('layups.export.single', [$layup, 'format' => 'xlsx_flat']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-emerald-600">XLS</span> Single Table
                                                </a>
                                            </div>
                                        </div>
                                        <button type="button"
                                            @click="$dispatch('delete-layup', { action: '{{ route('suppliers.layups.destroy', [$layup->supplier, $layup]) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center text-sm text-gray-400">No layups found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($layups->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $layups->firstItem() }}–{{ $layups->lastItem() }} of {{ $layups->total() }} results
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($layups->onFirstPage())
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </span>
                        @else
                            <a href="{{ $layups->previousPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </a>
                        @endif
                        @if ($layups->hasMorePages())
                            <a href="{{ $layups->nextPageUrl() }}"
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

    <div x-data="{ open: false, action: '' }" x-on:delete-layup.window="open = true; action = $event.detail.action" x-show="open"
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
            <h3 class="text-base font-semibold text-gray-900 text-center">Delete Layup?</h3>
            <p class="text-sm text-gray-500 text-center mt-1">This will also delete all associated layers. This action
                cannot be undone.</p>
            <div class="flex gap-3 mt-6">
                <button @click="open = false"
                    class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <form :action="action" method="POST" class="flex-1">
                    @csrf @method('DELETE')
                    <input type="hidden" name="redirect_back" value="layups_index">
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    @include('partials.import-modal', [
        'title' => 'Import Layups Data',
        'importRoute' => 'layups.import',
        'templateRoutePrefix' => 'layups.import.template',
        'showSupplierDropdown' => true,
        'showRecommendedBadge' => true,
        'strategies' => [
            'resolve' => 'Resolve Conflicts Manually',
            'duplicate' => 'Duplicate Layup (suffix "imported")',
            'overwrite' => 'Overwrite Existing',
        ],
        'strategyDescriptions' => [
            'resolve' =>
                'You will review each conflict side-by-side and decide to keep existing or accept incoming data.',
            'duplicate' =>
                'Conflicting layups will be duplicated with an "(imported)" suffix for manual cleanup later.',
            'overwrite' =>
                'Incoming data will permanently replace existing layups and layers. This cannot be undone.',
        ],
        'allSuppliers' => $allSuppliers,
    ])

    @if (false)
        {{-- Old inline import modal — kept for reference --}}
        <div x-data="{
            open: false,
            file: null,
            dragging: false,
            strategy: 'resolve',
            dryRun: false,
            fileName: null,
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
                        <h3 class="text-lg font-semibold text-gray-900">Import Layups Data</h3>
                        <p class="text-sm text-gray-400 mt-0.5">JSON, CSV, or Excel — up to 10MB</p>
                    </div>
                    <button @click="open = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <x-heroicon-o-x-mark class="w-5 h-5" />
                    </button>
                </div>

                <form action="{{ route('layups.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="px-6 py-5 space-y-5">
                        <div class="relative border-2 border-dashed rounded-xl p-8 text-center transition-colors cursor-pointer"
                            :class="dragging ? 'border-green-500 bg-green-50' :
                                'border-gray-200 hover:border-gray-300 bg-gray-50'"
                            @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                            @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
                            @click="$refs.fileInput.click()">

                            <input type="file" name="file" accept=".json,.csv,.xlsx,.xls" class="hidden"
                                x-ref="fileInput" @change="handleFile($event.target.files[0])">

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
                            <a href="{{ route('layups.import.template', 'json') }}"
                                class="text-green-700 hover:underline font-medium">JSON</a>
                            <span>·</span>
                            <a href="{{ route('layups.import.template', 'csv') }}"
                                class="text-green-700 hover:underline font-medium">CSV</a>
                            <span>·</span>
                            <a href="{{ route('layups.import.template', 'xlsx') }}"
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
                                <select name="supplier_id" x-model="selectedSupplier" :required="!hasSupplierInFile"
                                    :disabled="hasSupplierInFile"
                                    :class="hasSupplierInFile ? 'bg-gray-100 text-gray-400 cursor-not-allowed' :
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
                            <p class="text-xs mt-1.5" :class="hasSupplierInFile ? 'text-green-600' : 'text-gray-400'">
                                <template x-if="hasSupplierInFile">
                                    <span>Supplier will be read from each row in the file — multi-supplier import
                                        supported.</span>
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
                                <span>This file already contains <strong>supplier_name</strong> per row. Selecting a
                                    supplier
                                    above will <strong>override</strong> the file's supplier info — all layups will be
                                    imported
                                    under the selected supplier instead.</span>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="block text-sm font-medium text-gray-700">Conflict Resolution Strategy</label>
                                <template x-if="strategy === 'resolve'">
                                    <span
                                        class="text-xs font-semibold text-green-700 bg-green-50 border border-green-200 px-2 py-0.5 rounded-full">Recommended</span>
                                </template>
                                <template x-if="strategy === 'overwrite'">
                                    <span
                                        class="text-xs font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">Destructive</span>
                                </template>
                            </div>
                            <div class="relative">
                                <select name="conflict_strategy" x-model="strategy"
                                    class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                                    <option value="resolve">Resolve Conflicts Manually</option>
                                    <option value="duplicate">Duplicate Layup (suffix "imported")</option>
                                    <option value="overwrite">Overwrite Existing</option>
                                </select>
                                <x-heroicon-o-chevron-down
                                    class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                            <p class="text-sm mt-1.5"
                                :class="strategy === 'overwrite' ? 'text-red-500' : 'text-gray-400'">
                                <template x-if="strategy === 'resolve'">
                                    <span>You will review each conflict side-by-side and decide to keep existing or accept
                                        incoming data.</span>
                                </template>
                                <template x-if="strategy === 'duplicate'">
                                    <span>Conflicting layups will be duplicated with an "(imported)" suffix for manual
                                        cleanup
                                        later.</span>
                                </template>
                                <template x-if="strategy === 'overwrite'">
                                    <span>Incoming data will permanently replace existing layups and layers. This cannot be
                                        undone.</span>
                                </template>
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                        <button type="button" @click="open = false"
                            class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                            Cancel
                        </button>
                        <button type="submit" :disabled="!fileName"
                            class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white rounded-lg transition-colors"
                            :class="fileName ? 'bg-green-800 hover:bg-green-900' : 'bg-gray-300 cursor-not-allowed'">
                            <x-heroicon-o-document-arrow-up class="w-4 h-4" />
                            <span>Confirm Import</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
    {{-- End old inline import modal --}}

    <div x-data="{ open: {{ session('show_layer_conflict_modal') ? 'true' : 'false' }} }" x-show="open" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150 pointer-events-none" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 z-50 flex items-center justify-center p-4"
        @unless (session('show_layer_conflict_modal')) style="display: none;" @endunless>
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <div class="w-12 h-12 bg-amber-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-amber-500" />
            </div>
            @php
                $alreadyDuplicatedCount = session('already_duplicated_count', 0);
                $layerConflictCount = session('layer_conflict_count', 0);
                $duplicateInFileCount = session('duplicate_in_file_count', 0);
                $canImportAnyway = $alreadyDuplicatedCount === 0 && $duplicateInFileCount === 0;
                $allConflicts = collect(session('import_conflicts', []));
            @endphp
            <h3 class="text-lg font-semibold text-gray-900 text-center">
                @if ($duplicateInFileCount > 0)
                    Invalid File — Duplicate Layer Order
                @elseif ($alreadyDuplicatedCount > 0)
                    Cannot Duplicate — Already Imported
                @else
                    Layer Conflict Detected
                @endif
            </h3>
            @if ($duplicateInFileCount > 0)
                <p class="text-base text-gray-500 text-center mt-2">
                    <span class="font-semibold text-gray-700">{{ $duplicateInFileCount }} layup(s)</span> in the file
                    contain duplicate <code class="text-xs bg-gray-100 px-1 py-0.5 rounded">layer_order</code> values.
                    Please fix the file before importing.
                </p>
            @elseif ($alreadyDuplicatedCount > 0)
                <p class="text-base text-gray-500 text-center mt-2">
                    <span class="font-semibold text-gray-700">{{ $alreadyDuplicatedCount }} layup(s)</span> already have
                    an "(imported)" version. Duplicating again would create ambiguous data.
                </p>
            @else
                <p class="text-base text-gray-500 text-center mt-2">
                    <span class="font-semibold text-gray-700">{{ $layerConflictCount }} layer order conflict(s)</span>
                    found in the import file. Since layers have no name, they cannot be suffixed automatically.
                </p>
            @endif
            <div class="flex flex-col gap-2 mt-6">
                @if ($canImportAnyway)
                    <form action="{{ route('layups.import.execute') }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="proceed">
                        <button type="submit"
                            class="w-full px-4 py-2.5 text-sm font-medium text-white bg-green-800 hover:bg-green-900 rounded-lg transition-colors">
                            Import Anyway (with Duplicate)
                        </button>
                    </form>
                @endif
                <form action="{{ route('layups.import.execute') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                        Cancel Import
                    </button>
                </form>
            </div>
        </div>
    </div>
    @include('partials.conflict-resolution-modal', ['resolveRoute' => 'layups.import.resolve'])

    @if (session('show_xlsx_supplier_override'))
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
                        <h3 class="text-base font-semibold text-gray-900">Supplier Conflict in Excel File</h3>
                        <p class="text-sm text-gray-400 mt-0.5">The file has different supplier info than your selection
                        </p>
                    </div>
                </div>
                <div class="px-6 py-5 space-y-4">
                    <p class="text-sm text-gray-600">
                        Your Excel file contains layups belonging to:
                        <strong class="text-gray-900">{{ session('xlsx_file_suppliers') }}</strong>
                    </p>
                    <p class="text-sm text-gray-600">
                        You selected: <strong class="text-gray-900">{{ session('xlsx_selected_supplier') }}</strong>
                    </p>
                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                        Proceeding will <strong>override</strong> the file's supplier info — all layups will be imported
                        under <strong>{{ session('xlsx_selected_supplier') }}</strong> regardless of what the file says.
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3">
                    <form action="{{ route('layups.import.confirm-supplier') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit"
                            class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors">
                            Cancel
                        </button>
                    </form>
                    <form action="{{ route('layups.import.confirm-supplier') }}" method="POST" class="inline">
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
