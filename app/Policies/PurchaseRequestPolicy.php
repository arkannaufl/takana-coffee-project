<?php

namespace App\Policies;

use App\Enums\StaffMenu;
use App\Models\PurchaseRequest;
use App\Models\User;

class PurchaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'purchasing')
            || $user->role === 'staf';
    }

    public function view(User $user, PurchaseRequest $purchaseRequest): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'manager' && $user->division === 'purchasing') {
            return true;
        }

        return $user->role === 'staf' && $purchaseRequest->requested_by === $user->id;
    }

    public function create(User $user): bool
    {
        if ($user->role === 'manager' && $user->division === 'purchasing') {
            return true;
        }

        return $user->role === 'staf' && $user->hasStaffMenu(StaffMenu::PengajuanPembelian);
    }

    public function report(User $user): bool
    {
        return $user->role === 'admin'
            || ($user->role === 'manager' && $user->division === 'purchasing');
    }

    /**
     * Delegasi ke PurchaseDecisionPolicy agar `@can('decide', $purchase)` bekerja.
     */
    public function decide(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return (new PurchaseDecisionPolicy)->decide($user, $purchaseRequest);
    }

    /**
     * Penerimaan barang hanya boleh dilakukan manager purchasing.
     */
    public function receive(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->role === 'manager' && $user->division === 'purchasing';
    }
}
