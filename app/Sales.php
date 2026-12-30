<?php

namespace App;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Sales
{
    private static function details(Request $r): array
    {
        $d = $r->validate([
            'item' => 'required|string|max:255',
            'sale_reference' => 'nullable|string|max:100',
            'customer' => 'nullable|string|max:120',
            'contact' => 'nullable|string|max:150',
            'serial_number' => 'nullable|string|max:100',
            'cost' => 'required|integer|min:0|max:999999999',
            'price' => 'required|integer|min:1|max:999999999',
            'sold' => 'required|date_format:Y-m-d|before_or_equal:today',
            'expires' => 'nullable|date_format:Y-m-d|after_or_equal:sold',
            'accept_loss' => 'nullable|boolean',
        ]);
        abort_if($d['price'] < $d['cost'] && empty($d['accept_loss']), 422, 'Confirm that the sale price is below unit cost.');
        return [
            'item' => $d['item'],
            'sale_reference' => $d['sale_reference'] ?? null,
            'customer' => $d['customer'] ?? 'Walk-in customer',
            'contact' => OrderContact::normalize($d['contact'] ?? null) ?: '-',
            'serial_number' => $d['serial_number'] ?? null,
            'cost' => (int) $d['cost'],
            'price' => (int) $d['price'],
            'sold' => $d['sold'],
            'expires' => $d['expires'] ?? null,
        ];
    }

    public static function supplier(Request $r): array
    {
        $d = self::details($r);
        $key = $r->validate(['request_key' => 'required|uuid'])['request_key'];
        $d['expires'] ??= CarbonImmutable::parse($d['sold'])->addYearNoOverflow()->toDateString();
        return DB::transaction(function () use ($d, $key) {
            $prior = DB::table('orders')->where('request_key', $key)->lockForUpdate()->first();
            if ($prior) {
                abort_unless($prior->direct_sale && $prior->watch_id === null, 409, 'This request key was already used.');
                foreach ($d as $column => $value) {
                    abort_unless((string) $prior->{$column} === (string) $value, 409, 'This request key was already used. Refresh before recording another sale.');
                }
                return ['code' => $prior->code];
            }
            $code = 'BD-'.strtoupper(Str::random(16));
            $id = DB::table('orders')->insertGetId($d + [
                'watch_id' => null,
                'code' => $code,
                'direct_sale' => true,
                'status' => 'Paid',
                'fulfillment_status' => 'Handed over',
                'ordered' => $d['sold'],
                'request_key' => $key,
            ]);
            DB::table('order_payments')->insert(['order_id' => $id, 'kind' => 'Full payment', 'amount' => $d['price'], 'paid_on' => $d['sold']]);
            return ['code' => $code];
        });
    }

    public static function edit(Request $r, int $id): array
    {
        $d = self::details($r);
        $meta = $r->validate(['expected_version' => 'required|integer|min:1', 'reason' => 'nullable|string|max:500']);
        return DB::transaction(function () use ($r, $id, $d, $meta) {
            $q = DB::table('orders')->where('id', $id);
            $o = $q->lockForUpdate()->first() ?? abort(404);
            abort_unless($o->status === 'Paid' && $o->sold, 409, 'Only completed sales can be edited.');
            abort_unless((int) $o->sale_version === (int) $meta['expected_version'], 409, 'This sale changed. Refresh before editing again.');
            $payments = DB::table('order_payments')->where('order_id', $id)->lockForUpdate()->get();
            $financialChange = (int) $o->price !== $d['price'] || $o->sold !== $d['sold'];
            if ($financialChange) {
                abort_unless($o->direct_sale && $payments->count() === 1 && $payments[0]->kind === 'Full payment' && (int) $payments[0]->amount === (int) $o->price, 409, 'Sale price and date cannot be changed for a pre-order or a sale with a non-standard payment history.');
                DB::table('order_payments')->where('id', $payments[0]->id)->update(['amount' => $d['price'], 'paid_on' => $d['sold']]);
            }
            if ($o->direct_sale) $d['ordered'] = $d['sold'];
            $before = array_intersect_key((array) $o, $d);
            $q->update($d + ['sale_version' => $o->sale_version + 1]);
            DB::table('sale_revisions')->insert([
                'order_id' => $id,
                'user_id' => $r->user()->id,
                'before' => json_encode($before, JSON_THROW_ON_ERROR),
                'after' => json_encode($d, JSON_THROW_ON_ERROR),
                'reason' => $meta['reason'] ?? null,
                'created_at' => now(),
            ]);
            return ['ok' => true];
        });
    }
}
