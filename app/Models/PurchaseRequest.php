<?php

namespace App\Models;

use App\Enums\PurchaseStatus;
use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

class PurchaseRequest extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'branch_id',
        'requested_by',
        'status',
        'total_requested',
        'total_approved',
        'needed_at',
        'submitted_at',
        'received_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'total_requested' => 'decimal:2',
            'total_approved' => 'decimal:2',
            'needed_at' => 'date',
            'submitted_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    /**
     * Kode pengajuan berurutan per bulan: PR-YYYYMM-NNN.
     */
    public static function nextCode(?CarbonInterface $at = null): string
    {
        $at = $at ? Carbon::instance($at) : now();
        $prefix = 'PR-'.$at->format('Ym').'-';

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

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(PurchaseDecision::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function cashTransaction(): MorphOne
    {
        return $this->morphOne(CashTransaction::class, 'source');
    }
}
