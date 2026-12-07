<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'name',
        'category',
        'unit',
        'quantity',
        'minimum_quantity',
        'unit_price',
        'notes',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'minimum_quantity' => 'float',
            'unit_price' => 'float',
        ];
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->minimum_quantity;
    }

    public function stockStatusLabel(): string
    {
        if ($this->isOutOfStock()) {
            return 'Stok Habis';
        }

        return $this->isLowStock() ? 'Stok Menipis' : 'Tersedia';
    }

    public function totalValue(): float
    {
        return $this->quantity * $this->unit_price;
    }

    public function code(): string
    {
        return 'INV-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return asset('storage/'.$this->image_path);
    }
}
