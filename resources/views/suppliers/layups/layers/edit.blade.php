@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">

        <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
            <a href="{{ route('suppliers.index') }}" class="hover:text-gray-700 transition-colors">Suppliers</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <a href="{{ route('suppliers.layups.show', [$supplier, $layup]) }}"
                class="hover:text-gray-700 transition-colors">{{ $supplier->name }}</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <span class="text-gray-500">{{ $layup->name }}</span>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <span class="text-gray-900 font-medium">Edit Layer</span>
        </nav>

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Edit Layer</h1>
            <p class="text-sm text-gray-500 mt-1">Update layer #{{ $layer->layer_order }} of <span
                    class="font-medium text-gray-700">{{ $layup->name }}</span>.</p>
        </div>

        <form method="POST" action="{{ route('suppliers.layups.layers.update', [$supplier, $layup, $layer]) }}">
            @csrf
            <input type="hidden" name="redirect_back" value="{{ request('from', 'show') }}">
            @method('PATCH')

            <div class="bg-white border border-gray-200 rounded-xl p-6 mb-4">
                <h2 class="text-sm font-semibold text-gray-700 mb-4">Layer Properties</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Layer Order <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="layer_order" value="{{ old('layer_order', $layer->layer_order) }}"
                            min="1"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('layer_order') ? 'border-red-400' : 'border-gray-200' }}">
                        @error('layer_order')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Angle (°) <span class="text-red-500">*</span>
                        </label>
                        <select name="angle"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('angle') ? 'border-red-400' : 'border-gray-200' }}">
                            <option value="0" {{ old('angle', $layer->angle) == '0' ? 'selected' : '' }}>0°</option>
                            <option value="90" {{ old('angle', $layer->angle) == '90' ? 'selected' : '' }}>90°</option>
                            <option value="45" {{ old('angle', $layer->angle) == '45' ? 'selected' : '' }}>45°</option>
                        </select>
                        @error('angle')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Thickness (mm) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="thickness" value="{{ old('thickness', $layer->thickness) }}"
                            min="0" step="0.01"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('thickness') ? 'border-red-400' : 'border-gray-200' }}">
                        @error('thickness')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Width (mm) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="width" value="{{ old('width', $layer->width) }}" min="0"
                            step="0.01"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('width') ? 'border-red-400' : 'border-gray-200' }}">
                        @error('width')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3">
                <a href="{{ request('from') === 'index' ? route('layers.index') : route('suppliers.layups.show', [$supplier, $layup]) }}"
                    class="w-full sm:w-auto text-center px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition-colors">
                    Cancel
                </a>
                <button type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 text-sm font-medium text-white bg-green-800 hover:bg-green-900 rounded-lg transition-colors">
                    Update Layer
                </button>
            </div>
        </form>
    </div>
@endsection
