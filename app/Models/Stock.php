<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    protected $fillable = ['product_id', 'quantity'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Añadir cantidad al stock (entrada por compra) */
    public static function add(int $productId, int $quantity): void
    {
        $stock = self::firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 0]
        );
        $stock->increment('quantity', $quantity);
    }

    /** Descontar cantidad del stock (salida por venta/cierre mesa) */
    public static function subtract(int $productId, int $quantity): void
    {
        $stock = self::firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 0]
        );
        $stock->decrement('quantity', $quantity);
    }
}
