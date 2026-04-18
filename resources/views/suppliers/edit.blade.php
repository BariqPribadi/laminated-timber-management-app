@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <nav class="flex items-center gap-2 text-sm text-gray-500 mb-6">
            <a href="{{ route('suppliers.index') }}" class="hover:text-gray-700 transition-colors">Suppliers</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <a href="{{ route('suppliers.show', $supplier) }}"
                class="hover:text-gray-700 transition-colors">{{ $supplier->name }}</a>
            <x-heroicon-o-chevron-right class="w-4 h-4 text-gray-400" />
            <span class="text-gray-900 font-medium">Edit</span>
        </nav>
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Edit Supplier</h1>
            <p class="text-sm text-gray-500 mt-1">Update information for {{ $supplier->name }}.</p>
        </div>
        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
            @csrf
            <input type="hidden" name="redirect_back" value="{{ request('from', 'show') }}">

            @method('PATCH')

            <div class="bg-white border border-gray-200 rounded-xl p-6 mb-4">
                <h2 class="text-sm font-semibold text-gray-700 mb-4">Supplier Information</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">
                            Company Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name', $supplier->name) }}"
                            placeholder="e.g. Nordic Timber Co."
                            class="w-full px-3.5 py-2.5 text-sm border rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent
                                {{ $errors->has('name') ? 'border-red-400' : 'border-gray-200' }}">
                        @error('name')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Primary Contact</label>
                        <input type="text" name="contact" value="{{ old('contact', $supplier->contact) }}"
                            placeholder="e.g. John Doe — +1 555 0100"
                            class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                        @error('contact')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Material Certification</label>
                        <input type="text" name="certification"
                            value="{{ old('certification', $supplier->certification) }}" placeholder="e.g. FSC, PEFC, SFI"
                            class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                        @error('certification')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Address</label>
                        <textarea name="address" rows="3" placeholder="e.g. 123 Forest Road, Oslo, Norway"
                            class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent resize-none">{{ old('address', $supplier->address) }}</textarea>
                        @error('address')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3">
                <a href="{{ request('from') === 'index' ? route('suppliers.index') : route('suppliers.show', $supplier) }}"
                    class="w-full sm:w-auto text-center px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition-colors">
                    Cancel
                </a>
                <button type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 text-sm font-medium text-white bg-green-800 hover:bg-green-900 rounded-lg transition-colors">
                    Update Supplier
                </button>
            </div>
        </form>
    </div>
@endsection
