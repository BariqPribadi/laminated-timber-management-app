@props(['active' => false, 'width' => 'w-44'])

<div class="relative" x-data="{ open: false }">
    <button @click="open = !open" @click.outside="open = false" type="button"
        class="flex items-center gap-2 text-sm font-medium border px-4 py-2 rounded-lg transition-colors
            {{ $active ? 'border-green-700 text-green-700 bg-green-50' : 'border-gray-200 text-gray-600 bg-white hover:bg-gray-50' }}">
        {{ $slot }}
    </button>
    <div x-show="open" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 top-full mt-2 {{ $width }} bg-white border border-gray-200 rounded-xl shadow-lg p-3 z-20"
        style="display: none;">
        {{ $panel }}
    </div>
</div>
