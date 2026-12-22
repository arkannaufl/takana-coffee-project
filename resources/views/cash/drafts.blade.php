@extends('layouts.app')

@section('title', 'Draft Kas | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Draft Kas'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Draft Kas Penerimaan Barang</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Draft belum memengaruhi saldo maupun laporan. Konfirmasi membuatnya final dan permanen.</p>
            </div>
            <div class="flex items-center gap-2">
                @can('cash.viewAny')
                    <a href="{{ route('manager.cash.index') }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Transaksi Kas</a>
                @endcan
                @can('cash.viewAny')
                    <a href="{{ route('exports.download', ['subject' => 'cash_transactions', 'status' => 'draft']) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-400">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($drafts->isEmpty())
            <p class="mt-4 text-gray-500">Tidak ada draft kas.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tanggal</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Sumber</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Akun</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kategori</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Nominal</th>
                            <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Catatan</th>
                            <th class="px-4 py-2 text-right text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:bg-gray-900">
                        @foreach ($drafts as $draft)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $draft->date?->format('Y-m-d') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">
                                    @if ($draft->source instanceof \App\Models\PurchaseRequest)
                                        <a href="{{ route('purchases.show', $draft->source) }}" class="text-brand-600 hover:underline">{{ $draft->source->code }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $draft->account?->name ?? '-' }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $draft->expenseCategory?->name ?? '-' }}</td>
                                <td class="px-4 py-2 text-right text-sm text-gray-800 dark:text-gray-200">Rp {{ number_format((float) $draft->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $draft->note ?? '-' }}</td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center justify-end gap-2">
                                        @cannot('cash.confirm')
                                            <span class="text-sm text-gray-500">Hanya lihat</span>
                                        @endcannot
                                        @can('cash.confirm')
                                            <form method="POST" action="{{ route('cash.drafts.confirm', $draft) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-1.5 text-sm font-medium text-white hover:bg-brand-400">Konfirmasi</button>
                                            </form>
                                            <form method="POST" action="{{ route('cash.drafts.destroy', $draft) }}" onsubmit="return confirm('Hapus draft ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center rounded-lg bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700">Hapus</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $drafts->links() }}</div>
        @endif
    </div>
@endsection
