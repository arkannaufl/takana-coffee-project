<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'branch_id',
        'shift_schedule_id',
        'leave_request_id',
        'work_date',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_distance_m',
        'check_in_attachment_id',
        'check_in_reason',
        'check_out_at',
        'check_out_distance_m',
        'check_out_attachment_id',
        'check_out_reason',
        'status',
        'is_auto_checkout',
        'late_minutes',
        'early_minutes',
        'balance_days',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'check_in_lat' => 'decimal:7',
            'check_in_lng' => 'decimal:7',
            'check_in_distance_m' => 'decimal:2',
            'check_out_distance_m' => 'decimal:2',
            'is_auto_checkout' => 'boolean',
            'late_minutes' => 'integer',
            'early_minutes' => 'integer',
            'balance_days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function shiftSchedule(): BelongsTo
    {
        return $this->belongsTo(ShiftSchedule::class);
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    public function checkInAttachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'check_in_attachment_id');
    }

    public function checkOutAttachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class, 'check_out_attachment_id');
    }
}
