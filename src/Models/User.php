<?php

namespace App\Models;

use PXP\Auth\Models\User as BaseUser;
use PXP\Ds\Vector;
use PXP\Auth\Enums\Role;

class User extends BaseUser
{
    public static function allAdmins(): Vector
    {
        return self::all()
            ->filter(fn ($user) => $user->is(Role::ADMIN));
    }

    /**
     * @return Vector<Order>
     */
    public function orders(): Vector
    {
        return Order::all()
            ->with(...Order::archived())
            ->sort(fn ($one, $other) => $one->id <=> $other->id)
            ->filter(fn (Order $order) => $order->user_id === $this->id
                || $order->email === $this->email);
    }
}
