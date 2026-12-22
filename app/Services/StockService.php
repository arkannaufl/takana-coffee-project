<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\BranchItemStock;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Stok berjalan = SUM(qty) pada cabang + barang.
     */
    public function qtyFor(int $branchId, int $itemId): string
    {
        $sum = StockMovement::query()
            ->where('branch_id', $branchId)
            ->where('item_id', $itemId)
            ->sum('qty');

        return number_format((float) $sum, 3, '.', '');
    }

    /**
     * Tulis satu baris ledger. Qty selalu positif; tanda diterapkan di sini.
     */
    public function record(
        int $branchId,
        int $itemId,
        StockMovementType $type,
        float $qty,
        ?float $unitCost,
        Model $source,
        ?User $by,
        ?string $note = null,
    ): StockMovement {
        return $this->write($branchId, $itemId, $type, abs($qty) * $type->sign(), $unitCost, $source, $by, $note);
    }

    /**
     * Satu-satunya jalur tulis ke stock_movements.
     */
    protected function write(
        int $branchId,
        int $itemId,
        StockMovementType $type,
        float $signedQty,
        ?float $unitCost,
        Model $source,
        ?User $by,
        ?string $note = null,
    ): StockMovement {
        return StockMovement::create([
            'branch_id' => $branchId,
            'item_id' => $itemId,
            'type' => $type->value,
            'qty' => round($signedQty, 3),
            'unit_cost' => $unitCost,
            'source_type' => $source->getMorphClass(),
            'source_id' => $source->getKey(),
            'user_id' => $by?->id,
            'note' => $note,
        ]);
    }

    /**
     * Pastikan qty yang diminta tidak membuat stok minus.
     */
    public function assertAvailable(int $branchId, int $itemId, float $qty): void
    {
        $available = round((float) $this->qtyFor($branchId, $itemId), 3);

        if (round($qty, 3) > $available) {
            $name = Item::query()->whereKey($itemId)->value('name') ?? 'Barang';

            throw ValidationException::withMessages([
                'items' => sprintf(
                    'Stok %s di cabang ini hanya %s; tidak boleh minus.',
                    $name,
                    number_format($available, 3, '.', ''),
                ),
            ]);
        }
    }

    /**
     * Koreksi stok fisik oleh manager purchasing.
     */
    public function adjust(
        int $branchId,
        int $itemId,
        float $qty,
        string $direction,
        string $note,
        User $by,
    ): StockMovement {
        if ($direction === 'kurang') {
            $this->assertAvailable($branchId, $itemId, $qty);
        }

        $item = Item::query()->whereKey($itemId)->firstOrFail();
        $signed = $direction === 'kurang' ? -abs($qty) : abs($qty);

        return $this->write(
            $branchId,
            $itemId,
            StockMovementType::Penyesuaian,
            $signed,
            (float) $item->unit_price,
            $item,
            $by,
            trim($note),
        );
    }

    /**
     * Kunci baris (branch, item) sebagai mutex sebelum validasi stok.
     */
    public function lockBranchItem(int $branchId, int $itemId): BranchItemStock
    {
        BranchItemStock::query()->firstOrCreate(
            ['branch_id' => $branchId, 'item_id' => $itemId],
            ['min_stock' => null],
        );

        return BranchItemStock::query()
            ->where('branch_id', $branchId)
            ->where('item_id', $itemId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
