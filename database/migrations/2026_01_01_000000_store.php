<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watches', function ($t) {
            $t->id();
            foreach (['brand', 'model', 'details', 'photo'] as $k) {
                $t->string($k);
            }
            foreach (['price', 'cost', 'stock'] as $k) {
                $t->integer($k);
            }
        });
        Schema::create('orders', function ($t) {
            $t->id();
            $t->foreignId('watch_id')->constrained();
            foreach (['code', 'customer', 'contact', 'item', 'status'] as $k) {
                $t->string($k);
            }
            $t->string('proof')->nullable();
            $t->integer('cost');
            $t->integer('price');
            $t->date('ordered');
            $t->date('sold')->nullable();
            $t->date('expires')->nullable();
        });
        Schema::create('expenses', function ($t) {
            $t->id();
            $t->string('description');
            $t->integer('amount');
            $t->date('date');
        });
    }

    public function down(): void
    {
        foreach (['expenses', 'orders', 'watches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
