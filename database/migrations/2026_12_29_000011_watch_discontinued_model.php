<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('watches', fn ($t) => $t->boolean('discontinued_model')->default(false));
    }

    public function down(): void
    {
        Schema::table('watches', fn ($t) => $t->dropColumn('discontinued_model'));
    }
};
