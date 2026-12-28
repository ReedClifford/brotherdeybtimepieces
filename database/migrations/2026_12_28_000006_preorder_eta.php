<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn ($table) => $table->date('eta')->nullable());
    }

    public function down(): void
    {
        Schema::table('orders', fn ($table) => $table->dropColumn('eta'));
    }
};
