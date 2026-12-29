<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('watches', function ($t) {
            $t->string('collection', 20)->nullable();
            $t->boolean('consigned')->default(false);
        });
        Schema::create('store_faqs', function ($t) {
            $t->id();
            $t->string('question', 255);
            $t->text('answer');
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('published')->default(true);
        });
        Schema::create('store_social_links', function ($t) {
            $t->id();
            foreach (['facebook', 'instagram', 'tiktok'] as $platform) {
                $t->string($platform, 2048)->nullable();
            }
        });
        DB::table('store_social_links')->insert([
            'id' => 1,
            'facebook' => 'https://www.facebook.com/search/top?q=brother%20deyb%20timepiece',
            'instagram' => 'https://www.instagram.com/brother_deyb_timepiece/',
            'tiktok' => 'https://www.tiktok.com/@brother_deyb_timepiece',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('store_social_links');
        Schema::dropIfExists('store_faqs');
        Schema::table('watches', fn ($t) => $t->dropColumn(['collection', 'consigned']));
    }
};
