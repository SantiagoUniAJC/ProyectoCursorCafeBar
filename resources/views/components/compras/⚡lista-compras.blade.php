<?php

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Stock;
use Livewire\Component;

new class extends Component
{
    public $compras = [];
    public $vista = 'lista'; // lista | nueva
    public $reference = '';
    public $lineas = [];
    public $productos = [];
    public $mostrarModalEjecutar = false;
    public $compraIdEjecutar = null;

    public function mount()
    {
        $this->productos = Product::orderBy('name')->get();
        $this->cargarCompras();
    }

    public function cargarCompras()
    {
        $this->compras = Purchase::with(['user', 'items.product'])->latest()->take(50)->get();
    }

    public function irANueva()
    {
        $this->vista = 'nueva';
        $this->reference = 'C-' . (Purchase::max('id') ?? 0) + 1;
        $this->lineas = [
            ['product_id' => '', 'quantity' => 1, 'unit_cost' => '0'],
        ];
    }

    public function cancelarNueva()
    {
        $this->vista = 'lista';
        $this->reset(['reference', 'lineas']);
    }

    public function anadirLinea()
    {
        $this->lineas[] = ['product_id' => '', 'quantity' => 1, 'unit_cost' => '0'];
    }

    public function quitarLinea($index)
    {
        array_splice($this->lineas, $index, 1);
        if (empty($this->lineas)) {
            $this->lineas = [['product_id' => '', 'quantity' => 1, 'unit_cost' => '0']];
        }
    }

    public function guardarOrden()
    {
        $validas = collect($this->lineas)->filter(fn ($l) => ! empty($l['product_id']) && (int) ($l['quantity'] ?? 0) > 0);
        if ($validas->isEmpty()) {
            session()->flash('error', 'Añade al menos una línea con producto y cantidad.');
            return;
        }
        $purchase = Purchase::create([
            'user_id' => auth()->id(),
            'reference' => $this->reference ?: null,
            'status' => 'pendiente',
            'notes' => null,
        ]);
        foreach ($validas as $l) {
            $qty = (int) $l['quantity'];
            $cost = (float) str_replace(',', '.', $l['unit_cost'] ?? 0);
            $subtotal = round($cost * $qty, 2);
            PurchaseItem::create([
                'purchase_id' => $purchase->id,
                'product_id' => (int) $l['product_id'],
                'quantity' => $qty,
                'unit_cost' => $cost,
                'subtotal' => $subtotal,
            ]);
        }
        $this->cargarCompras();
        $this->cancelarNueva();
        session()->flash('message', 'Orden de compra guardada. Ejecútala para sumar al inventario.');
    }

    public function abrirModalEjecutar($id)
    {
        $this->compraIdEjecutar = (int) $id;
        $this->mostrarModalEjecutar = true;
    }

    public function cerrarModalEjecutar()
    {
        $this->mostrarModalEjecutar = false;
        $this->compraIdEjecutar = null;
    }

    public function ejecutarCompra()
    {
        $purchase = Purchase::with('items')->findOrFail($this->compraIdEjecutar);
        if ($purchase->status !== 'pendiente') {
            $this->cerrarModalEjecutar();
            session()->flash('error', 'Esta compra ya fue ejecutada o está cancelada.');
            return;
        }
        foreach ($purchase->items as $item) {
            Stock::add($item->product_id, $item->quantity);
        }
        $purchase->update(['status' => 'ejecutada', 'executed_at' => now()]);
        $this->cargarCompras();
        $this->cerrarModalEjecutar();
        session()->flash('message', 'Compra ejecutada. Los ítems se han sumado al stock actual.');
    }
};
?>

