<?php

namespace App\Models;

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CashTransaction extends Model
{
    use LogsActivity;

    protected $fillable = [
        'date',
        'type',
        'cash_account_id',
        'expense_category_id',
        'amount',
        'status',
        'source_type',
        'source_id',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'type' => CashTransactionType::class,
            'amount' => 'decimal:2',
            'status' => CashTransactionStatus::class,
            'confirmed_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }

    public function expenseCategory(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
