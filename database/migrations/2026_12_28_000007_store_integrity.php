<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn ($t) => $t->boolean('is_admin')->default(false));
        DB::table('users')->where('email', 'admin@store.local')->update(['is_admin' => true]);
        Schema::table('watches', function ($t) {
            $t->unsignedInteger('version')->default(1);
            $t->string('reference', 100)->nullable();
            $t->string('condition', 40)->nullable();
        });
        Schema::table('orders', function ($t) {
            $t->string('request_key', 64)->nullable()->unique();
            $t->string('active_fingerprint', 64)->nullable()->unique();
            $t->string('fulfillment_status')->default('Awaiting arrival');
            $t->unsignedInteger('refund_amount')->nullable();
            $t->unsignedInteger('retained_amount')->nullable();
            $t->string('cancellation_reason', 500)->nullable();
        });
        DB::table('orders')->where('status', 'Ready')->update(['fulfillment_status' => 'Ready']);
        DB::table('orders')->where('direct_sale', true)->update(['fulfillment_status' => 'Handed over']);
        DB::table('orders')->where('status', 'Cancelled')->update(['fulfillment_status' => 'Cancelled']);
        Schema::create('stock_movements', function ($t) {
            $t->id();
            $t->foreignId('watch_id')->constrained();
            $t->foreignId('order_id')->nullable()->constrained();
            $t->integer('quantity');
            $t->unsignedInteger('balance');
            $t->string('reason', 150);
            $t->timestamp('created_at');
        });
        DB::table('watches')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $w) {
                DB::table('stock_movements')->insert(['watch_id' => $w->id, 'quantity' => $w->stock, 'balance' => $w->stock, 'reason' => 'Opening balance (migration)', 'created_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::table('orders', function ($t) {
            $t->dropUnique(['request_key']);
            $t->dropUnique(['active_fingerprint']);
            $t->dropColumn(['request_key', 'active_fingerprint', 'fulfillment_status', 'refund_amount', 'retained_amount', 'cancellation_reason']);
        });
        Schema::table('watches', fn ($t) => $t->dropColumn(['version', 'reference', 'condition']));
        Schema::table('users', fn ($t) => $t->dropColumn('is_admin'));
    }
};
