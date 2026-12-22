<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchItemStock extends Model
{
    use LogsActivity;

    protected $fillable = [
        'branch_id',
        'item_id',
        'min_stock',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:3',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function effectiveMinStock(): float
    {
        return (float) ($this->min_stock ?? $this->item?->min_stock ?? 0);
    }
}
