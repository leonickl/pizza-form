<?php

namespace App\Controllers;

use App\Day;
use App\Models\Order;
use PXP\Auth\Auth;
use PXP\Http\Response\Redirect;
use PXP\Http\Response\Response;
use App\Models\User;
use PXP\Auth\Lib\Mail;

class OrderController
{
    public function index(): Response
    {
        if (! perma('accessible', false)) {
            return view('orders-closed');
        }

        return view('main', [
            'order' => session()->take('order'),
            'user' => Auth::user(),
        ]);
    }

    public function action(): Response
    {
        $user = Auth::user();

        $person = $user
            ? o(user_id: $user->id, name: '', email: '')
            : request()->validate(fn ($req) => [
                $req->name->string()->min(3)->max(40),
                $req->email->string()->email()->min(6)->max(50),
            ]);

        $data = request()->validate(fn ($req) => [
            $req->type->string()->in('Vegan', 'Vegetarisch', 'Alles'),
            $req->extra->string()->nullable()->max(100),
            $req->days->array()->nullable(),
        ]);

        $data->days = count(config('days')) === 1
            ? array_first(config('days'))->value
            : Day::combine(
                v(...array_values($data->days ?? []))
                    ->map(fn ($day) => Day::from((int) $day)),
            );

        $order = Order::create(
            ...$data->toArray(),
            ...$person->toArray(),
            paid: false,
        );

        User::allAdmins()->each(function ($admin) use ($user, $person) {
            $name = $user ? $user->name() : $person->name;

            new Mail(
                subject: "Neue Bestellung von '$name'",
                body: "$name hat gerade eine Pizza bestellt.",
            )->send($admin->email, $admin->name);
        });

        return Redirect::route('main', [
            'order' => $order,
        ]);
    }
}
