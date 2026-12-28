<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('watches', function ($table) {
            $table->text('gallery')->nullable();
            $table->text('specifications')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('watches', fn ($table) => $table->dropColumn(['gallery', 'specifications']));
    }
};
