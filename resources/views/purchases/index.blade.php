@extends('layouts.app')

@section('title', 'Pengajuan Pembelian | Takana Coffee')

@section('content')
    @include('components.ui.breadcrumb', ['items' => [
        ['label' => 'Beranda', 'url' => route('dashboard')],
        ['label' => 'Pengajuan Pembelian'],
    ]])

    <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pengajuan Pembelian</h3>
            <div class="flex items-center gap-2">
                @can('purchase.create')
                    <a href="{{ $forStaff ? route('staff.purchase-requests.create') : route('purchases.index') }}" class="inline-flex items-center rounded-lg bg-brand-300 px-3 py-2 text-sm font-medium text-white hover:bg-brand-400">
                        Buat Pengajuan
                    </a>
                @endcan
                @can('purchase.report')
                    <a href="{{ route('exports.download', array_filter(['subject' => 'purchase_requests', 'status' => request('status'), 'branch_id' => request('branch_id')])) }}" class="inline-flex items-center rounded-lg bg-gray-200 px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-white/80 dark:hover:bg-gray-600">
                        Export XLSX
                    </a>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <p class="mt-3 rounded-lg bg-green-50 px-3 py-2 text-sm text-green-700 dark:bg-green-500/10 dark:text-green-400">{{ session('status') }}</p>
        @endif

        <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
            <select name="status" class="rounded-lg border px-3 py-2">
                <option value="">Semua status</option>
                @foreach (\App\Enums\PurchaseStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            @unless ($forStaff)
                <select name="branch_id" class="rounded-lg border px-3 py-2">
                    <option value="">Semua cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            @endunless
            <button class="rounded-lg bg-brand-300 px-3 py-2 text-sm text-white">Filter</button>
        </form>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Kode</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Diajukan</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Cabang</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Pemohon</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Status</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Total Diajukan</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchases as $purchase)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="px-4 py-2 font-medium">{{ $purchase->code }}</td>
                            <td class="px-4 py-2 text-sm">{{ $purchase->submitted_at?->format('Y-m-d') ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $purchase->branch?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $purchase->requester?->name ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm">{{ $purchase->status->label() }}</td>
                            <td class="px-4 py-2 text-sm">Rp {{ number_format((float) $purchase->total_requested, 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-sm">
                                <a href="{{ $forStaff ? route('staff.purchase-requests.show', $purchase) : route('purchases.show', $purchase) }}" class="text-brand-300 hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-4 text-center text-gray-500">Belum ada pengajuan pembelian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $purchases->links() }}
    </div>
@endsection
