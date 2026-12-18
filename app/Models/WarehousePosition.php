<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class WarehousePosition extends Model
{
    protected $fillable = [
        'warehouse_position',
        'started',
        'quantity',
    ];

    protected $casts = [
        'started' => 'boolean',
        'quantity' => 'integer',
    ];

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    // Somma alla quantità esistente. Non si usa increment() perché in SQL NULL + n = NULL
    public function addQuantity(int $amount): void
    {
        static::whereKey($this->getKey())->update([
            'quantity' => DB::raw('COALESCE(quantity, 0) + ' . $amount),
        ]);

        $this->refresh();
    }
}
