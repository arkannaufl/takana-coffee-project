<?php

namespace App\Models;

use App\Enums\PurchaseDecisionAction;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class PurchaseDecision extends Model
{
    use LogsActivity;

    protected $fillable = [
        'purchase_request_id',
        'actor_id',
        'action',
        'amount_approved',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'action' => PurchaseDecisionAction::class,
            'amount_approved' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new RuntimeException('Keputusan pembelian tidak dapat diubah.'));
        static::deleting(fn () => throw new RuntimeException('Keputusan pembelian tidak dapat dihapus.'));
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
