@extends('layouts.app')

@section('title', 'Pergerakan Stok | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pergerakan Stok'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pergerakan Stok</h3>
            @can('stock.report')
                <a href="{{ route('exports.download', array_filter(['subject' => 'stock_movements', 'branch_id' => request('branch_id'), 'type' => request('type'), 'from' => request('from'), 'to' => request('to')])) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                    Export XLSX
                </a>
            @endcan
        </div>

        <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-6">
            <select name="branch_id" class="rounded-lg border px-3 py-2">
                <option value="">Semua cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
            <select name="item_id" class="rounded-lg border px-3 py-2">
                <option value="">Semua barang</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" @selected(request('item_id') == $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
            <select name="type" class="rounded-lg border px-3 py-2">
                <option value="">Semua tipe</option>
                @foreach (\App\Enums\StockMovementType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <input name="from" type="date" value="{{ request('from') }}" class="rounded-lg border px-3 py-2">
            <input name="to" type="date" value="{{ request('to') }}" class="rounded-lg border px-3 py-2">
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Waktu</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Tipe</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Cabang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Barang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Qty</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Oleh</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2 text-sm">{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-2 text-sm">{{ $movement->type->label() }}</td>
                            <td class="px-4 py-2 text-sm">{{ $movement->branch?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $movement->item?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm {{ (float) $movement->qty < 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ rtrim(rtrim(number_format((float) $movement->qty, 3, ',', '.'), '0'), ',') }}
                            </td>
                            <td class="px-4 py-2 text-sm">{{ $movement->user?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $movement->note ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-4 text-center text-gray-500">Belum ada pergerakan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $movements->links() }}
    </div>
@endsection
