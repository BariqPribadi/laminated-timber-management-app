@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
            <a href="{{ route('suppliers.index') }}" class="hover:text-gray-700 transition-colors">Suppliers</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <a href="{{ route('suppliers.show', $supplier) }}"
                class="hover:text-gray-700 transition-colors">{{ $supplier->name }}</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <span class="text-gray-900 font-medium">{{ $layup->name }}</span>
        </nav>
        <div class="bg-white border border-gray-200 rounded-xl px-6 py-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3 mb-1">
                        <h1 class="text-2xl font-bold text-gray-900">{{ $layup->name }}</h1>
                        @php
                            $statusConfig = match ($layup->status) {
                                'active' => [
                                    'dot' => 'bg-green-500',
                                    'text' => 'text-green-700',
                                    'bg' => 'bg-green-100',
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
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                            {{ $statusConfig['label'] }}
                        </span>
                    </div>
                    @if ($layup->species)
                        <p class="text-sm text-gray-400">Species / Grade: <span
                                class="text-gray-700 font-medium">{{ $layup->species }}</span></p>
                    @else
                        <p class="text-sm text-gray-400">No species specified</p>
                    @endif
                </div>
                <div class="flex items-center gap-2" x-data>
                    <a href="{{ route('suppliers.layups.edit', [$supplier, $layup]) }}?from=layup_show"
                        class="flex items-center gap-2 text-sm font-medium text-gray-700 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2.5 rounded-lg transition-colors">
                        <x-heroicon-o-pencil-square class="w-4 h-4" />
                        Edit Layup
                    </a>
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" @click.outside="open = false" type="button"
                            class="flex items-center gap-2 text-sm font-medium text-gray-700 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2.5 rounded-lg transition-colors">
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
                            <a href="{{ route('layups.export.single', [$layup, 'format' => 'json']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span> JSON
                            </a>
                            <a href="{{ route('layups.export.single', [$layup, 'format' => 'csv']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span> CSV
                            </a>
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Excel</p>
                            <a href="{{ route('layups.export.single', [$layup, 'format' => 'xlsx']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span> Multi-Sheet
                            </a>
                            <a href="{{ route('layups.export.single', [$layup, 'format' => 'xlsx_flat']) }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span> Single Table
                            </a>
                        </div>
                    </div>
                    <button type="button"
                        @click="$dispatch('delete-this-layup', { action: '{{ route('suppliers.layups.destroy', [$supplier, $layup]) }}' })"
                        class="flex items-center gap-2 text-sm font-medium text-red-600 border border-red-200 bg-white hover:bg-red-50 px-4 py-2.5 rounded-lg transition-colors">
                        <x-heroicon-o-trash class="w-4 h-4" />
                        Delete
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-5 pt-5 border-t border-gray-100">
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Total Thickness</p>
                    <p class="text-xl font-bold text-gray-900">
                        {{ $layup->layers->sum('thickness') > 0 ? number_format($layup->layers->sum('thickness'), 0) . 'mm' : '—' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Total Layers</p>
                    <p class="text-xl font-bold text-gray-900">{{ $layup->layers->count() }}
                        <span class="text-sm font-normal text-gray-500">layers</span>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Supplier</p>
                    <p class="text-sm font-medium text-gray-900 mt-1">{{ $supplier->name }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Created</p>
                    <p class="text-sm font-medium text-gray-900 mt-1">{{ $layup->created_at->format('M d, Y') }}</p>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                    <h2 class="text-base font-semibold text-gray-900">Layer Composition</h2>
                    <a href="{{ route('suppliers.layups.layers.create', [$supplier, $layup]) }}"
                        class="flex items-center gap-1.5 text-sm font-medium text-green-800 hover:text-green-900 transition-colors">
                        <x-heroicon-o-plus class="w-4 h-4" />
                        Add Layer
                    </a>
                </div>

                @if ($layup->layers->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[420px]">
                            <thead>
                                <tr class="border-b border-gray-100">
                                    <th class="w-8 px-4 py-3"></th>
                                    <th
                                        class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-4 py-3">
                                        Order</th>
                                    <th
                                        class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-4 py-3">
                                        Thickness</th>
                                    <th
                                        class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-4 py-3">
                                        Width</th>
                                    <th
                                        class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-4 py-3">
                                        Angle</th>
                                    <th
                                        class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-4 py-3">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50" x-data>
                                @foreach ($layup->layers as $layer)
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3.5 text-gray-300">
                                            <x-heroicon-o-bars-3 class="w-4 h-4" />
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="text-sm font-mono text-gray-500">{{ $layer->layer_order }}</span>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span
                                                class="text-sm font-semibold text-gray-900">{{ number_format($layer->thickness, 0) }}mm</span>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span
                                                class="text-sm text-gray-700">{{ number_format($layer->width, 0) }}mm</span>
                                        </td>
                                        <td class="px-4 py-3.5">
                                            @if ($layer->angle == 0)
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700">
                                                    <x-heroicon-o-arrow-up class="w-3 h-3" /> 0°
                                                </span>
                                            @elseif ($layer->angle == 45)
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-orange-50 text-orange-700">
                                                    <x-heroicon-o-arrow-trending-up class="w-3 h-3" /> 45°
                                                </span>
                                            @elseif ($layer->angle == 90)
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700">
                                                    <x-heroicon-o-arrow-path class="w-3 h-3" /> 90°
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                                    {{ $layer->angle }}°
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('suppliers.layups.layers.edit', [$supplier, $layup, $layer]) }}"
                                                    class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-2.5 py-1 rounded-lg hover:bg-gray-50 transition-colors">
                                                    Edit
                                                </a>
                                                <div class="relative" x-data="{ open: false }">
                                                    <button @click="open = !open" @click.outside="open = false"
                                                        type="button"
                                                        class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-2.5 py-1 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-1">
                                                        Export
                                                        <x-heroicon-o-chevron-down class="w-3 h-3 text-gray-400" />
                                                    </button>
                                                    <div x-show="open"
                                                        x-transition:enter="transition ease-out duration-150"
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
                                                    @click="$dispatch('delete-layer', { action: '{{ route('suppliers.layups.layers.destroy', [$supplier, $layup, $layer]) }}' })"
                                                    class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-2.5 py-1 rounded-lg hover:bg-red-50 transition-colors">
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-6 py-3.5 border-t border-gray-100 flex items-center justify-between bg-gray-50/60">
                        <span class="text-xs text-gray-500">Showing {{ $layup->layers->count() }} layers</span>
                        <span class="text-xs font-semibold text-gray-700">
                            Calculated Sum: {{ number_format($layup->layers->sum('thickness'), 2) }} mm
                        </span>
                    </div>
                    @php
                        $uniqueAngles = $layup->layers->pluck('angle')->unique()->sort()->values();
                        $hasMixed = $uniqueAngles->count() > 1;
                    @endphp
                    @if ($hasMixed)
                        <div class="px-6 py-4 border-t border-gray-100">
                            <div class="flex gap-3">
                                <x-heroicon-o-information-circle class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" />
                                <div>
                                    <p class="text-sm font-semibold text-gray-700">Engineering Note</p>
                                    <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                                        This layup contains mixed grain orientations
                                        ({{ $uniqueAngles->map(fn($a) => $a . '°')->implode(', ') }}).
                                        Verify alignment of transverse layers meets structural requirements.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="px-6 py-16 text-center">
                        <x-heroicon-o-square-3-stack-3d class="w-10 h-10 text-gray-300 mx-auto mb-3" />
                        <p class="text-sm text-gray-400">No layers added yet.</p>
                        <a href="{{ route('suppliers.layups.layers.create', [$supplier, $layup]) }}"
                            class="inline-flex items-center gap-1.5 mt-3 text-sm font-medium text-green-800 hover:text-green-900">
                            <x-heroicon-o-plus class="w-4 h-4" />
                            Add first layer
                        </a>
                    </div>
                @endif
            </div>
            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-base font-semibold text-gray-900">Structure Visualizer</h2>
                    <div class="flex items-center gap-4 text-xs text-gray-500">
                        <span class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-sm inline-block" style="background-color: #e8c99a;"></span>
                            Longitudinal (0°)
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-sm inline-block" style="background-color: #c4a06a;"></span>
                            Diagonal (45°)
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="w-3 h-3 rounded-sm inline-block" style="background-color: #a07440;"></span>
                            Transverse (90°)
                        </span>
                    </div>
                </div>

                @if ($layup->layers->isNotEmpty())
                    @php
                        $totalThickness = $layup->layers->sum('thickness');
                        $sortedLayers = $layup->layers->sortBy('layer_order')->values();
                    @endphp
                    <div class="flex gap-4 items-stretch">
                        <div class="flex flex-col justify-between text-xs text-gray-400 text-right shrink-0 py-1">
                            <span class="leading-tight">TOP<br><span class="text-gray-300">(OUTSIDE)</span></span>
                            <span class="leading-tight">BOTTOM<br><span class="text-gray-300">(INSIDE)</span></span>
                        </div>
                        <div class="flex-1 flex flex-col gap-1.5">
                            @foreach ($sortedLayers as $layer)
                                @php
                                    $bgColor = match (true) {
                                        $layer->angle == 0 => '#e8c99a',
                                        $layer->angle == 45 => '#c4a06a',
                                        $layer->angle == 90 => '#a07440',
                                        default => '#c4a06a',
                                    };
                                    $textColor = match (true) {
                                        $layer->angle == 0 => '#713f12',
                                        $layer->angle == 45 => '#431407',
                                        $layer->angle == 90 => '#fef3c7',
                                        default => '#431407',
                                    };
                                    $heightPct =
                                        $totalThickness > 0
                                            ? ($layer->thickness / $totalThickness) * 100
                                            : 100 / $sortedLayers->count();
                                    $minH = max(52, round($heightPct * 3));
                                @endphp
                                <div class="flex items-center justify-between px-4 rounded-lg font-medium text-sm"
                                    style="min-height: {{ $minH }}px; background-color: {{ $bgColor }}; color: {{ $textColor }};">
                                    <span>L{{ $layer->layer_order }} ({{ number_format($layer->thickness, 0) }}mm)</span>
                                    @if ($layer->angle == 0)
                                        <x-heroicon-o-arrow-up class="w-4 h-4 shrink-0 opacity-70" />
                                    @elseif ($layer->angle == 90)
                                        <x-heroicon-o-arrow-path class="w-4 h-4 shrink-0 opacity-70" />
                                    @elseif ($layer->angle == 45)
                                        <x-heroicon-o-arrow-trending-up class="w-4 h-4 shrink-0 opacity-70" />
                                    @else
                                        <span class="text-xs opacity-70">{{ $layer->angle }}°</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <p class="text-xs text-gray-400 text-center mt-5">Cross-Laminated Structural Assembly</p>
                    <p class="text-xs text-gray-300 text-center mt-1 leading-relaxed">
                        Note: 3D orientation is for schematic purposes only.
                    </p>
                @else
                    <div class="flex items-center justify-center h-64 text-sm text-gray-400">
                        Add layers to see the structure visualizer.
                    </div>
                @endif
            </div>

        </div>
    </div>

    <div x-data="{ open: false, action: '' }" x-on:delete-this-layup.window="open = true; action = $event.detail.action"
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
                    <input type="hidden" name="redirect_back" value="layups_index">
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>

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
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
