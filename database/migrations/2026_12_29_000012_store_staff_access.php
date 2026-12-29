<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn ($t) => $t->boolean('is_staff')->default(false));
    }

    public function down(): void
    {
        Schema::table('users', fn ($t) => $t->dropColumn('is_staff'));
    }
};