<div>
    @if ($vista === 'lista')
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-stone-800">Compras</h1>
            <button wire:click="irANueva" type="button" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium border border-amber-800 shadow-sm">
                Nueva orden de compra
            </button>
        </div>
        @if (session('message'))
            <p class="mb-4 text-sm text-green-600 bg-green-50 px-4 py-2 rounded-lg">{{ session('message') }}</p>
        @endif
        @if (session('error'))
            <p class="mb-4 text-sm text-red-600 bg-red-50 px-4 py-2 rounded-lg">{{ session('error') }}</p>
        @endif
        <div class="bg-white rounded-xl shadow-sm border border-stone-200 overflow-hidden">
            <table class="min-w-full divide-y divide-stone-200">
                <thead class="bg-stone-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Ref.</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Líneas</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Fecha</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-stone-500 uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse($compras as $c)
                        <tr class="hover:bg-stone-50">
                            <td class="px-6 py-4 font-medium text-stone-800">{{ $c->reference ?? '#' . $c->id }}</td>
                            <td class="px-6 py-4">
                                @if($c->status === 'pendiente')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Pendiente</span>
                                @elseif($c->status === 'ejecutada')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Ejecutada</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-600">Cancelada</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-stone-600">{{ $c->items->count() }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-4 text-right">
                                @if($c->status === 'pendiente')
                                    <button type="button" wire:click="abrirModalEjecutar({{ $c->id }})" class="text-green-700 hover:text-green-800 font-medium text-sm">Ejecutar</button>
                                @else
                                    <span class="text-stone-400 text-sm">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-stone-500">No hay órdenes de compra. Crea una para sumar stock al inventario.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($vista === 'nueva')
        <div class="max-w-3xl">
            <h1 class="text-2xl font-bold text-stone-800 mb-6">Nueva orden de compra</h1>
            @if (session('error'))
                <p class="mb-4 text-sm text-red-600 bg-red-50 px-4 py-2 rounded-lg">{{ session('error') }}</p>
            @endif
            <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-stone-700 mb-1">Referencia (opcional)</label>
                    <input type="text" wire:model="reference" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-stone-800" placeholder="Ej: C-1, Orden 123">
                </div>
                <div class="border border-stone-200 rounded-lg overflow-hidden mb-4">
                    <table class="min-w-full text-sm">
                        <thead class="bg-stone-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-stone-600">Producto</th>
                                <th class="px-3 py-2 text-right font-medium text-stone-600 w-24">Cantidad</th>
                                <th class="px-3 py-2 text-right font-medium text-stone-600 w-28">Costo unit.</th>
                                <th class="px-3 py-2 w-16"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lineas as $i => $linea)
                                <tr class="border-t border-stone-100">
                                    <td class="px-3 py-2">
                                        <select wire:model="lineas.{{ $i }}.product_id" class="w-full rounded border border-stone-300 px-2 py-1.5 text-stone-800">
                                            <option value="">Selecciona</option>
                                            @foreach($productos as $p)
                                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <input type="number" wire:model="lineas.{{ $i }}.quantity" min="1" class="w-20 text-right rounded border border-stone-300 px-2 py-1.5 text-stone-800">
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <input type="text" wire:model="lineas.{{ $i }}.unit_cost" class="w-24 text-right rounded border border-stone-300 px-2 py-1.5 text-stone-800" placeholder="0.00">
                                    </td>
                                    <td class="px-3 py-2">
                                        <button type="button" wire:click="quitarLinea({{ $i }})" class="text-red-600 hover:text-red-700 text-sm">Quitar</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex gap-2 mb-4">
                    <button type="button" wire:click="anadirLinea" class="px-3 py-1.5 text-sm bg-stone-200 text-stone-800 rounded-lg hover:bg-stone-300 font-medium">+ Añadir línea</button>
                </div>
                <div class="flex gap-2">
                    <button type="button" wire:click="guardarOrden" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium border border-amber-800 shadow-sm">Guardar orden</button>
                    <button type="button" wire:click="cancelarNueva" class="px-4 py-2 bg-stone-200 text-stone-800 border border-stone-400 rounded-lg hover:bg-stone-300 font-medium">Cancelar</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal confirmar ejecutar compra --}}
    @if ($mostrarModalEjecutar)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-stone-900/60" wire:click="cerrarModalEjecutar"></div>
                <div class="relative bg-white rounded-xl shadow-xl max-w-md w-full p-6 border-2 border-stone-200">
                    <h2 class="text-lg font-bold text-stone-800 mb-2">Ejecutar compra</h2>
                    <p class="text-stone-600 text-sm mb-4">Al ejecutar, los ítems de esta orden se sumarán al <strong>Stock actual</strong> del inventario.</p>
                    <div class="flex gap-2">
                        <button type="button" wire:click="ejecutarCompra" class="flex-1 px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800 font-medium">Ejecutar</button>
                        <button type="button" wire:click="cerrarModalEjecutar" class="px-4 py-2 bg-stone-200 text-stone-800 rounded-lg hover:bg-stone-300 font-medium">Cancelar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
