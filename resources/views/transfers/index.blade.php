@extends('layouts.app')

@section('title', 'Transfer Stok | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Transfer Stok'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Transfer Stok</h3>
            <div class="flex items-center gap-2">
                @can('transfers.create')
                    <a href="{{ route('transfers.create') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">Buat Transfer</a>
                @endcan
                @can('transfers.report')
                    <a href="{{ route('exports.download', array_filter(['subject' => 'stock_transfers', 'status' => request('status'), 'branch_id' => request('branch_id')])) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">Export XLSX</a>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <select name="status" class="rounded-lg border px-3 py-2">
                <option value="">Semua status</option>
                @foreach (\App\Enums\StockTransferStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="branch_id" class="rounded-lg border px-3 py-2">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kode</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Dari</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Ke</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Status</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Nilai</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transfers as $transfer)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2 font-medium">{{ $transfer->code }}</td>
                            <td class="px-4 py-2 text-sm">{{ $transfer->fromBranch?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $transfer->toBranch?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $transfer->status->label() }}</td>
                            <td class="px-4 py-2 text-sm">Rp {{ number_format((float) $transfer->total_value, 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-sm">
                                <a href="{{ route('transfers.show', $transfer) }}" class="text-brand-300 hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-4 text-center text-gray-500">Belum ada transfer stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $transfers->links() }}
    </div>
@endsection
