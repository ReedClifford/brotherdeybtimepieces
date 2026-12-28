<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('watches', function (Blueprint $table) {
            $table->string('listing_type', 20)->default('in_stock');
        });
    }

    public function down(): void
    {
        Schema::table('watches', fn (Blueprint $table) => $table->dropColumn('listing_type'));
    }
};
