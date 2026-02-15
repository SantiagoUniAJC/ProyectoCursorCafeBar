<?php

use App\Models\Mesa;
use App\Models\Order;
use App\Models\Product;
use Livewire\Component;

new class extends Component
{
    public $mesasTotal = 0;
    public $mesasOcupadas = 0;
    public $pedidosAbiertos = 0;
    public $productosTotal = 0;

    public function mount()
    {
        $this->mesasTotal = Mesa::count();
        $this->mesasOcupadas = Mesa::where('status', 'ocupada')->count();
        $this->pedidosAbiertos = Order::where('status', 'abierto')->count();
        $this->productosTotal = Product::count();
    }
};
?>

<div>
    <h1 class="text-2xl font-bold text-stone-800 mb-6">Dashboard</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
            <p class="text-sm font-medium text-stone-500">Total mesas</p>
            <p class="text-3xl font-bold text-stone-800 mt-1">{{ $mesasTotal }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
            <p class="text-sm font-medium text-stone-500">Mesas ocupadas</p>
            <p class="text-3xl font-bold text-amber-600 mt-1">{{ $mesasOcupadas }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
            <p class="text-sm font-medium text-stone-500">Pedidos abiertos</p>
            <p class="text-3xl font-bold text-stone-800 mt-1">{{ $pedidosAbiertos }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
            <p class="text-sm font-medium text-stone-500">Productos en carta</p>
            <p class="text-3xl font-bold text-stone-800 mt-1">{{ $productosTotal }}</p>
        </div>
    </div>

    <div class="mt-8 bg-amber-50 border border-amber-200 rounded-xl p-6 text-stone-700">
        <p class="font-medium">Bienvenido al panel del Café Bar.</p>
        <p class="text-sm mt-1">Usa el menú lateral para gestionar mesas, pedidos, categorías y productos.</p>
    </div>
</div>
