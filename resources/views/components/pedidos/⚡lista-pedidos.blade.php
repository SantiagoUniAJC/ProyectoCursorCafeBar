<?php

use App\Models\Mesa;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use Livewire\Component;

new class extends Component
{
    public $pedidos = [];
    public $vista = 'lista'; // lista | nuevo | gestionar
    public $mesa_id = '';
    public $orderId = null;
    public $pedido = null; // Order con items para vista gestionar
    public $producto_id = '';
    public $cantidad = 1;
    public $productos = [];
    public $mostrarLiquidacion = false;
    public $metodo_pago = 'efectivo'; // efectivo, tarjeta, otro

    protected $rulesNuevo = ['mesa_id' => 'required|exists:mesas,id'];
    protected $rulesLinea = ['producto_id' => 'required|exists:products,id', 'cantidad' => 'required|integer|min:1'];

    public function mount()
    {
        $this->cargarPedidos();
    }

    public function cargarPedidos()
    {
        $this->pedidos = Order::with(['mesa', 'items.product'])->latest()->take(50)->get();
    }

    public function getMesasDisponiblesProperty()
    {
        return Mesa::orderBy('sort_order')->orderBy('name')->get()->map(function ($mesa) {
            $ordenAbierta = $mesa->orders()->where('status', 'abierto')->first();
            return [
                'id' => $mesa->id,
                'name' => $mesa->name,
                'tiene_abierto' => (bool) $ordenAbierta,
                'order_id' => $ordenAbierta?->id,
            ];
        });
    }

    public function irANuevo()
    {
        $this->vista = 'nuevo';
        $this->mesa_id = '';
    }

    public function cancelarNuevo()
    {
        $this->vista = 'lista';
        $this->reset(['mesa_id']);
    }

    public function crearPedido()
    {
        $this->validate($this->rulesNuevo);
        $mesa = Mesa::findOrFail($this->mesa_id);
        if ($mesa->openOrder()) {
            session()->flash('error', 'Esta mesa ya tiene un pedido abierto.');
            return;
        }
        $order = Order::create([
            'mesa_id' => $mesa->id,
            'user_id' => auth()->id(),
            'status' => 'abierto',
            'subtotal' => 0,
            'total' => 0,
        ]);
        $mesa->update(['status' => 'ocupada']);
        $this->vista = 'gestionar';
        $this->orderId = $order->id;
        $this->cargarPedido();
        $this->cargarPedidos();
        session()->flash('message', 'Pedido creado. Añade líneas.');
    }

    public function gestionar($id)
    {
        $this->orderId = (int) $id;
        $this->cargarPedido();
        if (!$this->pedido || $this->pedido->status !== 'abierto') {
            session()->flash('error', 'Pedido no encontrado o ya cerrado.');
            $this->volverALista();
            return;
        }
        $this->vista = 'gestionar';
        $this->reset(['producto_id', 'cantidad']);
    }

    public function cargarPedido()
    {
        $this->pedido = $this->orderId ? Order::with(['mesa', 'items.product'])->find($this->orderId) : null;
        $this->productos = Product::where('is_available', true)->with('category')->orderBy('category_id')->orderBy('name')->get();
    }

    public function volverALista()
    {
        $this->vista = 'lista';
        $this->orderId = null;
        $this->pedido = null;
        $this->cargarPedidos();
    }

    public function anadirLinea()
    {
        $this->validate($this->rulesLinea);
        $order = Order::findOrFail($this->orderId);
        if ($order->status !== 'abierto') {
            return;
        }
        $producto = Product::findOrFail($this->producto_id);
        $qty = (int) $this->cantidad;
        $unit = $producto->price;
        $subtotal = round($unit * $qty, 2);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $producto->id,
            'quantity' => $qty,
            'unit_price' => $unit,
            'subtotal' => $subtotal,
        ]);
        $order->recalculateTotals();
        $this->cargarPedido();
        $this->reset(['producto_id', 'cantidad']);
        $this->cantidad = 1;
    }

    public function quitarLinea($itemId)
    {
        $item = OrderItem::where('order_id', $this->orderId)->findOrFail($itemId);
        $item->delete();
        Order::findOrFail($this->orderId)->recalculateTotals();
        $this->cargarPedido();
    }

    public function abrirLiquidacion()
    {
        $this->cargarPedido();
        if (!$this->pedido || $this->pedido->status !== 'abierto') {
            return;
        }
        $this->mostrarLiquidacion = true;
        $this->metodo_pago = 'efectivo';
    }

    public function cerrarModalLiquidacion()
    {
        $this->mostrarLiquidacion = false;
    }

    public function liquidarYCerrarMesa()
    {
        $order = Order::with('items')->findOrFail($this->orderId);
        if ($order->status !== 'abierto') {
            $this->cerrarModalLiquidacion();
            return;
        }
        // Descontar del inventario (stock actual) las cantidades vendidas en este pedido
        foreach ($order->items as $item) {
            Stock::subtract($item->product_id, $item->quantity);
        }
        $total = $order->total;
        $notes = trim(($order->notes ? $order->notes . "\n" : '') . 'Pago: ' . $this->metodo_pago);
        $order->update([
            'status' => 'cerrado',
            'closed_at' => now(),
            'notes' => $notes,
        ]);
        if ($order->mesa_id) {
            Mesa::where('id', $order->mesa_id)->update(['status' => 'libre']);
        }
        $this->mostrarLiquidacion = false;
        $this->volverALista();
        session()->flash('message', 'Mesa cerrada. Total liquidado: ' . number_format($total, 2) . ' € (' . $this->metodo_pago . ').');
    }
};
?>

