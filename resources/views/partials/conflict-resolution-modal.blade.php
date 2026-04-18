@php
    $allConflicts = collect(session('import_conflicts', []));
    $layerConflicts = $allConflicts->where('type', 'layer_order')->values();
    $importData = collect(session('import_data', []));
    $fileName = session('import_file_name', 'import file');

    $panels = $layerConflicts
        ->groupBy(fn($c) => $c['supplier'] . '||' . $c['layup'])
        ->map(function ($conflicts, $key) use ($importData) {
            [$supplierName, $layupName] = explode('||', $key, 2);

            $existing = $conflicts
                ->map(
                    fn($c) => [
                        'layer_order' => $c['layer_order'],
                        'thickness' => $c['existing']['thickness'],
                        'width' => $c['existing']['width'],
                        'angle' => $c['existing']['angle'],
                        'thickness_diff' => (float) $c['existing']['thickness'] !== (float) $c['incoming']['thickness'],
                        'width_diff' => (float) $c['existing']['width'] !== (float) $c['incoming']['width'],
                        'angle_diff' => (float) $c['existing']['angle'] !== (float) $c['incoming']['angle'],
                    ],
                )
                ->sortBy('layer_order')
                ->values();

            $incoming = $conflicts
                ->map(
                    fn($c) => [
                        'layer_order' => $c['layer_order'],
                        'thickness' => $c['incoming']['thickness'],
                        'width' => $c['incoming']['width'],
                        'angle' => $c['incoming']['angle'],
                        'thickness_diff' => (float) $c['existing']['thickness'] !== (float) $c['incoming']['thickness'],
                        'width_diff' => (float) $c['existing']['width'] !== (float) $c['incoming']['width'],
                        'angle_diff' => (float) $c['existing']['angle'] !== (float) $c['incoming']['angle'],
                    ],
                )
                ->sortBy('layer_order')
                ->values();

            $orders = $existing->pluck('layer_order')->toArray();
            if (count($orders) === 1) {
                $desc = 'Conflict in layer ' . $orders[0];
            } elseif (count($orders) === 2) {
                $desc = 'Conflict in layers ' . $orders[0] . ' & ' . $orders[1];
            } else {
                $desc = 'Conflict in layers ' . implode(', ', array_slice($orders, 0, -1)) . ' & ' . end($orders);
            }

            return [
                'supplier' => $supplierName,
                'layup' => $layupName,
                'layer_count' => $existing->count(),
                'desc' => $desc,
                'existing' => $existing,
                'incoming' => $incoming,
            ];
        })
        ->values();

    $total = $panels->count();
@endphp

