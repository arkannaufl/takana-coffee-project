<?php

namespace App\Support;

use App\Enums\CashTransactionStatus;
use App\Enums\CashTransactionType;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Audit 12 bulan: akumulasi arus kas + laba rugi satu periode penuh.
 *
 * Tidak ada tabel rekap dan tidak ada rumus saldo kedua — saldo selalu
 * dipinjam dari CashBalance, filter selalu `status = final` seperti arus kas
 * dan laba rugi. Bulan tanpa mutasi tetap muncul sebagai baris bernilai nol;
 * tanpa padding itu audit kehilangan arti.
 */
class AuditQuery
{
    public const BULAN = 12;

    /**
     * Jendela audit: 12 bulan penuh yang berakhir di bulan `period_end`.
     *
     * @return array{start: string, end: string, period_end: string, label: string}
     */
    public static function window(Request $request): array
    {
        $periodEnd = self::periodEnd($request);
        $end = Carbon::createFromFormat('Y-m-d', $periodEnd.'-01')->endOfMonth();
        $start = $end->copy()->startOfMonth()->subMonths(self::BULAN - 1);

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'period_end' => $periodEnd,
            'label' => $start->translatedFormat('M Y').' – '.$end->translatedFormat('M Y'),
        ];
    }

    /**
     * @return array{rows: array<int, array<string, string>>, totals: array<string, string>, window: array<string, string>}
     */
    public static function monthly(Request $request): array
    {
        $window = self::window($request);
        $accountId = self::accountId($request);

        $mutations = self::buckets($request, $window['start'], $window['end'], ['cash_account_id']);

        $labels = [];
        $cursor = Carbon::parse($window['start'])->startOfMonth();

        for ($i = 0; $i < self::BULAN; $i++) {
            $labels[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        // Saldo dipinjam dari CashBalance (yang hanya menghitung akun aktif),
        // lalu dimajukan dengan mutasi akun aktif per bulan. Satu query mutasi
        // untuk seluruh 12 bulan — bukan satu query saldo per bulan.
        $saldoAwal = CashBalance::summary(Carbon::parse($window['start'])->subDay(), $accountId);
        $aktifIds = array_keys($saldoAwal);

        $saldo = 0.0;

        foreach ($saldoAwal as $summary) {
            $saldo += (float) $summary['saldo'];
        }

        $rows = [];
        $totalMasuk = 0.0;
        $totalKeluar = 0.0;

        foreach ($labels as $label) {
            $perAkun = $mutations[$label] ?? [];

            // Baris mengikuti seluruh akun (sama dengan arus kas & laba rugi),
            // sedangkan saldo hanya bergerak dari akun aktif — persis CashBalance.
            $masuk = 0.0;
            $keluar = 0.0;
            $deltaSaldo = 0.0;

            foreach ($perAkun as $akunId => $sums) {
                $masuk += $sums['masuk'];
                $keluar += $sums['keluar'];

                if (in_array($akunId, $aktifIds, true)) {
                    $deltaSaldo += $sums['masuk'] - $sums['keluar'];
                }
            }

            $saldo += $deltaSaldo;

            $totalMasuk += $masuk;
            $totalKeluar += $keluar;

            $rows[] = [
                'label' => $label,
                'masuk' => self::format($masuk),
                'keluar' => self::format($keluar),
                'net' => self::format($masuk - $keluar),
                'saldo_akhir' => self::format($saldo),
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'masuk' => self::format($totalMasuk),
                'keluar' => self::format($totalKeluar),
                'net' => self::format($totalMasuk - $totalKeluar),
                'saldo_akhir' => self::format($saldo),
            ],
            'window' => $window,
        ];
    }

    /**
     * Pengeluaran final per kategori dalam jendela audit.
     *
     * @return array<int, array{code: string, name: string, total: string}>
     */
    public static function byCategory(Request $request): array
    {
        $window = self::window($request);
        $accountId = self::accountId($request);

        $rows = CashTransaction::query()
            ->select('expense_category_id', DB::raw('SUM(amount) as total'))
            ->with('expenseCategory:id,code,name')
            ->where('status', CashTransactionStatus::Final->value)
            ->where('type', CashTransactionType::Keluar->value)
            ->whereNotNull('expense_category_id')
            ->when($accountId !== null, fn ($q) => $q->where('cash_account_id', $accountId))
            ->whereDate('date', '>=', $window['start'])
            ->whereDate('date', '<=', $window['end'])
            ->groupBy('expense_category_id')
            ->get()
            ->map(fn ($row): array => [
                'code' => $row->expenseCategory?->code ?? '-',
                'name' => $row->expenseCategory?->name ?? '-',
                'total' => self::format((float) $row->total),
            ])
            // Urut nominal menurun; kode sebagai penentu bila nominalnya sama.
            ->sortBy([['total', 'desc'], ['code', 'asc']])
            ->values()
            ->all();

        return $rows;
    }

    /**
     * Saldo per akun aktif pada jendela audit: saldo awal jendela + mutasi.
     *
     * @return array<int, array{name: string, saldo_awal: string, masuk: string, keluar: string, saldo_akhir: string}>
     */
    public static function byAccount(Request $request): array
    {
        $window = self::window($request);
        $filter = self::accountId($request);
        $awalJendela = Carbon::parse($window['start'])->subDay();

        $accounts = CashAccount::query()
            ->where('is_active', true)
            ->when($filter !== null, fn ($q) => $q->whereKey($filter))
            ->orderBy('name')
            ->get();

        $mutations = self::buckets($request, $window['start'], $window['end'], ['cash_account_id']);

        $result = [];

        foreach ($accounts as $account) {
            $saldoAwal = (float) CashBalance::balanceFor($account->id, $awalJendela);

            $masuk = 0.0;
            $keluar = 0.0;

            foreach ($mutations as $perAccount) {
                $masuk += $perAccount[$account->id]['masuk'] ?? 0.0;
                $keluar += $perAccount[$account->id]['keluar'] ?? 0.0;
            }

            $result[] = [
                'name' => $account->name,
                'saldo_awal' => self::format($saldoAwal),
                'masuk' => self::format($masuk),
                'keluar' => self::format($keluar),
                'saldo_akhir' => self::format($saldoAwal + $masuk - $keluar),
            ];
        }

        return $result;
    }

    /**
     * Draft di dalam jendela: tidak pernah masuk angka audit, tetapi harus
     * terlihat supaya auditor tahu ada transaksi yang dikecualikan.
     *
     * @return array{count: int, total: string}
     */
    public static function drafts(Request $request): array
    {
        $window = self::window($request);
        $accountId = self::accountId($request);

        $row = CashTransaction::query()
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(amount), 0) as total')
            ->where('status', CashTransactionStatus::Draft->value)
            ->when($accountId !== null, fn ($q) => $q->where('cash_account_id', $accountId))
            ->whereDate('date', '>=', $window['start'])
            ->whereDate('date', '<=', $window['end'])
            ->first();

        return [
            'count' => (int) ($row->jumlah ?? 0),
            'total' => self::format((float) ($row->total ?? 0)),
        ];
    }

    /**
     * Pembanding audit terhadap arus kas & laba rugi untuk jendela yang sama.
     * Memanggil kelas P6 apa adanya — jangan menyalin rumusnya, justru supaya
     * penyimpangan salah satu laporan membuat halaman ini merah.
     *
     * @return array{window: array<string, string>, cash_flow: array{masuk: string, keluar: string}, profit_loss: array{income: string, expense: string, net: string}}
     */
    public static function consistency(Request $request): array
    {
        $window = self::window($request);
        $accountId = self::accountId($request);

        $query = array_filter([
            'from' => $window['start'],
            'to' => $window['end'],
            'cash_account_id' => $accountId,
        ], fn ($value) => $value !== null && $value !== '');

        $flow = CashFlowQuery::totals(CashFlowQuery::build(Request::create('/cash/flow', 'GET', $query)));
        $profitLoss = ProfitLossQuery::build(Request::create('/cash/profit-loss', 'GET', $query + ['period' => 'bulanan']));

        return [
            'window' => $window,
            'cash_flow' => [
                'masuk' => $flow['masuk'],
                'keluar' => $flow['keluar'],
            ],
            'profit_loss' => [
                'income' => $profitLoss['income'],
                'expense' => $profitLoss['expense'],
                'net' => $profitLoss['net'],
            ],
        ];
    }

    /**
     * Total mutasi final per bulan, atau per bulan per akun bila `groupBy`
     * tambahan diminta.
     *
     * @param  array<int, string>  $groupBy
     * @return array<string, array<int|string, array{masuk: float, keluar: float}>>
     */
    private static function buckets(Request $request, string $start, string $end, array $groupBy = []): array
    {
        $accountId = self::accountId($request);

        $rows = CashTransaction::query()
            ->select(array_merge($groupBy, ['type', 'date', DB::raw('SUM(amount) as total')]))
            ->where('status', CashTransactionStatus::Final->value)
            ->when($accountId !== null, fn ($q) => $q->where('cash_account_id', $accountId))
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->groupBy(array_merge($groupBy, ['type', 'date']))
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $date = $row->date instanceof \DateTimeInterface
                ? $row->date->format('Y-m-d')
                : substr((string) $row->date, 0, 10);

            $label = substr($date, 0, 7);

            $type = $row->type instanceof CashTransactionType
                ? $row->type->value
                : (string) $row->type;

            $key = $groupBy === [] ? 0 : (int) $row->{$groupBy[0]};

            $result[$label][$key][$type] = ($result[$label][$key][$type] ?? 0.0) + (float) $row->total;
        }

        $normalized = [];

        foreach ($result as $label => $groups) {
            foreach ($groups as $key => $types) {
                $normalized[$label][$key] = [
                    'masuk' => $types['masuk'] ?? 0.0,
                    'keluar' => $types['keluar'] ?? 0.0,
                ];
            }
        }

        return $normalized;
    }

    private static function periodEnd(Request $request): string
    {
        $value = $request->string('period_end')->toString();
        $sekarang = now()->startOfMonth();

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) !== 1) {
            return $sekarang->format('Y-m');
        }

        $parsed = Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();

        return $parsed->greaterThan($sekarang) ? $sekarang->format('Y-m') : $parsed->format('Y-m');
    }

    private static function accountId(Request $request): ?int
    {
        if (! $request->filled('cash_account_id')) {
            return null;
        }

        $id = $request->integer('cash_account_id');

        return $id > 0 ? $id : null;
    }

    private static function format(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
