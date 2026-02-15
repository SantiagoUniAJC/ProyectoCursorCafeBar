<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mesa extends Model
{
    protected $table = 'mesas';

    protected $fillable = ['name', 'capacity', 'status', 'sort_order'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'mesa_id');
    }

    public function openOrder(): ?Order
    {
        return $this->orders()->where('status', 'abierto')->first();
    }
}