@if (session('show_conflict_resolver') && $total > 0)
    <div x-data="{
        open: true,
        current: 0,
        resolutions: {{ Js::from(array_fill(0, $total, null)) }},
        get resolvedCount() {
            return this.resolutions.filter(r => r !== null).length;
        },
        get allResolved() {
            return this.resolvedCount === {{ $total }};
        },
        choose(index, decision) {
            this.resolutions[index] = decision;
            const next = this.resolutions.findIndex((r, i) => i > index && r === null);
            if (next !== -1) {
                const self = this;
                setTimeout(() => { self.current = next; }, 160);
            }
        }
    }" x-show="open" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>

        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative bg-white rounded-2xl shadow-2xl w-full flex flex-col overflow-hidden"
            style="max-width: 900px; max-height: 90vh;" @click.stop>

            <div class="flex items-start justify-between px-5 py-4 border-b border-gray-100 shrink-0">
                <div>
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-base font-semibold text-gray-900">
                            Conflict Resolution: Import
                            <span class="font-normal text-gray-400 text-sm">[{{ $fileName }}]</span>
                        </h2>
                        <span
                            class="text-xs font-semibold text-amber-700 bg-amber-100 border border-amber-200 px-2 py-0.5 rounded-full shrink-0">
                            Needs Review
                        </span>
                    </div>
                    <p class="text-sm text-gray-400 mt-0.5">
                        Please review discrepancies between incoming data and existing records.
                    </p>
                </div>
                <button @click="open = false"
                    class="w-8 h-8 flex items-center justify-center rounded-lg hover:bg-gray-100 transition-colors text-gray-400 hover:text-gray-600 shrink-0 ml-4">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>


            <div class="flex flex-1 overflow-hidden min-h-0">
                <div class="w-56 shrink-0 border-r border-gray-100 flex flex-col bg-gray-50/60">
                    <div class="px-4 py-3 border-b border-gray-100">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <x-heroicon-o-exclamation-triangle class="w-4 h-4 text-amber-500" />
                                <span class="text-xs font-semibold text-gray-700">
                                    Conflicting Layups ({{ $total }})
                                </span>
                            </div>
                            <div class="flex items-center gap-0.5">
                                <button type="button" @click="if (current > 0) current--" :disabled="current === 0"
                                    class="p-1 rounded hover:bg-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                                    <x-heroicon-o-chevron-up class="w-3.5 h-3.5 text-gray-500" />
                                </button>
                                <button type="button" @click="if (current < {{ $total }} - 1) current++"
                                    :disabled="current >= {{ $total }} - 1"
                                    class="p-1 rounded hover:bg-gray-200 disabled:opacity-30 disabled:cursor-not-allowed transition-colors">
                                    <x-heroicon-o-chevron-down class="w-3.5 h-3.5 text-gray-500" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto py-2 px-2">
                        @foreach ($panels as $i => $panel)
                            <div x-show="resolutions[{{ $i }}] === null" class="mb-0.5">
                                <button type="button" @click="current = {{ $i }}"
                                    class="w-full text-left px-3 py-2.5 rounded-lg transition-colors border"
                                    :class="current === {{ $i }} ?
                                        'bg-green-50 border-green-200' :
                                        'border-transparent hover:bg-gray-100'">
                                    <div class="flex items-start gap-2">
                                        <span
                                            class="mt-1.5 w-2 h-2 rounded-full bg-red-500 shrink-0 inline-block"></span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold truncate text-gray-800">
                                                {{ $panel['layup'] }}</p>
                                            <p class="text-xs text-gray-400 mt-0.5 truncate">{{ $panel['desc'] }}</p>
                                        </div>
                                    </div>
                                </button>
                            </div>
                        @endforeach

                        <template x-if="resolvedCount > 0">
                            <div class="px-1 pt-3 pb-1.5 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                                Resolved
                            </div>
                        </template>

                        @foreach ($panels as $i => $panel)
                            <div x-show="resolutions[{{ $i }}] !== null" style="display:none"
                                class="mb-0.5">
                                <button type="button" @click="current = {{ $i }}"
                                    class="w-full text-left px-3 py-2.5 rounded-lg transition-colors border"
                                    :class="current === {{ $i }} ?
                                        'bg-green-50 border-green-200' :
                                        'border-transparent hover:bg-gray-100'">
                                    <div class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-green-500 shrink-0 mt-0.5" fill="none"
                                            viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold truncate line-through text-gray-400">
                                                {{ $panel['layup'] }}</p>
                                            <p class="text-xs text-gray-400 mt-0.5 truncate">{{ $panel['desc'] }}</p>
                                        </div>
                                    </div>
                                </button>
                            </div>
                        @endforeach

                    </div>
                </div>

                <div class="flex-1 flex flex-col overflow-hidden min-w-0">
                    @foreach ($panels as $i => $panel)
                        <div x-show="current === {{ $i }}" class="flex flex-col h-full"
                            style="display: none;">

                            <div
                                class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between shrink-0">
                                <div class="flex items-center gap-2.5">
                                    <h3 class="text-base font-semibold text-gray-900">
                                        {{ $panel['layup'] }} Comparison
                                    </h3>
                                    <span
                                        class="text-xs font-semibold text-green-700 bg-green-50 border border-green-200 px-2 py-0.5 rounded-full">
                                        {{ $panel['layer_count'] }} {{ Str::plural('LAYER', $panel['layer_count']) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-gray-400">
                                    <span class="w-2 h-2 rounded-full bg-red-500 inline-block"></span>
                                    Differences highlighted in Red
                                </div>
                            </div>

                            <div class="flex-1 overflow-y-auto p-5 space-y-4">
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="border border-gray-200 rounded-xl overflow-hidden">
                                        <div
                                            class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <x-heroicon-o-server-stack class="w-4 h-4 text-gray-500" />
                                                <span class="text-sm font-semibold text-gray-700">Existing
                                                    Version</span>
                                            </div>
                                            <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                                        </div>
                                        <table class="w-full text-sm">
                                            <thead>
                                                <tr class="border-b border-gray-100 bg-white">
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Order</th>
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Thickness<br><span class="font-normal normal-case">(mm)</span>
                                                    </th>
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Width<br><span class="font-normal normal-case">(mm)</span>
                                                    </th>
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Angle<br><span class="font-normal normal-case">(°)</span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($panel['existing'] as $layer)
                                                    <tr
                                                        class="border-b border-gray-50 last:border-0 {{ $layer['thickness_diff'] || $layer['width_diff'] || $layer['angle_diff'] ? 'bg-red-50' : 'bg-white' }}">
                                                        <td class="px-4 py-2.5 text-gray-700">
                                                            {{ $layer['layer_order'] }}</td>
                                                        <td
                                                            class="px-4 py-2.5 {{ $layer['thickness_diff'] ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                                            {{ $layer['thickness'] }}
                                                        </td>
                                                        <td
                                                            class="px-4 py-2.5 {{ $layer['width_diff'] ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                                            {{ $layer['width'] }}
                                                        </td>
                                                        <td
                                                            class="px-4 py-2.5 {{ $layer['angle_diff'] ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                                            {{ $layer['angle'] }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="border border-gray-200 rounded-xl overflow-hidden">
                                        <div
                                            class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <x-heroicon-o-arrow-up-tray class="w-4 h-4 text-gray-500" />
                                                <span class="text-sm font-semibold text-gray-700">Importing
                                                    Version</span>
                                            </div>
                                            <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                                        </div>
                                        <table class="w-full text-sm">
                                            <thead>
                                                <tr class="border-b border-gray-100 bg-white">
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Order</th>
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Thickness<br><span class="font-normal normal-case">(mm)</span>
                                                    </th>
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Width<br><span class="font-normal normal-case">(mm)</span>
                                                    </th>
                                                    <th
                                                        class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider px-4 py-2.5">
                                                        Angle<br><span class="font-normal normal-case">(°)</span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($panel['incoming'] as $layer)
                                                    <tr
                                                        class="border-b border-gray-50 last:border-0 {{ $layer['thickness_diff'] || $layer['width_diff'] || $layer['angle_diff'] ? 'bg-red-50' : 'bg-white' }}">
                                                        <td class="px-4 py-2.5 text-gray-700">
                                                            {{ $layer['layer_order'] }}</td>
                                                        <td
                                                            class="px-4 py-2.5 {{ $layer['thickness_diff'] ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                                            {{ $layer['thickness'] }}
                                                        </td>
                                                        <td
                                                            class="px-4 py-2.5 {{ $layer['width_diff'] ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                                            {{ $layer['width'] }}
                                                        </td>
                                                        <td
                                                            class="px-4 py-2.5 {{ $layer['angle_diff'] ? 'text-red-600 font-semibold' : 'text-gray-700' }}">
                                                            {{ $layer['angle'] }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <button type="button" @click="choose({{ $i }}, 'keep')"
                                        :class="resolutions[{{ $i }}] === 'keep' ?
                                            'border-green-700 bg-green-50 text-green-800 ring-2 ring-green-200' :
                                            'border-gray-200 text-gray-700 hover:border-gray-300 hover:bg-gray-50'"
                                        class="flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium border rounded-xl transition-all">
                                        <x-heroicon-o-arrow-path class="w-4 h-4" />
                                        Keep Existing
                                    </button>
                                    <button type="button" @click="choose({{ $i }}, 'accept')"
                                        :class="resolutions[{{ $i }}] === 'accept' ?
                                            'bg-green-900 text-white ring-2 ring-green-300' :
                                            'bg-green-800 hover:bg-green-900 text-white'"
                                        class="flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium rounded-xl transition-all">
                                        <x-heroicon-o-check class="w-4 h-4" />
                                        Accept New
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between px-5 py-3.5 border-t border-gray-100 bg-gray-50/50 shrink-0">
                <form action="{{ route($cancelRoute ?? 'suppliers.import.execute') }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit"
                        class="flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-red-600 hover:bg-red-50 px-4 py-2 rounded-lg transition-colors">
                        <x-heroicon-o-x-mark class="w-4 h-4" />
                        Cancel Import
                    </button>
                </form>

                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-3">
                        <button type="button" @click="if (current > 0) current--" :disabled="current === 0"
                            class="flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-700 disabled:opacity-30 disabled:cursor-not-allowed transition-colors px-2 py-1.5 rounded-lg hover:bg-gray-100">
                            <x-heroicon-o-arrow-left class="w-4 h-4" />
                            Previous Conflict
                        </button>

                        <span class="text-sm text-gray-400 whitespace-nowrap">
                            <span x-text="current + 1"></span> of {{ $total }}
                            DISCREPANC{{ $total === 1 ? 'Y' : 'IES' }}
                        </span>

                        <button type="button" @click="if (current < {{ $total }} - 1) current++"
                            :disabled="current >= {{ $total }} - 1"
                            class="flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-gray-700 disabled:opacity-30 disabled:cursor-not-allowed transition-colors px-2 py-1.5 rounded-lg hover:bg-gray-100">
                            Next Conflict
                            <x-heroicon-o-arrow-right class="w-4 h-4" />
                        </button>
                    </div>

                    <form action="{{ route($resolveRoute ?? 'suppliers.import.resolve') }}" method="POST"
                        class="flex">
                        @csrf
                        @foreach ($panels as $i => $panel)
                            <input type="hidden" name="resolutions[{{ $i }}][supplier]"
                                value="{{ $panel['supplier'] }}">
                            <input type="hidden" name="resolutions[{{ $i }}][layup]"
                                value="{{ $panel['layup'] }}">
                            <input type="hidden" name="resolutions[{{ $i }}][decision]"
                                x-bind:value="resolutions[{{ $i }}]">
                        @endforeach

                        <button type="submit" :disabled="!allResolved"
                            :class="allResolved
                                ?
                                'bg-green-800 hover:bg-green-900 text-white' :
                                'bg-gray-200 text-gray-400 cursor-not-allowed'"
                            class="flex items-center gap-2 px-5 py-2.5 text-sm font-medium rounded-xl transition-colors">
                            <x-heroicon-o-document-arrow-up class="w-4 h-4" />
                            Apply Import
                            <template x-if="!allResolved">
                                <span class="text-xs opacity-70 ml-1">
                                    (<span x-text="{{ $total }} - resolvedCount"></span> remaining)
                                </span>
                            </template>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endif
