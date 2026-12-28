<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function ($t) {
            $t->unsignedInteger('deposit')->default(0);
            $t->date('deposit_date')->nullable();
            $t->timestamp('terms_accepted_at')->nullable();
            $t->boolean('direct_sale')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn ($t) => $t->dropColumn(['deposit', 'deposit_date', 'terms_accepted_at', 'direct_sale']));
    }
};
