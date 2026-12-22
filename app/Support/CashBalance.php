<?php

namespace App\Support;

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Saldo kas tidak disimpan di kolom cache: selalu dihitung dari saldo awal
 * ditambah kas masuk final dikurangi kas keluar final.
 */
class CashBalance
{
    public static function balanceFor(int $accountId, ?CarbonInterface $until = null): string
    {
        $account = CashAccount::query()->find($accountId);

        if ($account === null) {
            return self::format(0);
        }

        $until = self::normalize($until);
        $total = (float) self::openingFor($account, $until);

        $sums = self::sums([$account->id], $until)[$account->id] ?? ['masuk' => 0.0, 'keluar' => 0.0];

        return self::format($total + $sums['masuk'] - $sums['keluar']);
    }

    /**
     * @return array<int, array{masuk: string, keluar: string, saldo: string}>
     */
    public static function summary(?CarbonInterface $until = null, ?int $accountId = null): array
    {
        $until = self::normalize($until);

        $accounts = CashAccount::query()
            ->where('is_active', true)
            ->when($accountId !== null, fn ($q) => $q->whereKey($accountId))
            ->orderBy('name')
            ->get();

        if ($accounts->isEmpty()) {
            return [];
        }

        $sums = self::sums($accounts->pluck('id')->all(), $until);

        $result = [];

        foreach ($accounts as $account) {
            $masuk = $sums[$account->id]['masuk'] ?? 0.0;
            $keluar = $sums[$account->id]['keluar'] ?? 0.0;
            $opening = (float) self::openingFor($account, $until);

            $result[$account->id] = [
                'masuk' => self::format($masuk),
                'keluar' => self::format($keluar),
                'saldo' => self::format($opening + $masuk - $keluar),
            ];
        }

        return $result;
    }

    /**
     * Saldo awal hanya dihitung bila tanggal saldo awal tidak melewati batas tanggal.
     */
    private static function openingFor(CashAccount $account, CarbonInterface $until): string
    {
        $openingDate = $account->opening_date;

        if ($openingDate !== null && $openingDate->toDateString() > $until->toDateString()) {
            return '0.00';
        }

        return self::format((float) $account->opening_balance);
    }

    /**
     * @param  array<int, int>  $accountIds
     * @return array<int, array{masuk: float, keluar: float}>
     */
    private static function sums(array $accountIds, CarbonInterface $until): array
    {
        $rows = CashTransaction::query()
            ->select('cash_account_id', 'type', DB::raw('SUM(amount) as total'))
            ->whereIn('cash_account_id', $accountIds)
            ->where('status', CashTransactionStatus::Final->value)
            ->whereDate('date', '<=', $until->toDateString())
            ->groupBy('cash_account_id', 'type')
            ->get();

        $sums = [];

        foreach ($rows as $row) {
            $type = $row->type instanceof CashTransactionType
                ? $row->type->value
                : (string) $row->type;

            $sums[(int) $row->cash_account_id][$type] = (float) $row->total;
        }

        return array_map(
            fn (array $types): array => [
                'masuk' => $types['masuk'] ?? 0.0,
                'keluar' => $types['keluar'] ?? 0.0,
            ],
            $sums,
        );
    }

    private static function normalize(?CarbonInterface $until): CarbonInterface
    {
        return $until === null
            ? now()->startOfDay()
            : Carbon::parse($until->toDateString());
    }

    private static function format(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
