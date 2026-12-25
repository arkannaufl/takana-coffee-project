<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'admin') {
            return $query;
        }

        return $query->where('user_id', $user->id);
    }

    public static function forUser(User $user): Builder
    {
        return static::query()->visibleTo($user);
    }

    /**
     * @return array<string, string>
     */
    public static function subjectLabels(): array
    {
        return [
            Attendance::class => 'Presensi',
            Branch::class => 'Cabang',
            BranchItemStock::class => 'Stok Minimum Cabang',
            CashAccount::class => 'Akun Kas',
            CashTransaction::class => 'Transaksi Kas',
            EmployeeEvaluation::class => 'Penilaian Karyawan',
            ExpenseCategory::class => 'Kategori Pengeluaran',
            Item::class => 'Barang',
            LeaveBalance::class => 'Saldo Cuti',
            LeaveRequest::class => 'Cuti & Izin',
            PurchaseDecision::class => 'Keputusan Pembelian',
            PurchaseRequest::class => 'Pengajuan Pembelian',
            Setting::class => 'Pengaturan',
            Shift::class => 'Shift',
            ShiftSchedule::class => 'Jadwal Staf',
            ShiftSwapRequest::class => 'Tukar Shift',
            SopDocument::class => 'SOP & Resep',
            StockMovement::class => 'Pergerakan Stok',
            StockTransfer::class => 'Transfer Stok',
            StockUsage::class => 'Pemakaian Stok',
            User::class => 'Pengguna',
        ];
    }

    public function subjectLabel(): string
    {
        if ($this->subject_type === null || $this->subject_type === '') {
            return '-';
        }

        return static::subjectLabels()[$this->subject_type]
            ?? Str::headline(class_basename($this->subject_type));
    }

    /**
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return [
            'create' => 'Dibuat',
            'update' => 'Diperbarui',
            'delete' => 'Dihapus',
            'receive' => 'Diterima',
        ];
    }

    public function actionLabel(): string
    {
        return static::actionLabels()[$this->action] ?? Str::ucfirst((string) $this->action);
    }

    public function fieldLabel(string $key): string
    {
        $labels = [
            'name' => 'Nama',
            'address' => 'Alamat',
            'is_active' => 'Aktif',
            'role' => 'Peran',
            'division' => 'Divisi',
            'branch_id' => 'Cabang',
            'status' => 'Status',
            'qty' => 'Qty',
            'total' => 'Total',
            'amount' => 'Nominal',
            'note' => 'Catatan',
            'package_price' => 'Harga Kemasan',
            'unit_price' => 'Harga Satuan',
            'min_stock' => 'Stok Minimal',
            'title' => 'Judul',
            'body' => 'Isi',
            'code' => 'Kode',
            'sku' => 'Kode',
            'email' => 'Email',
            'phone' => 'Telepon',
            'unit' => 'Satuan',
            'package_qty' => 'Qty Kemasan',
            'min_stock' => 'Stok Minimal',
            'stock' => 'Stok',
            'quantity' => 'Jumlah',
            'date' => 'Tanggal',
            'division' => 'Divisi',
            'staff_menus' => 'Menu Staf',
            'user_id' => 'Pengguna',
            'branch_id' => 'Cabang',
            'item_id' => 'Barang',
            'year' => 'Tahun',
            'quota_days' => 'Kuota Cuti',
            'used_days' => 'Cuti Terpakai',
            'evaluator_id' => 'Penilai',
            'employee_id' => 'Karyawan',
            'period' => 'Periode',
            'score' => 'Nilai',
            'scores' => 'Rincian Nilai',
            'notes' => 'Catatan',
            'reason' => 'Alasan',
            'starts_at' => 'Mulai',
            'ends_at' => 'Selesai',
            'approved_at' => 'Disetujui',
            'paid_at' => 'Dibayar',
            'reference' => 'Referensi',
            'description' => 'Deskripsi',
            'is_read' => 'Sudah Dibaca',
            'read_at' => 'Dibaca Pada',
            'min_qty' => 'Qty Minimal',
            'received_qty' => 'Qty Diterima',
            'payment_method' => 'Metode Bayar',
            'cash_account_id' => 'Akun Kas',
            'category_id' => 'Kategori',
            'expense_category_id' => 'Kategori Pengeluaran',
        ];

        return $labels[$key] ?? str_replace('_', ' ', $key);
    }

    /**
     * @return array<int, array{field: string, before: string, after: string}>
     */
    public function changes(): array
    {
        $old = $this->old_values ?? [];
        $new = $this->new_values ?? [];

        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        sort($keys);

        $changes = [];

        foreach ($keys as $key) {
            $changes[] = [
                'field' => $this->fieldLabel((string) $key),
                'before' => static::formatValue($old[$key] ?? null),
                'after' => static::formatValue($new[$key] ?? null),
            ];
        }

        return $changes;
    }

    public function changesSummary(): string
    {
        return implode('; ', array_map(
            fn (array $change) => "{$change['field']}: {$change['before']} -> {$change['after']}",
            $this->changes()
        ));
    }

    public static function formatValue(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    }
}
