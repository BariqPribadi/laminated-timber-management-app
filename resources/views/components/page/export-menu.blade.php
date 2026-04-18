@props(['route'])

<x-page.dropdown>
    <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
    Export
    <x-heroicon-o-chevron-down class="w-3.5 h-3.5 text-gray-400" />

    <x-slot name="panel">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Format</p>
        <a href="{{ route($route, ['format' => 'json']) }}"
            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
            <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span>
            JSON</a>
        <a href="{{ route($route, ['format' => 'csv']) }}"
            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
            <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span>
            CSV</a>
        <div class="border-t border-gray-100 mt-1 pt-1">
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Excel</p>
            <a href="{{ route($route, ['format' => 'xlsx']) }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                Multi-Sheet</a>
            <a href="{{ route($route, ['format' => 'xlsx_flat']) }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                Single Table</a>
        </div>
    </x-slot>
</x-page.dropdown>
