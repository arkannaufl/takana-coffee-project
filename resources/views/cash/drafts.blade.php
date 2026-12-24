@extends('layouts.app')

@section('title', 'Draft Kas | Takana Coffee')

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-coffee-200 bg-coffee-100 p-5 dark:border-coffee-800 dark:bg-coffee-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <h1 class="text-lg font-semibold text-gray-800 dark:text-white/90">Draft Kas Penerimaan Barang</h1>
                <p class="mt-1 max-w-2xl text-sm text-gray-600 dark:text-gray-400">Draft belum memengaruhi saldo maupun laporan. Konfirmasi membuatnya final dan permanen.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('cash.viewAny')
                    <x-ui.btn :href="route('manager.cash.index')" variant="secondary">Transaksi Kas</x-ui.btn>
                @endcan
                @can('cash.viewAny')
                    <x-ui.btn :href="route('exports.download', ['subject' => 'cash_transactions', 'status' => 'draft'])" variant="secondary">Export XLSX</x-ui.btn>
                @endcan
            </div>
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

        <x-ui.card :padded="false">
            @if ($drafts->isEmpty())
                <div class="p-5">
                    <x-ui.empty title="Tidak ada draft kas." description="Draft muncul otomatis dari penerimaan barang yang belum dikonfirmasi." />
                </div>
            @else
                <x-ui.table :headers="['Tanggal', 'Sumber', 'Akun', 'Kategori', 'Nominal', 'Catatan', 'Aksi']">
                    @foreach ($drafts as $draft)
                        <tr data-draft-row="{{ $draft->id }}">
                            <td class="table-td whitespace-nowrap">{{ $draft->date?->format('Y-m-d') }}</td>
                            <td class="table-td whitespace-nowrap">
                                @if ($draft->source instanceof \App\Models\PurchaseRequest)
                                    <a href="{{ route('purchases.show', $draft->source) }}" class="font-medium text-brand-700 hover:underline dark:text-brand-300">{{ $draft->source->code }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="table-td">{{ $draft->account?->name ?? '-' }}</td>
                            <td class="table-td">{{ $draft->expenseCategory?->name ?? '-' }}</td>
                            <td class="table-td table-num whitespace-nowrap tabular-nums">Rp {{ number_format((float) $draft->amount, 0, ',', '.') }}</td>
                            <td class="table-td"><span class="line-clamp-2">{{ $draft->note ?? '-' }}</span></td>
                            <td class="table-td whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    @cannot('cash.confirm')
                                        <span class="text-sm text-gray-600 dark:text-gray-400">Hanya lihat</span>
                                    @endcannot
                                    @can('cash.confirm')
                                        <form method="POST" action="{{ route('cash.drafts.confirm', $draft) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg bg-brand-500 px-3 text-sm font-medium text-white transition-colors hover:bg-brand-600 dark:bg-brand-300 dark:text-brand-950 dark:hover:bg-brand-400">
                                                Konfirmasi
                                            </button>
                                        </form>
                                        <button type="button"
                                                data-modal-open="hapus-modal"
                                                data-hapus="{{ route('cash.drafts.destroy', $draft) }}"
                                                data-name="Draft {{ $draft->date?->format('d/m/Y') }} · Rp {{ number_format((float) $draft->amount, 0, ',', '.') }}"
                                                class="inline-flex h-9 items-center justify-center rounded-lg border border-red-200 px-3 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10">
                                            Hapus
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="border-t border-coffee-200 p-5 dark:border-gray-800">
                    <x-ui.pagination :paginator="$drafts" />
                </div>
            @endif
        </x-ui.card>
    </section>

    @can('cash.confirm')
        <x-ui.delete-modal id="hapus-modal" title="Hapus draft ini?" description="Draft yang dihapus tidak masuk ke buku kas dan tidak dapat dikembalikan." />
    @endcan
@endsection
