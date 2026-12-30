<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function ($t) {
            $t->unsignedBigInteger('watch_id')->nullable()->change();
            $t->string('sale_reference', 100)->nullable();
            $t->unsignedInteger('sale_version')->default(1);
        });
        Schema::create('sale_revisions', function ($t) {
            $t->id();
            $t->foreignId('order_id')->constrained('orders');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('before');
            $t->json('after');
            $t->string('reason', 500)->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNull('watch_id')->exists()) {
            throw new RuntimeException('Cannot roll back while supplier-direct sales exist.');
        }
        Schema::dropIfExists('sale_revisions');
        Schema::table('orders', function ($t) {
            $t->unsignedBigInteger('watch_id')->nullable(false)->change();
            $t->dropColumn(['sale_reference', 'sale_version']);
        });
    }
};
