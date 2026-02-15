<?php

use App\Models\Mesa;
use Livewire\Component;

new class extends Component
{
    public $mesas = [];
    public $mostrarModal = false;
    public $mesaId = null;
    public $name = '';
    public $capacity = 2;
    public $status = 'libre';
    public $sort_order = 0;

    protected $rules = [
        'name' => 'required|string|max:255',
        'capacity' => 'required|integer|min:1|max:20',
        'status' => 'required|in:libre,ocupada,reservada',
    ];

    public function mount()
    {
        $this->cargarMesas();
    }

    public function cargarMesas()
    {
        $this->mesas = Mesa::orderBy('sort_order')->orderBy('name')->get();
    }

    public function abrirCrear()
    {
        $this->reset(['mesaId', 'name', 'capacity', 'status', 'sort_order']);
        $this->name = '';
        $this->capacity = 2;
        $this->status = 'libre';
        $this->sort_order = Mesa::max('sort_order') + 1;
        $this->mostrarModal = true;
    }

    public function abrirEditar($id)
    {
        $mesa = Mesa::findOrFail($id);
        $this->mesaId = $mesa->id;
        $this->name = $mesa->name;
        $this->capacity = $mesa->capacity;
        $this->status = $mesa->status;
        $this->sort_order = $mesa->sort_order;
        $this->mostrarModal = true;
    }

    public function cerrarModal()
    {
        $this->mostrarModal = false;
        $this->resetValidation();
    }

    public function guardar()
    {
        $this->validate();
        if ($this->mesaId) {
            $mesa = Mesa::findOrFail($this->mesaId);
            $mesa->update([
                'name' => $this->name,
                'capacity' => (int) $this->capacity,
                'status' => $this->status,
                'sort_order' => (int) $this->sort_order,
            ]);
            session()->flash('message', 'Mesa actualizada.');
        } else {
            Mesa::create([
                'name' => $this->name,
                'capacity' => (int) $this->capacity,
                'status' => $this->status,
                'sort_order' => (int) $this->sort_order,
            ]);
            session()->flash('message', 'Mesa creada.');
        }
        $this->cargarMesas();
        $this->cerrarModal();
    }
};
?>

<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-stone-800">Mesas</h1>
        <button wire:click="abrirCrear" type="button" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium">
            Nueva mesa
        </button>
    </div>

    @if (session('message'))
        <p class="mb-4 text-sm text-green-600 bg-green-50 px-4 py-2 rounded-lg">{{ session('message') }}</p>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-stone-200 overflow-hidden">
        <table class="min-w-full divide-y divide-stone-200">
            <thead class="bg-stone-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Nombre</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Capacidad</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Estado</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-stone-500 uppercase">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse($mesas as $mesa)
                    <tr class="hover:bg-stone-50">
                        <td class="px-6 py-4 font-medium text-stone-800">{{ $mesa->name }}</td>
                        <td class="px-6 py-4 text-stone-600">{{ $mesa->capacity }} personas</td>
                        <td class="px-6 py-4">
                            @if($mesa->status === 'libre')
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Libre</span>
                            @elseif($mesa->status === 'ocupada')
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">Ocupada</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-800">Reservada</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button wire:click="abrirEditar({{ $mesa->id }})" type="button" class="text-amber-600 hover:text-amber-700 font-medium text-sm">Editar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-stone-500">Aún no hay mesas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-stone-900/60" wire:click="cerrarModal"></div>
                <div class="relative bg-white rounded-xl shadow-xl max-w-md w-full p-6">
                    <h2 class="text-lg font-bold text-stone-800 mb-4">{{ $mesaId ? 'Editar mesa' : 'Nueva mesa' }}</h2>
                    <form wire:submit="guardar" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Nombre</label>
                            <input type="text" wire:model="name" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500" placeholder="Ej: Mesa 1, Barra">
                            @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Capacidad (personas)</label>
                            <input type="number" wire:model="capacity" min="1" max="20" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            @error('capacity') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Estado</label>
                            <select wire:model="status" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="libre">Libre</option>
                                <option value="ocupada">Ocupada</option>
                                <option value="reservada">Reservada</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Orden</label>
                            <input type="number" wire:model="sort_order" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium">Guardar</button>
                            <button type="button" wire:click="cerrarModal" class="px-4 py-2 bg-stone-200 text-stone-700 rounded-lg hover:bg-stone-300 font-medium">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
