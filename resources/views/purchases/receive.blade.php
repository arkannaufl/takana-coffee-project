@extends('layouts.app')

@section('title', 'Terima Barang | Takana Coffee')

@section('content')
    <section class="max-w-4xl space-y-6">
        <div class="rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:p-6">
            <p class="text-xs font-medium uppercase tracking-wide text-brand-700 dark:text-brand-300">Terima Barang</p>
            <h1 class="mt-1 text-lg font-semibold text-gray-800 dark:text-white/90">{{ $purchase->code }}</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ $purchase->branch?->name ?? 'Tanpa cabang' }} · disetujui Rp {{ number_format((float) $purchase->total_approved, 0, ',', '.') }}
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-ui.card :padded="false" title="Rincian penerimaan">
            <form method="POST" action="{{ route('purchases.receive', $purchase) }}" enctype="multipart/form-data" class="flex flex-col gap-5 p-5 sm:p-6">
                @csrf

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

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="inline-flex h-11 items-center justify-center rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                        Simpan penerimaan
                    </button>
                    <a href="{{ route('purchases.show', $purchase) }}"
                       class="inline-flex h-11 items-center justify-center rounded-lg border border-coffee-200 px-5 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-300">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>

        @if ($drafts->total() > 0)
            <x-ui.card :padded="false" title="Draft Kas Terkait">
                <div class="flex justify-end px-5 py-3 sm:px-6">
                    @can('cash.viewAny')
                        <x-ui.btn :href="route('exports.download', ['subject' => 'cash_transactions', 'status' => 'draft'])" variant="secondary">Export XLSX</x-ui.btn>
                    @endcan
                </div>

                <x-ui.table :headers="['Tanggal', 'Akun', 'Kategori', 'Status', 'Jumlah']">
                    @foreach ($drafts as $draft)
                        <tr>
                            <td class="table-td whitespace-nowrap">{{ $draft->date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="table-td">{{ $draft->account?->name ?? '—' }}</td>
                            <td class="table-td">{{ $draft->expenseCategory?->name ?? '—' }}</td>
                            <td class="table-td">{{ $draft->status->label() }}</td>
                            <td class="table-td table-num tabular-nums">Rp {{ number_format((float) $draft->amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <x-ui.pagination :paginator="$drafts" />

                <p class="border-t border-coffee-200 px-5 py-3 text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400 sm:px-6">
                    Draft belum dihitung sebagai kas final; konfirmasi dilakukan manager keuangan.
                </p>
            </x-ui.card>
        @endif
    </section>
@endsection
