<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Mesa;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CafeBarSeeder extends Seeder
{
    public function run(): void
    {
        $cafe = Category::create([
            'name' => 'Café',
            'slug' => 'cafe',
            'description' => 'Bebidas calientes',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $bar = Category::create([
            'name' => 'Bar',
            'slug' => 'bar',
            'description' => 'Bebidas y copas',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $comida = Category::create([
            'name' => 'Comida',
            'slug' => 'comida',
            'description' => 'Tapas y raciones',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $productosCafe = [
            ['Café solo', 1.80],
            ['Café con leche', 2.20],
            ['Cortado', 2.00],
            ['Té', 2.50],
            ['Chocolate', 3.00],
        ];
        foreach ($productosCafe as $i => $p) {
            Product::create([
                'category_id' => $cafe->id,
                'name' => $p[0],
                'slug' => Str::slug($p[0]),
                'price' => $p[1],
                'sort_order' => $i + 1,
                'is_available' => true,
            ]);
        }

        $productosBar = [
            ['Cerveza', 2.50],
            ['Vino tinto', 3.00],
            ['Vino blanco', 3.00],
            ['Refresco', 2.00],
            ['Agua', 1.50],
        ];
        foreach ($productosBar as $i => $p) {
            Product::create([
                'category_id' => $bar->id,
                'name' => $p[0],
                'slug' => Str::slug($p[0]),
                'price' => $p[1],
                'sort_order' => $i + 1,
                'is_available' => true,
            ]);
        }

        $productosComida = [
            ['Bocadillo', 4.50],
            ['Tostada', 3.50],
            ['Ensalada', 6.00],
        ];
        foreach ($productosComida as $i => $p) {
            Product::create([
                'category_id' => $comida->id,
                'name' => $p[0],
                'slug' => Str::slug($p[0]),
                'price' => $p[1],
                'sort_order' => $i + 1,
                'is_available' => true,
            ]);
        }

        foreach (['Mesa 1', 'Mesa 2', 'Mesa 3', 'Barra', 'Terraza 1'] as $i => $nombre) {
            Mesa::create([
                'name' => $nombre,
                'capacity' => $i === 3 ? 4 : 2,
                'status' => $i === 0 ? 'ocupada' : 'libre',
                'sort_order' => $i + 1,
            ]);
        }
    }
}
