@props(['href'])

<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $subtitle }}</p>
    </div>
    <a href={{ $href }}
        class="flex items-center justify-center gap-2 bg-green-800 hover:bg-green-900 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors shrink-0">
        <x-heroicon-o-plus class="w-4 h-4" />
        {{ $button }}
    </a>
</div>
