<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', fn () => view('pages.dashboard'))->name('dashboard');
    Route::get('/mesas', fn () => view('pages.mesas'))->name('mesas.index');
    Route::get('/pedidos', fn () => view('pages.pedidos'))->name('pedidos.index');
    Route::get('/compras', fn () => view('pages.compras'))->name('compras.index');
    Route::get('/inventario', fn () => view('pages.inventario'))->name('inventario.index');
    Route::get('/categorias', fn () => view('pages.categorias'))->name('categorias.index');
    Route::get('/productos', fn () => view('pages.productos'))->name('productos.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
