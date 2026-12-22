@extends('layouts.app')

@section('title', 'Terima Barang | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pengajuan Pembelian', 'url' => route('purchases.index')],
        ['label' => $purchase->code, 'url' => route('purchases.show', $purchase)],
        ['label' => 'Terima Barang'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Terima Barang — {{ $purchase->code }}</h3>
        <p class="mt-1 text-sm text-gray-500">
            {{ $purchase->branch?->name ?? '-' }} · disetujui Rp {{ number_format((float) $purchase->total_approved, 0, ',', '.') }}
        </p>

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('purchases.receive', $purchase) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="received_at">Tanggal diterima</label>
                    <input id="received_at" name="received_at" type="date" value="{{ old('received_at', now()->toDateString()) }}" class="w-full rounded-lg border px-3 py-2" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="cash_account_id">Akun kas</label>
                    <select id="cash_account_id" name="cash_account_id" class="w-full rounded-lg border px-3 py-2" required>
                        <option value="">Pilih akun</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected(old('cash_account_id') == $account->id)>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Barang</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Disetujui</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Diterima</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Harga Satuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->items as $index => $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="px-4 py-2">{{ $row->item?->name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ number_format((float) $row->qty_approved, 3, ',', '.') }}</td>
                                <td class="px-4 py-2">
                                    <input type="hidden" name="items[{{ $index }}][id]" value="{{ $row->id }}">
                                    <input name="items[{{ $index }}][qty_received]" type="number" step="0.001" min="0"
                                        max="{{ (float) $row->qty_approved }}" value="{{ old("items.{$index}.qty_received", (float) $row->qty_approved) }}"
                                        class="w-32 rounded-lg border px-3 py-2" required>
                                </td>
                                <td class="px-4 py-2">Rp {{ number_format((float) $row->unit_price, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Total disetujui</td>
                            <td class="px-4 py-2 font-semibold text-gray-800 dark:text-white/90">Rp {{ number_format((float) $purchase->total_approved, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="foto_barang">Foto barang</label>
                    <input id="foto_barang" name="foto_barang[]" type="file" accept="image/*" multiple class="w-full rounded-lg border px-3 py-2">
                    <p class="mt-1 text-xs text-gray-500">Boleh lebih dari satu. JPG/PNG/WEBP, maks 8 MB per file.</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200" for="nota">Nota</label>
                    <input id="nota" name="nota[]" type="file" accept="image/*" multiple class="w-full rounded-lg border px-3 py-2">
                    <p class="mt-1 text-xs text-gray-500">Minimal salah satu bukti wajib dilampirkan.</p>
                </div>
            </div>

            <div class="rounded-lg bg-gray-50 px-3 py-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-200">
                Draft kas keluar sebesar nilai barang diterima akan dibuat otomatis dan belum dihitung sebagai kas final.
            </div>

            <div class="flex items-center gap-2">
                <button class="rounded-lg bg-brand-300 px-4 py-2 text-sm font-medium text-white hover:bg-brand-400">Simpan Penerimaan</button>
                <a href="{{ route('purchases.show', $purchase) }}" class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-white/80">Batal</a>
            </div>
        </form>

        @if ($drafts->isNotEmpty())
            <div class="mt-6 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">Draft Kas Terkait</h4>
                    @can('cash.viewAny')
                        <a href="{{ route('exports.download', ['subject' => 'cash_transactions', 'status' => 'draft']) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
                    @endcan
                </div>

                <div class="mt-3 overflow-x-auto">
                    <table class="w-full table-auto border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Akun</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kategori</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Status</th>
                                <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($drafts as $draft)
                                <tr class="border-b border-gray-100 dark:border-gray-800">
                                    <td class="px-4 py-2 text-sm">{{ $draft->date?->format('Y-m-d') ?? '-' }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $draft->account?->name ?? '-' }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $draft->expenseCategory?->name ?? '-' }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $draft->status->label() }}</td>
                                    <td class="px-4 py-2 text-sm">Rp {{ number_format((float) $draft->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-2 text-xs text-gray-500">Draft belum dihitung sebagai kas final; konfirmasi tersedia di P6.</p>
            </div>
        @endif
    </div>
@endsection
