<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class ActivityQuery
{
    public static function build(Request $request, ?User $user = null): Builder
    {
        $user ??= $request->user();

        $query = ActivityLog::query()->visibleTo($user)->with('user');

        $from = (string) $request->input('from', '');
        if ($from !== '' && Carbon::hasFormat($from, 'Y-m-d')) {
            $query->whereDate('created_at', '>=', $from);
        }

        $to = (string) $request->input('to', '');
        if ($to !== '' && Carbon::hasFormat($to, 'Y-m-d')) {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($user->role === 'admin') {
            $userId = $request->integer('user_id');
            if ($userId > 0) {
                $query->where('user_id', $userId);
            }
        }

        $subjectType = (string) $request->input('subject_type', '');
        if (array_key_exists($subjectType, ActivityLog::subjectLabels())) {
            $query->where('subject_type', $subjectType);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @return array<string, callable(ActivityLog): mixed>
     */
    public static function columns(): array
    {
        return [
            'Waktu' => fn (ActivityLog $log) => $log->created_at?->format('Y-m-d H:i:s'),
            'Pengguna' => fn (ActivityLog $log) => $log->user?->name ?? '-',
            'Peran' => fn (ActivityLog $log) => $log->user?->roleLabel() ?? '-',
            'Aksi' => fn (ActivityLog $log) => $log->actionLabel(),
            'Model' => fn (ActivityLog $log) => $log->subjectLabel(),
            'ID Model' => fn (ActivityLog $log) => $log->subject_id ?? '-',
            'Deskripsi' => fn (ActivityLog $log) => $log->description,
            'IP' => fn (ActivityLog $log) => $log->ip,
            'Perubahan' => fn (ActivityLog $log) => $log->changesSummary(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function filters(Request $request, User $user): array
    {
        $filters = [];

        foreach (['from', 'to'] as $key) {
            $value = (string) $request->input($key, '');
            if ($value !== '' && Carbon::hasFormat($value, 'Y-m-d')) {
                $filters[$key] = $value;
            }
        }

        if ($user->role === 'admin') {
            $userId = $request->integer('user_id');
            if ($userId > 0) {
                $filters['user_id'] = (string) $userId;
            }
        }

        $subjectType = (string) $request->input('subject_type', '');
        if (array_key_exists($subjectType, ActivityLog::subjectLabels())) {
            $filters['subject_type'] = $subjectType;
        }

        return $filters;
    }

    /**
     * @return array<int, string>
     */
    public static function users(): array
    {
        return User::query()->orderBy('name')->pluck('name', 'id')->all();
    }
}