<div>
    @if ($vista === 'lista')
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-stone-800">Pedidos</h1>
            <button wire:click="irANuevo" type="button" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium">
                Nuevo pedido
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">#</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Mesa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Fecha</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-stone-500 uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse($pedidos as $pedido)
                        <tr class="hover:bg-stone-50">
                            <td class="px-6 py-4 font-medium text-stone-800">{{ $pedido->id }}</td>
                            <td class="px-6 py-4 text-stone-600">{{ $pedido->mesa?->name ?? '—' }}</td>
                            <td class="px-6 py-4">
                                @if($pedido->status === 'abierto')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Abierto</span>
                                @elseif($pedido->status === 'cerrado')
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Cerrado</span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Cancelado</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-medium text-stone-800">{{ number_format($pedido->total, 2) }} €</td>
                            <td class="px-6 py-4 text-stone-600">{{ $pedido->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-6 py-4 text-right">
                                @if($pedido->status === 'abierto')
                                    <button wire:click="gestionar({{ $pedido->id }})" type="button" class="text-amber-600 hover:text-amber-700 font-medium text-sm">Gestionar</button>
                                @else
                                    <span class="text-stone-400 text-sm">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-stone-500">No hay pedidos. Crea uno con «Nuevo pedido».</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($vista === 'nuevo')
        <div class="max-w-md">
            <h1 class="text-2xl font-bold text-stone-800 mb-6">Nuevo pedido</h1>
            @if (session('error'))
                <p class="mb-4 text-sm text-red-600 bg-red-50 px-4 py-2 rounded-lg">{{ session('error') }}</p>
            @endif
            <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
                <form wire:submit="crearPedido" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Mesa</label>
                        <select wire:model="mesa_id" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="">Selecciona una mesa</option>
                            @foreach($this->mesasDisponibles as $m)
                                @if($m['tiene_abierto'])
                                    <option value="{{ $m['id'] }}" disabled>{{ $m['name'] }} (tiene pedido abierto)</option>
                                @else
                                    <option value="{{ $m['id'] }}">{{ $m['name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                        @error('mesa_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>
                    <div class="flex gap-2 pt-2">
                        <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium border border-amber-800 shadow-sm">Crear pedido</button>
                        <button type="button" wire:click="cancelarNuevo" class="px-4 py-2 bg-stone-200 text-stone-800 border border-stone-400 rounded-lg hover:bg-stone-300 font-medium">Cancelar</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($vista === 'gestionar' && $pedido)
        <div class="mb-6 flex items-center justify-between">
            <div>
                <button type="button" wire:click="volverALista" class="inline-flex items-center gap-1 px-3 py-1.5 mb-1 text-sm font-medium text-stone-700 bg-stone-200 border border-stone-300 rounded-lg hover:bg-stone-300 hover:border-stone-400">
                    ← Volver al listado
                </button>
                <h1 class="text-2xl font-bold text-stone-800">Pedido #{{ $pedido->id }} — {{ $pedido->mesa?->name ?? 'Sin mesa' }}</h1>
            </div>
            <button type="button" wire:click="abrirLiquidacion" class="px-4 py-2 bg-green-700 text-white rounded-lg hover:bg-green-800 font-medium border border-green-800 shadow-sm">
                Cerrar mesa / Liquidar
            </button>
        </div>

        @if (session('message'))
            <p class="mb-4 text-sm text-green-600 bg-green-50 px-4 py-2 rounded-lg">{{ session('message') }}</p>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="bg-white rounded-xl shadow-sm border border-stone-200 overflow-hidden">
                <h2 class="px-6 py-3 bg-stone-50 font-medium text-stone-800 border-b border-stone-200">Líneas del pedido</h2>
                @if($pedido->items->isEmpty())
                    <p class="px-6 py-8 text-stone-500 text-center">Sin líneas. Añade productos abajo.</p>
                @else
                    <table class="min-w-full divide-y divide-stone-200">
                        <thead class="bg-stone-50">
                            <tr>
                                <th class="px-6 py-2 text-left text-xs font-medium text-stone-500 uppercase">Producto</th>
                                <th class="px-6 py-2 text-right text-xs font-medium text-stone-500 uppercase">Cant.</th>
                                <th class="px-6 py-2 text-right text-xs font-medium text-stone-500 uppercase">P. unit.</th>
                                <th class="px-6 py-2 text-right text-xs font-medium text-stone-500 uppercase">Subtotal</th>
                                <th class="px-6 py-2 w-16"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach($pedido->items as $item)
                                <tr class="hover:bg-stone-50">
                                    <td class="px-6 py-3 font-medium text-stone-800">{{ $item->product?->name ?? '—' }}</td>
                                    <td class="px-6 py-3 text-right text-stone-600">{{ $item->quantity }}</td>
                                    <td class="px-6 py-3 text-right text-stone-600">{{ number_format($item->unit_price, 2) }} €</td>
                                    <td class="px-6 py-3 text-right font-medium text-stone-800">{{ number_format($item->subtotal, 2) }} €</td>
                                    <td class="px-6 py-3">
                                        <button type="button" wire:click="quitarLinea({{ $item->id }})" wire:confirm="¿Quitar esta línea?" class="text-red-600 hover:text-red-700 text-sm">Quitar</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                <div class="px-6 py-4 bg-amber-50 border-t border-stone-200">
                    <p class="text-lg font-bold text-stone-800">Total: {{ number_format($pedido->total, 2) }} €</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-stone-200 p-6">
                <h2 class="font-medium text-stone-800 mb-4">Añadir línea</h2>
                <form wire:submit="anadirLinea" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Producto</label>
                        <select wire:model="producto_id" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="">Selecciona producto</option>
                            @foreach($productos as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} — {{ number_format($p->price, 2) }} €</option>
                            @endforeach
                        </select>
                        @error('producto_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1">Cantidad</label>
                        <input type="number" wire:model="cantidad" min="1" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        @error('cantidad') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="w-full px-4 py-3 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium border-2 border-amber-700 shadow-md hover:shadow-lg transition">
                        Añadir al pedido
                    </button>
                </form>
            </div>
        </div>

        {{-- Modal Liquidación: cerrar mesa y total a pagar --}}
        @if ($mostrarLiquidacion && $pedido)
            <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="fixed inset-0 bg-stone-900/60" wire:click="cerrarModalLiquidacion"></div>
                    <div class="relative bg-white rounded-xl shadow-xl max-w-lg w-full p-6 border-2 border-stone-200">
                        <h2 class="text-xl font-bold text-stone-800 border-b border-stone-200 pb-3 mb-4">Cerrar mesa — Liquidación</h2>
                        <p class="text-stone-600 text-sm mb-2">Pedido #{{ $pedido->id }} · {{ $pedido->mesa?->name ?? 'Sin mesa' }}</p>
                        @if($pedido->items->isNotEmpty())
                            <div class="max-h-48 overflow-y-auto border border-stone-200 rounded-lg mb-4">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-stone-50 sticky top-0">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-medium text-stone-600">Producto</th>
                                            <th class="px-3 py-2 text-right font-medium text-stone-600">Cant.</th>
                                            <th class="px-3 py-2 text-right font-medium text-stone-600">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-stone-100">
                                        @foreach($pedido->items as $item)
                                            <tr>
                                                <td class="px-3 py-2 text-stone-800">{{ $item->product?->name ?? '—' }}</td>
                                                <td class="px-3 py-2 text-right text-stone-600">{{ $item->quantity }}</td>
                                                <td class="px-3 py-2 text-right font-medium text-stone-800">{{ number_format($item->subtotal, 2) }} €</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-stone-500 text-sm mb-4">Sin consumiciones.</p>
                        @endif
                        <div class="bg-amber-50 border-2 border-amber-200 rounded-lg px-4 py-4 mb-4">
                            <p class="text-sm font-medium text-stone-600 mb-0.5">Total a pagar</p>
                            <p class="text-2xl font-bold text-stone-900">{{ number_format($pedido->total, 2) }} €</p>
                        </div>
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-stone-700 mb-1">Forma de pago</label>
                            <select wire:model="metodo_pago" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-stone-800 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="efectivo">Efectivo</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" wire:click="liquidarYCerrarMesa" class="flex-1 px-4 py-3 bg-green-700 text-white rounded-lg hover:bg-green-800 font-medium border border-green-800 shadow-sm">
                                Liquidar y cerrar mesa
                            </button>
                            <button type="button" wire:click="cerrarModalLiquidacion" class="px-4 py-3 bg-stone-200 text-stone-800 border border-stone-400 rounded-lg hover:bg-stone-300 font-medium">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
