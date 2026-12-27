{{-- Isian transfer dipakai halaman penuh (transfers/form) dan modal di daftar transfer. --}}
<div class="flex flex-col gap-5"
     x-data="{ rows: [{ item_id: '', qty: '' }] }"
     x-on:modal-open.window="$event.target.dataset.modal === 'transfer-modal' && (rows = [{ item_id: '', qty: '' }])">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.select id="from_branch_id" name="from_branch_id" label="Cabang asal" :required="true"
                     :options="$branches->pluck('name', 'id')->all()" :selected="old('from_branch_id')" placeholder="Pilih cabang" />
        <x-ui.select id="to_branch_id" name="to_branch_id" label="Cabang tujuan" :required="true"
                     :options="$branches->pluck('name', 'id')->all()" :selected="old('to_branch_id')" placeholder="Pilih cabang" />
        <x-ui.form-input id="note" name="note" label="Catatan" :value="old('note')" placeholder="Opsional" />
    </div>

    <div class="space-y-3">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-600 dark:text-gray-400">Baris barang</p>

        <template x-for="(row, index) in rows" :key="index">
            <div class="flex flex-col gap-3 rounded-xl border border-coffee-200 p-3 dark:border-gray-700 sm:flex-row sm:items-end">
                <div class="sm:min-w-0 sm:flex-[2]">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Barang</label>
                    <select :name="`items[${index}][item_id]`" x-model="row.item_id"
                            class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                        <option value="">Pilih barang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:min-w-28 sm:flex-1">
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jumlah</label>
                    <input :name="`items[${index}][qty]`" x-model="row.qty" type="number" step="0.001" min="0.001"
                           class="h-11 w-full rounded-lg border border-coffee-200 bg-coffee-50 px-3 text-sm tabular-nums text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300" required>
                </div>
                <div class="sm:w-24 sm:shrink-0" x-show="rows.length > 1">
                    <button type="button" x-on:click="rows.splice(index, 1)"
                            class="inline-flex h-11 w-full items-center justify-center rounded-lg border border-red-200 px-3 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10">
                        Hapus
                    </button>
                </div>
            </div>
        </template>

        <button type="button" x-on:click="rows.push({ item_id: '', qty: '' })"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 active:translate-y-px dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white px-4 text-sm font-medium">
            Tambah barang
        </button>
    </div>
</div>
