<?php

namespace App\Models;

use App\Enums\StockTransferStatus;
use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class StockTransfer extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'from_branch_id',
        'to_branch_id',
        'status',
        'total_value',
        'requested_by',
        'decided_by',
        'decided_at',
        'reason',
        'received_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => StockTransferStatus::class,
            'total_value' => 'decimal:2',
            'decided_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /**
     * Kode transfer berurutan per bulan: TR-YYYYMM-NNN.
     */
    public static function nextCode(?CarbonInterface $at = null): string
    {
        $at = $at ? Carbon::instance($at) : now();
        $prefix = 'TR-'.$at->format('Ym').'-';

        $last = static::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');

        $sequence = $last === null ? 1 : ((int) substr((string) $last, -3)) + 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }
}
