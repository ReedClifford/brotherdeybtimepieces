<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'serial_number')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('serial_number', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'serial_number')) {
            Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('serial_number'));
        }
    }
};
