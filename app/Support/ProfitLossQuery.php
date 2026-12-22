<?php

namespace App\Support;

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Laba rugi sederhana dari transaksi kas final: masuk = pendapatan,
 * keluar = beban. Draft tidak pernah masuk laporan.
 */
class ProfitLossQuery
{
    /**
     * @return array{period: string, rows: array<int, array<string, string>>, income: string, expense: string, net: string, by_category: array<int, array<string, string>>}
     */
    public static function build(Request $request): array
    {
        $period = $request->string('period')->toString() === 'bulanan' ? 'bulanan' : 'harian';
        $from = $request->string('from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('to')->toString() ?: now()->toDateString();
        $accountId = $request->filled('cash_account_id') ? $request->integer('cash_account_id') : null;

        $mutations = CashTransaction::query()
            ->select('type', 'date', DB::raw('SUM(amount) as total'))
            ->where('status', CashTransactionStatus::Final->value)
            ->when($accountId !== null, fn ($q) => $q->where('cash_account_id', $accountId))
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->groupBy('type', 'date')
            ->get();

        $buckets = [];

        foreach ($mutations as $mutation) {
            $date = $mutation->date instanceof \DateTimeInterface
                ? $mutation->date->format('Y-m-d')
                : substr((string) $mutation->date, 0, 10);

            $label = $period === 'bulanan' ? substr($date, 0, 7) : $date;
            $type = $mutation->type instanceof CashTransactionType
                ? $mutation->type->value
                : (string) $mutation->type;

            $buckets[$label][$type] = ($buckets[$label][$type] ?? 0.0) + (float) $mutation->total;
        }

        ksort($buckets);

        $rows = [];
        $income = 0.0;
        $expense = 0.0;

        foreach ($buckets as $label => $types) {
            $masuk = $types['masuk'] ?? 0.0;
            $keluar = $types['keluar'] ?? 0.0;

            $income += $masuk;
            $expense += $keluar;

            $rows[] = [
                'label' => (string) $label,
                'masuk' => self::format($masuk),
                'keluar' => self::format($keluar),
                'net' => self::format($masuk - $keluar),
            ];
        }

        return [
            'period' => $period,
            'rows' => $rows,
            'income' => self::format($income),
            'expense' => self::format($expense),
            'net' => self::format($income - $expense),
            'by_category' => self::byCategory($from, $to, $accountId),
        ];
    }

    /**
     * Total pengeluaran per kategori; kategori tanpa transaksi tidak ditampilkan.
     *
     * @return array<int, array<string, string>>
     */
    private static function byCategory(string $from, string $to, ?int $accountId = null): array
    {
        $rows = CashTransaction::query()
            ->select('expense_category_id', DB::raw('SUM(amount) as total'))
            ->with('expenseCategory:id,code,name')
            ->where('status', CashTransactionStatus::Final->value)
            ->where('type', 'keluar')
            ->whereNotNull('expense_category_id')
            ->when($accountId !== null, fn ($q) => $q->where('cash_account_id', $accountId))
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->groupBy('expense_category_id')
            ->get()
            ->sortByDesc(fn ($row) => (float) $row->total)
            ->values();

        return $rows->map(fn ($row): array => [
            'code' => $row->expenseCategory?->code ?? '-',
            'name' => $row->expenseCategory?->name ?? '-',
            'total' => self::format((float) $row->total),
        ])->all();
    }

    private static function format(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
