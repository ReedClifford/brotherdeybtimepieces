<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_posts', fn ($t) => $t->string('facebook_url', 2048)->nullable());
        Schema::table('watches', function ($t) {
            $t->boolean('limited_edition')->default(false);
            $t->unsignedInteger('previous_price')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transaction_posts', fn ($t) => $t->dropColumn('facebook_url'));
        Schema::table('watches', fn ($t) => $t->dropColumn(['limited_edition', 'previous_price']));
    }
};
