@props(['action', 'param' => 'search', 'placeholder' => 'Search...'])

<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'w-full sm:w-56']) }}>
    <div class="relative">
        <x-heroicon-o-magnifying-glass class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
        <input type="text" name="{{ $param }}" value="{{ request($param) }}" placeholder="{{ $placeholder }}"
            class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
        @foreach (request()->except([$param, 'page']) as $key => $val)
            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
        @endforeach
    </div>
</form>
