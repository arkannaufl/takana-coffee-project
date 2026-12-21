<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'crosses_midnight',
    ];

    protected function casts(): array
    {
        return [
            'crosses_midnight' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ShiftSchedule::class);
    }
}
