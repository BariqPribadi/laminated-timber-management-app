@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <x-page.header :href="route('suppliers.create')">
            <x-slot:title>{{ __('Suppliers') }}</x-slot:title>
            <x-slot:subtitle>{{ __('Manage timber suppliers and material sourcing.') }}</x-slot:subtitle>
            <x-slot:button>{{ __('Add Supplier') }}</x-slot:button>
        </x-page.header>

        {{-- <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Suppliers</h1>
                <p class="text-sm text-gray-500 mt-1">Manage timber suppliers and material sourcing.</p>
            </div>
            <a href="{{ route('suppliers.create') }}"
                class="flex items-center justify-center gap-2 bg-green-800 hover:bg-green-900 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors shrink-0">
                <x-heroicon-o-plus class="w-4 h-4" />
                Add Supplier
            </a>
        </div> --}}

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <x-page.search-form :action="route('suppliers.index')" placeholder="Search suppliers by name..." class="sm:w-72" />

            <div class="flex items-center gap-2 shrink-0">
                <x-page.dropdown :active="request('sort')" width="w-52">
                    <x-heroicon-o-funnel class="w-4 h-4" />
                    Filter

                    @if (request('sort'))
                        <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span>
                    @endif

                    <x-slot name="panel">
                        <x-page.filter-section label="Total Layups" :divider="false">
                            <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_asc', 'page' => 1])) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_asc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                <x-heroicon-o-arrow-up class="w-4 h-4" />
                                Ascending
                            </a>
                            <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_desc', 'page' => 1])) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_desc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                <x-heroicon-o-arrow-down class="w-4 h-4" />
                                Descending
                            </a>
                        </x-page.filter-section>

                        {{-- <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">Total Layups</p>
                        <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_asc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_asc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-up class="w-4 h-4" />
                            Ascending
                        </a>
                        <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_desc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_desc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-down class="w-4 h-4" />
                            Descending
                        </a> --}}

                        @if (request('sort'))
                            <x-page.filter-section>
                                <a href="{{ route('suppliers.index', array_filter(request()->query(), fn($k) => $k !== 'sort', ARRAY_FILTER_USE_KEY)) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-xs text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                                    Clear filter
                                </a>
                            </x-page.filter-section>
                        @endif
                    </x-slot>
                </x-page.dropdown>

                {{-- <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="flex items-center gap-2 text-sm font-medium border px-4 py-2 rounded-lg transition-colors
                            {{ request('sort') ? 'border-green-700 text-green-700 bg-green-50' : 'border-gray-200 text-gray-600 bg-white hover:bg-gray-50' }}">
                        <x-heroicon-o-funnel class="w-4 h-4" />
                        Filter
                        @if (request('sort'))
                            <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span>
                        @endif
                    </button>
                    <div x-show="open" x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 top-full mt-2 w-52 bg-white border border-gray-200 rounded-xl shadow-lg p-3 z-20"
                        style="display: none;">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">Total Layups</p>
                        <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_asc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_asc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-up class="w-4 h-4" />
                            Ascending
                        </a>
                        <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_desc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_desc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-down class="w-4 h-4" />
                            Descending
                        </a>

                        @if (request('sort'))
                            <div class="border-t border-gray-100 mt-2 pt-2">
                                <a href="{{ route('suppliers.index', array_filter(request()->query(), fn($k) => $k !== 'sort', ARRAY_FILTER_USE_KEY)) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-xs text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                                    Clear filter
                                </a>
                            </div>
                        @endif
                    </div>
                </div> --}}

                <x-ui.import-button />

                {{-- <div x-data>
                    <button type="button" @click="$dispatch('open-import-modal')"
                        class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2 rounded-lg transition-colors">
                        <x-heroicon-o-arrow-up-tray class="w-4 h-4" />
                        Import
                    </button>
                </div> --}}

                <x-page.export-menu route="suppliers.export" />

                {{-- <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2 rounded-lg transition-colors">
                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                        Export
                        <x-heroicon-o-chevron-down class="w-3.5 h-3.5 text-gray-400" />
                    </button>

                    <div x-show="open" x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 top-full mt-2 w-44 bg-white border border-gray-200 rounded-xl shadow-lg p-2 z-20"
                        style="display: none;">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Format</p>
                        <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'json'])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span>
                            JSON
                        </a>
                        <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span>
                            CSV
                        </a>
                        <div class="border-t border-gray-100 mt-1 pt-1">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Excel</p>
                            <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                Multi-Sheet
                            </a>
                            <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'xlsx_flat'])) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                Single Table
                            </a>
                        </div>
                    </div>
                </div> --}}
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
                <table class="w-full min-w-[600px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th
                                class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5 w-1/2">
                                Name</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Total
                                Layups</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Created At</th>
                            <th class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($suppliers as $supplier)
                            @php
                                $words = explode(' ', trim($supplier->name));
                                $initials = collect($words)->take(2)->map(fn($w) => strtoupper($w[0]))->join('');
                                $palettes = [
                                    ['bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
                                    ['bg' => 'bg-teal-100', 'text' => 'text-teal-700'],
                                    ['bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
                                    ['bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
                                    ['bg' => 'bg-green-100', 'text' => 'text-green-700'],
                                ];
                                $palette = $palettes[$supplier->id % count($palettes)];
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors" x-data="{ exportOpen: false }">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold shrink-0 {{ $palette['bg'] }} {{ $palette['text'] }}">
                                            {{ $initials }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $supplier->name }}</div>
                                            <div class="text-xs text-gray-400">
                                                ID:
                                                SUP-{{ $supplier->created_at->format('Y') }}-{{ str_pad($supplier->id, 3, '0', STR_PAD_LEFT) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ $supplier->layups_count }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm text-gray-700">{{ $supplier->created_at->format('M d, Y') }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('suppliers.show', $supplier) }}"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ route('suppliers.edit', $supplier) }}?from=index"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            Edit
                                        </a>
                                        <div class="relative">
                                            <button @click="exportOpen = !exportOpen" @click.outside="exportOpen = false"
                                                type="button"
                                                class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-1">
                                                Export
                                                <x-heroicon-o-chevron-down class="w-3 h-3 text-gray-400" />
                                            </button>
                                            <div x-show="exportOpen" x-transition
                                                class="absolute right-0 top-full mt-1 w-48 bg-white border border-gray-200 rounded-xl shadow-lg z-30 py-1"
                                                style="display: none;">
                                                <p
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">
                                                    Format</p>
                                                <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'json']) }}"
                                                    class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                    <span class="w-5 text-center text-xs font-bold text-blue-600">{
                                                        }</span>
                                                    JSON
                                                </a>
                                                <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'csv']) }}"
                                                    class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                    <span
                                                        class="w-5 text-center text-xs font-bold text-green-600">CSV</span>
                                                    CSV
                                                </a>
                                                <div class="border-t border-gray-100 mt-1 pt-1">
                                                    <p
                                                        class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">
                                                        Excel</p>
                                                    <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'xlsx']) }}"
                                                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                        <span
                                                            class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                                        Multi-Sheet
                                                    </a>
                                                    <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'xlsx_flat']) }}"
                                                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                        <span
                                                            class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                                        Single Table
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button"
                                            @click="$dispatch('delete-supplier', { action: '{{ route('suppliers.destroy', $supplier) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-16 text-center text-sm text-gray-400">
                                    No suppliers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($suppliers->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $suppliers->firstItem() }} to {{ $suppliers->lastItem() }} of
                        {{ $suppliers->total() }} results
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($suppliers->onFirstPage())
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </span>
                        @else
                            <a href="{{ $suppliers->previousPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </a>
                        @endif

                        @if ($suppliers->hasMorePages())
                            <a href="{{ $suppliers->nextPageUrl() }}"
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

    <div x-data="{ open: false, action: '' }" x-on:delete-supplier.window="open = true; action = $event.detail.action" x-show="open"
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
            <h3 class="text-base font-semibold text-gray-900 text-center">Delete Supplier?</h3>
            <p class="text-sm text-gray-500 text-center mt-1">
                This will also delete all associated layups and layers. This action cannot be undone.
            </p>
            <div class="flex gap-3 mt-6">
                <button @click="open = false"
                    class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <form :action="action" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    @include('partials.import-modal', [
        'title'                => 'Import Supplier Data',
        'importRoute'          => 'suppliers.import',
        'templateRoutePrefix'  => 'suppliers.import.template',
        'showDryRun'           => true,
        'showRecommendedBadge' => true,
        'strategies'           => [
            'resolve'   => 'Resolve Conflicts Manually',
            'duplicate' => 'Duplicate Layup (suffix "imported")',
            'overwrite' => 'Overwrite Existing',
        ],
        'strategyDescriptions' => [
            'resolve'   => 'You will review each conflict side-by-side and decide to keep existing or accept incoming data.',
            'duplicate' => 'Conflicting layups will be duplicated with an "(imported)" suffix for manual cleanup later.',
            'overwrite' => 'Incoming data will permanently replace existing layups and layers. This cannot be undone.',
        ],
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
        handleFile(f) {
            this.file = f;
            this.fileName = f.name;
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
            x-transition:leave-end="opacity-0 scale-95" class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Import Supplier Data</h3>
                    <p class="text-sm text-gray-400 mt-0.5">JSON, CSV, or Excel — up to 10MB</p>
                </div>
                <button @click="open = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('suppliers.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="px-6 py-5 space-y-5">
                    <div class="relative border-2 border-dashed rounded-xl p-8 text-center transition-colors cursor-pointer"
                        :class="dragging ? 'border-green-500 bg-green-50' : 'border-gray-200 hover:border-gray-300 bg-gray-50'"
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
                        <a href="{{ route('suppliers.import.template', 'json') }}"
                            class="text-green-700 hover:underline font-medium">JSON</a>
                        <span>·</span>
                        <a href="{{ route('suppliers.import.template', 'csv') }}"
                            class="text-green-700 hover:underline font-medium">CSV</a>
                        <span>·</span>
                        <a href="{{ route('suppliers.import.template', 'xlsx') }}"
                            class="text-green-700 hover:underline font-medium">Excel</a>
                    </div>
                    <div
                        class="flex items-start gap-2 text-sm bg-amber-50 border border-amber-200 text-amber-700 px-3 py-2.5 rounded-lg">
                        <x-heroicon-o-information-circle class="w-4 h-4 shrink-0 mt-0.5" />
                        <span>For Excel import, use <span class="font-semibold">Single Table</span> format only.
                            Multi-Sheet Excel exports are not supported for import.</span>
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
                        <p class="text-sm mt-1.5" :class="strategy === 'overwrite' ? 'text-red-500' : 'text-gray-400'">
                            <template x-if="strategy === 'resolve'">
                                <span>You will review each conflict side-by-side and decide to keep existing or accept
                                    incoming data.</span>
                            </template>
                            <template x-if="strategy === 'duplicate'">
                                <span>Conflicting layups will be duplicated with an "(imported)" suffix for manual cleanup
                                    later.</span>
                            </template>
                            <template x-if="strategy === 'overwrite'">
                                <span>Incoming data will permanently replace existing layups and layers. This cannot be
                                    undone.</span>
                            </template>
                        </p>
                    </div>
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
                        <span x-text="dryRun ? 'Run Dry Run' : 'Confirm Import'"></span>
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
                $noLayupCount = session('no_layup_count', 0);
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
                    <span class="font-semibold text-gray-700">{{ $duplicateInFileCount }} layup(s)</span>
                    in the file contain duplicate <code class="text-xs bg-gray-100 px-1 py-0.5 rounded">layer_order</code>
                    values.
                    Layer order must be unique within each layup. Please fix the file before importing.
                </p>
                <div class="mt-4 bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-800">
                    <p class="font-semibold mb-1">Layups with duplicate layer_order in file:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-red-700">
                        @foreach ($allConflicts->where('type', 'duplicate_layer_order_in_file') as $c)
                            <li>
                                <span class="font-medium">{{ $c['layup'] }}</span>
                                <span class="opacity-60">({{ $c['supplier'] }})</span>
                                — order(s): {{ implode(', ', $c['duplicate_orders']) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @elseif ($alreadyDuplicatedCount > 0)
                <p class="text-base text-gray-500 text-center mt-2">
                    <span class="font-semibold text-gray-700">{{ $alreadyDuplicatedCount }} layup(s)</span>
                    already have an "(imported)" version. Duplicating again would create ambiguous data.
                    @if ($layerConflictCount > 0)
                        Additionally, <span class="font-semibold text-gray-700">{{ $layerConflictCount }} layer order
                            conflict(s)</span> were found.
                    @endif
                </p>
                <div class="mt-4 bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
                    <p class="font-semibold mb-1">Layups that cannot be auto-duplicated:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-amber-700">
                        @foreach ($allConflicts->where('type', 'layup_already_duplicated') as $c)
                            <li>{{ $c['layup'] }} <span class="opacity-60">(under {{ $c['supplier'] }})</span></li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="text-base text-gray-500 text-center mt-2">
                    <span class="font-semibold text-gray-700">{{ $layerConflictCount }} layer order conflict(s)</span>
                    found in the import file. Since layers have no name, they cannot be suffixed automatically.
                </p>
            @endif

            @if ($noLayupCount > 0)
                <div class="mt-3 bg-blue-50 border border-blue-200 rounded-xl p-3 text-sm text-blue-700">
                    <p class="font-semibold mb-1">{{ $noLayupCount }} supplier(s) will be skipped:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-blue-600">
                        @foreach ($allConflicts->where('type', 'supplier_no_layup') as $c)
                            <li>{{ $c['supplier'] }} — already exists but has no layups in the file</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-4 bg-gray-50 border border-gray-200 rounded-xl p-4 space-y-2">
                <p class="text-sm font-semibold text-gray-700">How would you like to proceed?</p>
                <ul class="space-y-1.5 text-sm text-gray-500 list-disc list-inside">
                    @if ($canImportAnyway)
                        <li><span class="font-medium text-gray-700">Import Anyway</span> — all layers will be placed in a
                            new duplicated layup with "(imported)" suffix</li>
                    @endif
                    <li><span class="font-medium text-gray-700">Resolve Conflicts</span> — review each conflict manually
                        (coming soon)</li>
                    <li><span class="font-medium text-gray-700">Cancel</span> — abort the import entirely</li>
                </ul>
            </div>

            <div class="flex flex-col gap-2 mt-6">
                @if ($canImportAnyway)
                    <form action="{{ route('suppliers.import.execute') }}" method="POST">
                        @csrf
                        <input type="hidden" name="action" value="proceed">
                        <button type="submit"
                            class="w-full px-4 py-2.5 text-sm font-medium text-white bg-green-800 hover:bg-green-900 rounded-lg transition-colors">
                            Import Anyway (with Duplicate)
                        </button>
                    </form>
                @endif
                <form action="{{ route('suppliers.import.execute') }}" method="POST">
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

    @include('partials.conflict-resolution-modal')

@endsection
