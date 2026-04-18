<?php

use App\Http\Controllers\CltLayerController;
use App\Http\Controllers\CltLayupController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/suppliers/export', [SupplierController::class, 'export'])->name('suppliers.export');
    Route::get('/suppliers/{supplier}/export', [SupplierController::class, 'exportSingle'])->name('suppliers.export.single');
    Route::post('/suppliers/import', [SupplierController::class, 'import'])->name('suppliers.import');
    Route::post('/suppliers/import/execute', [SupplierController::class, 'importExecute'])->name('suppliers.import.execute');
    Route::get('/suppliers/import/template/{format}', [SupplierController::class, 'importTemplate'])->name('suppliers.import.template');
    Route::post('/suppliers/import/resolve', [SupplierController::class, 'importResolve'])->name('suppliers.import.resolve');

    Route::get('/layups', [CltLayupController::class, 'index'])->name('layups.index');
    Route::get('/layups/export', [CltLayupController::class, 'export'])->name('layups.export');
    Route::post('/layups/import', [CltLayupController::class, 'import'])->name('layups.import');
    Route::post('/layups/import/execute', [CltLayupController::class, 'importExecute'])->name('layups.import.execute');
    Route::post('/layups/import/resolve', [CltLayupController::class, 'importResolve'])->name('layups.import.resolve');
    Route::post('/layups/import/confirm-supplier', [CltLayupController::class, 'importConfirmSupplier'])->name('layups.import.confirm-supplier');
    Route::get('/layups/import/template/{format}', [CltLayupController::class, 'importTemplate'])->name('layups.import.template');
    Route::get('/layups/{layup}/export', [CltLayupController::class, 'exportSingle'])->name('layups.export.single');
    Route::get('/layups/create', [CltLayupController::class, 'createStandalone'])->name('layups.create');
    Route::post('/layups', [CltLayupController::class, 'storeStandalone'])->name('layups.store');

    Route::get('/layers', [CltLayerController::class, 'index'])->name('layers.index');
    Route::get('/layers/export', [CltLayerController::class, 'export'])->name('layers.export');
    Route::post('/layers/import', [CltLayerController::class, 'import'])->name('layers.import');
    Route::get('/layers/import/template/{format}', [CltLayerController::class, 'importTemplate'])->name('layers.import.template');
    Route::post('/layers/import/confirm-layup', [CltLayerController::class, 'importConfirmLayup'])->name('layers.import.confirm-layup');
    Route::post('/layers/import/resolve', [CltLayerController::class, 'importResolve'])->name('layers.import.resolve');
    Route::get('/layers/{layer}/export', [CltLayerController::class, 'exportSingle'])->name('layers.export.single');
    Route::get('/layers/create', [CltLayerController::class, 'createStandalone'])->name('layers.create');
    Route::post('/layers', [CltLayerController::class, 'storeStandalone'])->name('layers.store');

    Route::resource('suppliers', SupplierController::class);
    Route::resource('suppliers.layups', CltLayupController::class)->except(['index']);
    Route::resource('suppliers.layups.layers', CltLayerController::class)->except(['index', 'show']);
});


require __DIR__.'/auth.php';
