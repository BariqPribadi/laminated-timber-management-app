@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
            <a href="{{ route('suppliers.index') }}" class="hover:text-gray-700 transition-colors">Suppliers</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <span class="text-gray-900 font-medium">{{ $supplier->name }}</span>
        </nav>
        <div
            class="bg-white border border-gray-200 rounded-xl px-6 py-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6">

            <div>
                <div class="flex items-center gap-3 mb-1">
                    <h1 class="text-2xl font-bold text-gray-900">{{ $supplier->name }}</h1>
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                        Active Partner
                    </span>
                </div>
                <p class="text-sm text-gray-400">
                    ID: SUP-{{ $supplier->created_at->format('Y') }}-{{ str_pad($supplier->id, 3, '0', STR_PAD_LEFT) }}
                </p>
            </div>
            <div class="flex items-center gap-2" x-data="{ exportOpen: false }">
                <div class="relative">
                    <button @click="exportOpen = !exportOpen" @click.outside="exportOpen = false" type="button"
                        class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2.5 rounded-lg transition-colors">
                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                        Export
                        <x-heroicon-o-chevron-down class="w-3.5 h-3.5 text-gray-400" />
                    </button>
                    <div x-show="exportOpen" x-transition
                        class="absolute right-0 top-full mt-1.5 w-52 bg-white border border-gray-200 rounded-xl shadow-lg z-20 py-1"
                        style="display: none;">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Format</p>
                        <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'json']) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                            <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span>
                            JSON
                        </a>
                        <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'csv']) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                            <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span>
                            CSV
                        </a>
                        <div class="border-t border-gray-100 mt-1 pt-1">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Excel</p>
                            <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'xlsx']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                Multi-Sheet
                            </a>
                            <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'xlsx_flat']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                Single Table
                            </a>
                        </div>
                    </div>
                </div>
                <a href="{{ route('suppliers.edit', $supplier) }}"
                    class="flex items-center gap-2 text-sm font-medium text-gray-700 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2.5 rounded-lg transition-colors">
                    <x-heroicon-o-pencil-square class="w-4 h-4" />
                    Edit Supplier
                </a>
                <button type="button"
                    @click="$dispatch('delete-this-supplier', { action: '{{ route('suppliers.destroy', $supplier) }}' })"
                    class="flex items-center gap-2 text-sm font-medium text-red-600 border border-red-200 bg-white hover:bg-red-50 px-4 py-2.5 rounded-lg transition-colors">
                    <x-heroicon-o-trash class="w-4 h-4" />
                    Delete
                </button>
            </div>

        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Primary Contact</p>
                <div class="flex items-center gap-2 text-sm text-gray-700">
                    <x-heroicon-o-envelope class="w-4 h-4 text-gray-400 shrink-0" />
                    <span>{{ $supplier->contact ?? '—' }}</span>
                </div>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Location</p>
                <div class="flex items-center gap-2 text-sm text-gray-700">
                    <x-heroicon-o-map-pin class="w-4 h-4 text-gray-400 shrink-0" />
                    <span>{{ $supplier->address ?? '—' }}</span>
                </div>
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-4">
                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Material Certifications</p>
                <div class="flex items-center gap-2 text-sm text-gray-700">
                    <x-heroicon-o-check-badge class="w-4 h-4 text-gray-400 shrink-0" />
                    <span>{{ $supplier->certification ?? '—' }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-900">Associated Layups</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative" x-data="{ open: false }">
                        <button type="button" @click="open = !open" @click.outside="open = false"
                            class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-3 py-2 rounded-lg transition-colors">
                            <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                            Export
                            <x-heroicon-o-chevron-down class="w-3.5 h-3.5" />
                        </button>
                        <div x-show="open" x-transition
                            class="absolute right-0 mt-1.5 w-40 bg-white border border-gray-200 rounded-xl shadow-lg z-10 py-1"
                            style="display: none;">
                            <a href="{{ route('layups.export', ['format' => 'json', 'supplier_id' => $supplier->id]) }}"
                                class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <span class="text-xs font-bold text-blue-600">{ }</span> JSON
                            </a>
                            <a href="{{ route('layups.export', ['format' => 'csv', 'supplier_id' => $supplier->id]) }}"
                                class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <span class="text-xs font-bold text-green-600">CSV</span> CSV
                            </a>
                            <div class="border-t border-gray-100 mt-1 pt-1">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-1">Excel</p>
                                <a href="{{ route('layups.export', ['format' => 'xlsx', 'supplier_id' => $supplier->id]) }}"
                                    class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <span class="text-xs font-bold text-emerald-600">XLS</span> Multi-Sheet
                                </a>
                                <a href="{{ route('layups.export', ['format' => 'xlsx_flat', 'supplier_id' => $supplier->id]) }}"
                                    class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <span class="text-xs font-bold text-emerald-600">XLS</span> Single Table
                                </a>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('suppliers.layups.create', $supplier) }}"
                        class="flex items-center gap-2 bg-green-800 hover:bg-green-900 text-white text-sm font-medium px-3 py-2 rounded-lg transition-colors">
                        <x-heroicon-o-plus class="w-4 h-4" />
                        Add Layup
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Layup
                                ID</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Name
                            </th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Thickness</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Ply
                                Count</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Species/Grade</th>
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
                                    <span class="text-sm font-mono text-gray-500">
                                        L-{{ str_pad($layup->id, 3, '0', STR_PAD_LEFT) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-gray-900">{{ $layup->name }}</span>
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
                                        <a href="{{ route('suppliers.layups.show', [$supplier, $layup]) }}"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ route('suppliers.layups.edit', [$supplier, $layup]) }}"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            Edit
                                        </a>
                                        <button type="button"
                                            @click="$dispatch('delete-layup', { action: '{{ route('suppliers.layups.destroy', [$supplier, $layup]) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center text-sm text-gray-400">
                                    No layups found for this supplier.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($layups->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $layups->firstItem() }}–{{ $layups->lastItem() }} of {{ $layups->total() }} layups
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
            @else
                <div class="px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">Showing {{ $layups->count() }} of {{ $layups->total() }} layups</p>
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
            <p class="text-sm text-gray-500 text-center mt-1">
                This will also delete all layers within this layup. This action cannot be undone.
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

    <div x-data="{ open: false, action: '' }" x-on:delete-this-supplier.window="open = true; action = $event.detail.action"
        x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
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
@endsection
