@props(['label' => null, 'divider' => true])

<div @class(['border-t border-gray-100 mt-2 pt-2' => $divider])>
    @if ($label)
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">{{ $label }}</p>
    @endif
    {{ $slot }}
</div>
