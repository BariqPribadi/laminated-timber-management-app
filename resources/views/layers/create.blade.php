@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">

        <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
            <a href="{{ route('layers.index') }}" class="hover:text-gray-700 transition-colors">Layers</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <span class="text-gray-900 font-medium">Add Layer</span>
        </nav>

        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Add Layer</h1>
            <p class="text-sm text-gray-500 mt-1">Add a new layer to an existing layup.</p>
        </div>

        <form method="POST" action="{{ route('layers.store') }}" x-data="{
            allLayups: @js($layups->map(fn($l) => ['id' => $l->id, 'name' => $l->name, 'supplier_id' => $l->supplier_id])),
            selectedSupplier: '{{ old('supplier_filter') }}',
            selectedLayup: '{{ old('layup_id') }}',
            get filteredLayups() {
                if (!this.selectedSupplier) return [];
                return this.allLayups.filter(l => l.supplier_id == this.selectedSupplier);
            }
        }">
            @csrf

            <div class="bg-white border border-gray-200 rounded-xl p-6 mb-4">
                <h2 class="text-sm font-semibold text-gray-700 mb-4">Layer Properties</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Supplier <span class="text-red-500">*</span>
                        </label>
                        <select x-model="selectedSupplier" @change="selectedLayup = ''"
                            class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                            <option value="">Select supplier...</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Layup <span class="text-red-500">*</span>
                        </label>
                        <select name="layup_id" x-model="selectedLayup" :disabled="!selectedSupplier"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent disabled:bg-gray-50 disabled:text-gray-400 disabled:cursor-not-allowed
                                {{ $errors->has('layup_id') ? 'border-red-400' : 'border-gray-200' }}">
                            <option value=""
                                x-text="selectedSupplier ? 'Select layup...' : 'Select a supplier first'"></option>
                            <template x-for="layup in filteredLayups" :key="layup.id">
                                <option :value="layup.id" x-text="layup.name"></option>
                            </template>
                        </select>
                        @error('layup_id')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Layer Order <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="layer_order" value="{{ old('layer_order', 1) }}" min="1"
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
                            <option value="">Select angle...</option>
                            <option value="0" {{ old('angle') == '0' ? 'selected' : '' }}>0°</option>
                            <option value="90" {{ old('angle') == '90' ? 'selected' : '' }}>90°</option>
                            <option value="45" {{ old('angle') == '45' ? 'selected' : '' }}>45°</option>
                        </select>
                        @error('angle')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Thickness (mm) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="thickness" value="{{ old('thickness') }}" min="0" step="0.01"
                            placeholder="e.g. 40"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('thickness') ? 'border-red-400' : 'border-gray-200' }}">
                        @error('thickness')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Width (mm) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="width" value="{{ old('width') }}" min="0" step="0.01"
                            placeholder="e.g. 150"
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('width') ? 'border-red-400' : 'border-gray-200' }}">
                        @error('width')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3">
                <a href="{{ route('layers.index') }}"
                    class="w-full sm:w-auto text-center px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition-colors">
                    Cancel
                </a>
                <button type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 text-sm font-medium text-white bg-green-800 hover:bg-green-900 rounded-lg transition-colors">
                    Save Layer
                </button>
            </div>
        </form>
    </div>
@endsection
