<?php

namespace App\Models;

use App\Enums\ItemUnit;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name', 'unit', 'package_qty', 'package_price', 'min_stock', 'is_active',
    ];

    protected $casts = [
        'unit' => ItemUnit::class,
        'package_qty' => 'decimal:3',
        'package_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'min_stock' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    protected static function booted()
    {
        static::saving(function (self $item) {
            $item->recalculateUnitPrice();
        });
    }

    public function recalculateUnitPrice(): void
    {
        if ($this->package_qty > 0) {
            $this->unit_price = $this->package_price / $this->package_qty;
        } else {
            $this->unit_price = 0;
        }
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(BranchItemStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
