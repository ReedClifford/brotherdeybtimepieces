<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function ($t) {
            $t->string('watch_photo')->nullable();
            $t->decimal('dp_percent', 5, 2)->nullable();
            $t->unsignedInteger('dp_required')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn ($t) => $t->dropColumn(['dp_percent', 'dp_required', 'watch_photo']));
    }
};
