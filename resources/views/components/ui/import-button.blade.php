@props(['event' => 'open-import-modal'])

<div x-data>
    <button type="button" @click="$dispatch('{{ $event }}')"
        class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2 rounded-lg transition-colors">
        <x-heroicon-o-arrow-up-tray class="w-4 h-4" />
        Import
    </button>
</div>
