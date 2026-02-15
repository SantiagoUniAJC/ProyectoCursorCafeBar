<?php

use App\Models\Product;
use App\Models\Stock;
use Livewire\Component;

new class extends Component
{
    public $stocks = [];

    public function mount()
    {
        $this->cargarStock();
    }

    public function cargarStock()
    {
        $productIds = Stock::pluck('product_id')->unique();
        $products = Product::with('category')->orderBy('category_id')->orderBy('name')->get();
        $stockByProduct = Stock::pluck('quantity', 'product_id');
        $this->stocks = $products->map(function ($p) use ($stockByProduct) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category?->name ?? '—',
                'quantity' => (int) ($stockByProduct[$p->id] ?? 0),
            ];
        });
    }
};
?>

<div>
    <h1 class="text-2xl font-bold text-stone-800 mb-2">Inventario — Stock actual</h1>
    <p class="text-stone-600 text-sm mb-6">El stock se incrementa al <strong>ejecutar</strong> una orden de compra y se descuenta al <strong>cerrar mesa</strong> (liquidar pedido).</p>

    <div class="bg-white rounded-xl shadow-sm border border-stone-200 overflow-hidden">
        <table class="min-w-full divide-y divide-stone-200">
            <thead class="bg-stone-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Producto</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Categoría</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-stone-500 uppercase">Stock actual</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @foreach($stocks as $s)
                    <tr class="hover:bg-stone-50">
                        <td class="px-6 py-4 font-medium text-stone-800">{{ $s['name'] }}</td>
                        <td class="px-6 py-4 text-stone-600">{{ $s['category'] }}</td>
                        <td class="px-6 py-4 text-right">
                            @if($s['quantity'] < 0)
                                <span class="font-semibold text-red-600">{{ $s['quantity'] }}</span>
                            @elseif($s['quantity'] == 0)
                                <span class="text-stone-500">0</span>
                            @else
                                <span class="font-medium text-stone-800">{{ $s['quantity'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
