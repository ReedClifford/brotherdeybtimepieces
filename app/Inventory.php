<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Inventory
{
    public static function change(int $id, int $quantity, string $reason, ?int $orderId = null, ?int $version = null, ?int $stock = null): void
    {
        $watch = DB::table('watches')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
        abort_if($version !== null && (int) $watch->version !== $version, 409, 'Inventory changed. Refresh and try again.');
        abort_if($stock !== null && (int) $watch->stock !== $stock, 409, 'Stock changed. Refresh inventory.');
        $next = $watch->stock + $quantity;
        abort_unless($next >= 0 && $next <= 999999999, 409, 'Insufficient stock or stock limit exceeded.');
        abort_unless(DB::table('watches')->where('id', $id)->where('version', $watch->version)->update(['stock' => $next, 'version' => $watch->version + 1]), 409, 'Inventory changed. Refresh and try again.');
        self::record($id, $quantity, $next, $reason, $orderId);
    }

    public static function record(int $id, int $quantity, int $balance, string $reason, ?int $orderId = null): void
    {
        DB::table('stock_movements')->insert(['watch_id' => $id, 'order_id' => $orderId, 'quantity' => $quantity, 'balance' => $balance, 'reason' => $reason, 'created_at' => now()]);
    }
}
