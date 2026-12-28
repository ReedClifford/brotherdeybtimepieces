<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_payments', function ($t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders');
            $t->string('kind');
            $t->unsignedInteger('amount');
            $t->date('paid_on');
        });
        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) {
            foreach ($orders as $o) {
                if ($o->deposit > 0) {
                    DB::table('order_payments')->insert(['order_id' => $o->id, 'kind' => 'Downpayment', 'amount' => $o->deposit, 'paid_on' => $o->deposit_date ?? $o->ordered]);
                }
                if ($o->sold && $o->price > $o->deposit) {
                    DB::table('order_payments')->insert(['order_id' => $o->id, 'kind' => $o->deposit ? 'Final payment' : 'Full payment', 'amount' => $o->price - $o->deposit, 'paid_on' => $o->sold]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
