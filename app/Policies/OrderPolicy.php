<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * IDOR protection: a retailer may only ever access their own orders.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isRetailer() && $user->retailer && $order->retailer_id === $user->retailer->id;
    }

    /** Only the owning retailer may accept/decline modifications. */
    public function respond(User $user, Order $order): bool
    {
        return $user->isRetailer() && $user->retailer && $order->retailer_id === $user->retailer->id
            && $order->status === 'awaiting_retailer_confirmation';
    }

    public function reorder(User $user, Order $order): bool
    {
        return $user->isRetailer() && $user->retailer && $order->retailer_id === $user->retailer->id;
    }

    public function manage(User $user, Order $order): bool
    {
        return $user->isSuperAdmin();
    }
}
