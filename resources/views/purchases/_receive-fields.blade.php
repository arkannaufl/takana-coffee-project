{{-- Isian penerimaan barang dipakai halaman penuh (purchases/receive) dan modal di detail. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <x-ui.form-input id="received_at" name="received_at" type="date" label="Tanggal diterima"
                     :value="old('received_at', now()->toDateString())" :required="true" />
    <x-ui.select id="cash_account_id" name="cash_account_id" label="Akun kas" :required="true"
                 :options="$accounts->pluck('name', 'id')->all()" :selected="old('cash_account_id')" placeholder="Pilih akun" />
</div>

<div data-table="receive-items">
    <x-ui.table :headers="['Barang', 'Disetujui', 'Diterima', 'Harga satuan']">
        @foreach ($purchase->items as $index => $row)
            <tr>
                <td class="table-td">
                    <p class="font-medium text-gray-800 dark:text-white/90">{{ $row->item?->name ?? '—' }}</p>
                    <p class="text-xs text-gray-600 dark:text-gray-400">{{ $row->item?->unit->label() }}</p>
                </td>
                <td class="table-td table-num tabular-nums">{{ number_format((float) $row->qty_approved, 3, ',', '.') }}</td>
                <td class="table-td">
                    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $row->id }}">
                    <input name="items[{{ $index }}][qty_received]" type="number" step="0.001" min="0"
                           max="{{ (float) $row->qty_approved }}" value="{{ old("items.{$index}.qty_received", (float) $row->qty_approved) }}"
                           aria-label="Qty diterima {{ $row->item?->name }}"
                           class="h-11 w-32 rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm tabular-nums text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                </td>
                <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $row->unit_price, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </x-ui.table>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label for="foto_barang" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto barang</label>
        <input id="foto_barang" name="foto_barang[]" type="file" accept="image/*" multiple
               class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 py-2 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <p class="mt-1 text-xs font-medium text-gray-700 dark:text-gray-300" data-file-name="foto_barang">Belum ada file dipilih</p>
        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Boleh lebih dari satu. JPG/PNG/WEBP, maks 8 MB per file.</p>
    </div>
    <div>
        <label for="nota" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nota</label>
        <input id="nota" name="nota[]" type="file" accept="image/*" multiple
               class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 py-2 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <p class="mt-1 text-xs font-medium text-gray-700 dark:text-gray-300" data-file-name="nota">Belum ada file dipilih</p>
        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Minimal salah satu bukti wajib dilampirkan.</p>
    </div>
</div>

<p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
    Draft kas keluar sebesar nilai barang diterima dibuat otomatis dan belum dihitung sebagai kas final.
</p>
