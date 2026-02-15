<?php

use App\Models\Category;
use App\Models\Product;
use Livewire\Component;
use Illuminate\Support\Str;

new class extends Component
{
    public $productos = [];
    public $categorias = [];
    public $mostrarModal = false;
    public $productoId = null;
    public $category_id = '';
    public $name = '';
    public $slug = '';
    public $description = '';
    public $price = '';
    public $is_available = true;
    public $sort_order = 0;

    protected $rules = [
        'category_id' => 'required|exists:categories,id',
        'name' => 'required|string|max:255',
        'slug' => 'required|string|max:255',
        'price' => 'required|numeric|min:0',
        'sort_order' => 'integer',
    ];

    public function mount()
    {
        $this->categorias = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $this->cargarProductos();
    }

    public function cargarProductos()
    {
        $this->productos = Product::with('category')->orderBy('category_id')->orderBy('sort_order')->orderBy('name')->get();
    }

    public function updatedName($value)
    {
        if (!$this->productoId) {
            $this->slug = Str::slug($value);
        }
    }

    public function abrirCrear()
    {
        $this->reset(['productoId', 'category_id', 'name', 'slug', 'description', 'price', 'is_available', 'sort_order']);
        $this->is_available = true;
        $this->category_id = $this->categorias->first()?->id ?? '';
        $this->sort_order = Product::max('sort_order') + 1;
        $this->mostrarModal = true;
    }

    public function abrirEditar($id)
    {
        $p = Product::findOrFail($id);
        $this->productoId = $p->id;
        $this->category_id = $p->category_id;
        $this->name = $p->name;
        $this->slug = $p->slug;
        $this->description = $p->description ?? '';
        $this->price = (string) $p->price;
        $this->is_available = $p->is_available;
        $this->sort_order = $p->sort_order;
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
        $data = [
            'category_id' => (int) $this->category_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description ?: null,
            'price' => (float) str_replace(',', '.', $this->price),
            'is_available' => (bool) $this->is_available,
            'sort_order' => (int) $this->sort_order,
        ];
        if ($this->productoId) {
            Product::findOrFail($this->productoId)->update($data);
            session()->flash('message', 'Producto actualizado.');
        } else {
            Product::create($data);
            session()->flash('message', 'Producto creado.');
        }
        $this->cargarProductos();
        $this->cerrarModal();
    }
};
?>

<div>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-stone-800">Productos</h1>
        <button wire:click="abrirCrear" type="button" class="px-4 py-2 bg-amber-600 text-white rounded-lg hover:bg-amber-700 font-medium">
            Nuevo producto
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
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Categoría</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Precio</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-stone-500 uppercase">Disponible</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-stone-500 uppercase">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200">
                @forelse($productos as $p)
                    <tr class="hover:bg-stone-50">
                        <td class="px-6 py-4 font-medium text-stone-800">{{ $p->name }}</td>
                        <td class="px-6 py-4 text-stone-600">{{ $p->category?->name ?? '—' }}</td>
                        <td class="px-6 py-4 font-medium text-stone-800">{{ number_format($p->price, 2) }} €</td>
                        <td class="px-6 py-4">
                            @if($p->is_available)
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Sí</span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-stone-100 text-stone-600">No</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <button wire:click="abrirEditar({{ $p->id }})" type="button" class="text-amber-600 hover:text-amber-700 font-medium text-sm">Editar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-stone-500">No hay productos. Crea categorías primero y luego añade productos.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($mostrarModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-stone-900/60" wire:click="cerrarModal"></div>
                <div class="relative bg-white rounded-xl shadow-xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
                    <h2 class="text-lg font-bold text-stone-800 mb-4">{{ $productoId ? 'Editar producto' : 'Nuevo producto' }}</h2>
                    <form wire:submit="guardar" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1">Categoría</label>
                            <select wire:model="category_id" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                                <option value="">Selecciona categoría</option>
                                @foreach($categorias as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>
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
                            <label class="block text-sm font-medium text-stone-700 mb-1">Precio (€)</label>
                            <input type="text" wire:model="price" class="w-full rounded-lg border border-stone-300 px-3 py-2 focus:ring-2 focus:ring-amber-500 focus:border-amber-500" placeholder="2.50">
                            @error('price') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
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
                            <input type="checkbox" wire:model="is_available" id="prod_available" class="rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                            <label for="prod_available" class="text-sm text-stone-700">Disponible</label>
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
