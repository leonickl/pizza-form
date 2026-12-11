<?php

namespace App\Models;

use PXP\Auth\Enums\Role;
use PXP\Auth\Models\User as BaseUser;
use PXP\Ds\Vector;

/**
 * @property-read string $email
 * @property-read string $password_hash
 * @property-read int $role
 * @property-read string $name
 * @property-read bool $verified
 */
class User extends BaseUser
{
    /**
     * @return Vector<static>
     */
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
