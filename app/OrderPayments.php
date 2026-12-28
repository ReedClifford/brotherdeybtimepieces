<?php

namespace App;

use Illuminate\Support\Facades\DB;

class OrderPayments
{
    public static function record(int $id, string $kind, int $amount): void
    {
        DB::table('order_payments')->insert(['order_id' => $id, 'kind' => $kind, 'amount' => $amount, 'paid_on' => today()->toDateString()]);
    }

    public static function history(int $id)
    {
        return DB::table('order_payments')->where('order_id', $id)->orderBy('id')->get(['kind', 'amount', 'paid_on']);
    }

    public static function orders()
    {
        $payments = DB::table('order_payments')->orderBy('id')->get()->groupBy('order_id');

        return DB::table('orders')->orderByDesc('id')->get()->each(function ($order) use ($payments) {
            $rows = $payments->get($order->id, collect());
            $order->payments = $rows;
            $order->balance = $order->status === 'Cancelled' ? 0 : $order->price - $rows->sum('amount');
        });
    }
}
