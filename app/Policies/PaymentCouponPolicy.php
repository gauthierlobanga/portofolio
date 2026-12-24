<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PaymentCoupon;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class PaymentCouponPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PaymentCoupon');
    }

    public function view(AuthUser $authUser, PaymentCoupon $paymentCoupon): bool
    {
        return $authUser->can('View:PaymentCoupon');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PaymentCoupon');
    }

    public function update(AuthUser $authUser, PaymentCoupon $paymentCoupon): bool
    {
        return $authUser->can('Update:PaymentCoupon');
    }

    public function delete(AuthUser $authUser, PaymentCoupon $paymentCoupon): bool
    {
        return $authUser->can('Delete:PaymentCoupon');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PaymentCoupon');
    }

    public function restore(AuthUser $authUser, PaymentCoupon $paymentCoupon): bool
    {
        return $authUser->can('Restore:PaymentCoupon');
    }

    public function forceDelete(AuthUser $authUser, PaymentCoupon $paymentCoupon): bool
    {
        return $authUser->can('ForceDelete:PaymentCoupon');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PaymentCoupon');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PaymentCoupon');
    }

    public function replicate(AuthUser $authUser, PaymentCoupon $paymentCoupon): bool
    {
        return $authUser->can('Replicate:PaymentCoupon');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PaymentCoupon');
    }
}
