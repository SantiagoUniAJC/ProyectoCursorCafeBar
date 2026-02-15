<?php

use App\Models\Category;
use Livewire\Component;
use Illuminate\Support\Str;

new class extends Component
{
    public $categorias = [];
    public $mostrarModal = false;
    public $categoriaId = null;
    public $name = '';
    public $slug = '';
    public $description = '';
    public $sort_order = 0;
    public $is_active = true;

    protected $rules = [
        'name' => 'required|string|max:255',
        'slug' => 'required|string|max:255',
        'sort_order' => 'integer',
    ];

    public function mount()
    {
        $this->cargarCategorias();
    }

    public function cargarCategorias()
    {
        $this->categorias = Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get();
    }

    public function updatedName($value)
    {
        if (!$this->categoriaId) {
            $this->slug = Str::slug($value);
        }
    }

    public function abrirCrear()
    {
        $this->reset(['categoriaId', 'name', 'slug', 'description', 'sort_order', 'is_active']);
        $this->is_active = true;
        $this->sort_order = Category::max('sort_order') + 1;
        $this->mostrarModal = true;
    }

    public function abrirEditar($id)
    {
        $cat = Category::findOrFail($id);
        $this->categoriaId = $cat->id;
        $this->name = $cat->name;
        $this->slug = $cat->slug;
        $this->description = $cat->description ?? '';
        $this->sort_order = $cat->sort_order;
        $this->is_active = $cat->is_active;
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
        $this->slug = Str::slug($this->slug);
        if ($this->categoriaId) {
            $cat = Category::findOrFail($this->categoriaId);
            $cat->update([
                'name' => $this->name,
                'slug' => $this->slug,
                'description' => $this->description ?: null,
                'sort_order' => (int) $this->sort_order,
                'is_active' => (bool) $this->is_active,
            ]);
            session()->flash('message', 'Categoría actualizada.');
        } else {
            Category::create([
                'name' => $this->name,
                'slug' => $this->slug,
                'description' => $this->description ?: null,
                'sort_order' => (int) $this->sort_order,
                'is_active' => (bool) $this->is_active,
            ]);
            session()->flash('message', 'Categoría creada.');
        }
        $this->cargarCategorias();
        $this->cerrarModal();
    }
};
?>

<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-stone-800">Categorías</h1>
        <button wire:click="abrirCrear" type="button" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium">
            Nueva categoría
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
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Slug</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Productos</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Activa</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-stone-500 uppercase">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse($categorias as $cat)
                    <tr class="hover:bg-stone-50">
                        <td class="px-6 py-4 font-medium text-stone-800">{{ $cat->name }}</td>
                        <td class="px-6 py-4 text-stone-600">{{ $cat->slug }}</td>
                        <td class="px-6 py-4 text-stone-600">{{ $cat->products_count }}</td>
                        <td class="px-6 py-4">
                            @if($cat->is_active)
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Sí</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-600">No</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button wire:click="abrirEditar({{ $cat->id }})" type="button" class="text-amber-600 hover:text-amber-700 font-medium text-sm">Editar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-stone-500">No hay categorías. Añade algunas para organizar los productos.</td>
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
                    <h2 class="text-lg font-bold text-stone-800 mb-4">{{ $categoriaId ? 'Editar categoría' : 'Nueva categoría' }}</h2>
                    <form wire:submit="guardar" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Nombre</label>
                            <input type="text" wire:model="name" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Slug</label>
                            <input type="text" wire:model="slug" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            @error('slug') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Descripción (opcional)</label>
                            <textarea wire:model="description" rows="2" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Orden</label>
                            <input type="number" wire:model="sort_order" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="checkbox" wire:model="is_active" id="cat_active" class="rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                            <label for="cat_active" class="text-sm text-stone-700">Activa</label>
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
