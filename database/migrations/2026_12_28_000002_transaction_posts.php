<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_posts', function ($t) {
            $t->id();
            $t->string('title');
            $t->text('caption');
            $t->date('date');
            $t->string('photo');
            $t->text('gallery');
            $t->boolean('published')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_posts');
    }
};
