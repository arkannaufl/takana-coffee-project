<?php

namespace App\Support;

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan arus kas harian per akun.
 *
 * Satu query agregat untuk tabel, export, dan total — supaya angka tidak
 * mungkin berbeda antar tampilan. Saldo berjalan dihitung di PHP karena
 * agregasi SQL tidak menyediakan window sum yang portabel.
 */
class CashFlowQuery
{
    /**
     * @return Collection<int, array{date: string, account: CashAccount, masuk: string, keluar: string, saldo: string}>
     */
    public static function build(Request $request): Collection
    {
        $from = self::date($request, 'from');
        $to = self::date($request, 'to');
        $accountId = $request->filled('cash_account_id') ? $request->integer('cash_account_id') : null;

        $accounts = CashAccount::query()
            ->when($accountId !== null, fn ($q) => $q->whereKey($accountId))
            ->orderBy('name')
            ->get();

        if ($accounts->isEmpty()) {
            return collect();
        }

        // Saldo awal per akun: opening balance bila tanggalnya sudah lewat batas bawah rentang.
        $opening = [];

        foreach ($accounts as $account) {
            $eligible = $from === null || $account->opening_date === null || $account->opening_date->toDateString() <= $from;

            $opening[$account->id] = $eligible ? (float) $account->opening_balance : 0.0;
        }

        // Mutasi sebelum rentang tetap memengaruhi saldo berjalan baris pertama.
        if ($from !== null) {
            foreach (self::mutationSums($accounts->pluck('id')->all(), null, $from, inclusive: false) as $perAccount) {
                foreach ($perAccount as $accountIdKey => $sums) {
                    $opening[$accountIdKey] = ($opening[$accountIdKey] ?? 0.0) + $sums['masuk'] - $sums['keluar'];
                }
            }
        }

        $mutations = self::mutationSums($accounts->pluck('id')->all(), $from, $to, inclusive: true);

        $byAccount = $accounts->keyBy('id');
        $rows = collect();

        $dates = CashTransaction::query()
            ->whereIn('cash_account_id', $accounts->pluck('id')->all())
            ->where('status', CashTransactionStatus::Final->value)
            ->when($from !== null, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('date', '<=', $to))
            ->orderBy('date')
            ->pluck('date')
            ->map(fn ($date) => $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : substr((string) $date, 0, 10))
            ->unique()
            ->values();

        $running = $opening;

        foreach ($dates as $date) {
            foreach ($accounts as $account) {
                $sums = $mutations[$date][$account->id] ?? null;

                if ($sums === null) {
                    continue;
                }

                $running[$account->id] = ($running[$account->id] ?? 0.0) + $sums['masuk'] - $sums['keluar'];

                $rows->push([
                    'date' => $date,
                    'account' => $byAccount[$account->id],
                    'masuk' => self::format($sums['masuk']),
                    'keluar' => self::format($sums['keluar']),
                    'saldo' => self::format($running[$account->id]),
                ]);
            }
        }

        return $rows->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{masuk: string, keluar: string, saldo_akhir: string}
     */
    public static function totals(Collection $rows): array
    {
        $masuk = 0.0;
        $keluar = 0.0;

        foreach ($rows as $row) {
            $masuk += (float) $row['masuk'];
            $keluar += (float) $row['keluar'];
        }

        $saldoAkhir = 0.0;

        foreach ($rows->groupBy('account.id') as $group) {
            $saldoAkhir += (float) $group->last()['saldo'];
        }

        return [
            'masuk' => self::format($masuk),
            'keluar' => self::format($keluar),
            'saldo_akhir' => self::format($saldoAkhir),
        ];
    }

    /**
     * Total mutasi per tanggal per akun.
     *
     * @param  array<int, int>  $accountIds
     * @return array<string, array<int, array{masuk: float, keluar: float}>>
     */
    private static function mutationSums(array $accountIds, ?string $from, ?string $to, bool $inclusive): array
    {
        $rows = CashTransaction::query()
            ->select('cash_account_id', 'type', 'date', DB::raw('SUM(amount) as total'))
            ->whereIn('cash_account_id', $accountIds)
            ->where('status', CashTransactionStatus::Final->value)
            ->when($from !== null, fn ($q) => $q->whereDate('date', $inclusive ? '>=' : '<', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('date', $inclusive ? '<=' : '<', $to))
            ->groupBy('cash_account_id', 'type', 'date')
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $date = $row->date instanceof \DateTimeInterface ? $row->date->format('Y-m-d') : substr((string) $row->date, 0, 10);
            $type = $row->type instanceof CashTransactionType ? $row->type->value : (string) $row->type;

            $result[$date][(int) $row->cash_account_id][$type] = (float) $row->total;
        }

        $normalized = [];

        foreach ($result as $date => $perAccount) {
            foreach ($perAccount as $accountId => $types) {
                $normalized[$date][$accountId] = [
                    'masuk' => $types['masuk'] ?? 0.0,
                    'keluar' => $types['keluar'] ?? 0.0,
                ];
            }
        }

        return $normalized;
    }

    private static function date(Request $request, string $key): ?string
    {
        $value = $request->string($key)->toString();

        return $value === '' ? null : $value;
    }

    private static function format(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
