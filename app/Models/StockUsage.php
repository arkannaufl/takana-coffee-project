<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class StockUsage extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'branch_id',
        'usage_date',
        'submitted_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
        ];
    }

    /**
     * Kode pemakaian berurutan per bulan: SU-YYYYMM-NNN.
     */
    public static function nextCode(?CarbonInterface $at = null): string
    {
        $at = $at ? Carbon::instance($at) : now();
        $prefix = 'SU-'.$at->format('Ym').'-';

        $last = static::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');

        $sequence = $last === null ? 1 : ((int) substr((string) $last, -3)) + 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockUsageItem::class);
    }

    public function totalValue(): float
    {
        return round((float) $this->items->sum('subtotal'), 2);
    }
}
