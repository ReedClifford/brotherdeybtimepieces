<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorefrontRevisionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_contact_does_not_block_other_customers_or_retries(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $data = ['watch_id' => 1, 'customer' => 'Buyer One', 'expected_price' => 685000, 'terms' => true, 'request_key' => (string) Str::uuid()];
        $code = $this->postJson('/order', $data)->assertOk()->json('code');
        $this->postJson('/order', $data)->assertOk()->assertJsonPath('code', $code);
        $this->postJson('/order', array_merge($data, ['customer'=>'Buyer Two','request_key'=>(string) Str::uuid(), 'contact'=>'']))->assertOk();
        $this->postJson('/order', array_merge($data, ['customer'=>'Buyer Three','request_key'=>(string) Str::uuid(),'contact'=>'Messenger name']))->assertOk();
        $this->assertDatabaseCount('orders', 3);
        $this->postJson('/warranty', ['code' => $code])->assertOk()->assertJsonPath('customer', 'Buyer One')->assertJsonMissingPath('contact');
    }

    public function test_listing_edition_and_previous_price_follow_actual_edits(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->admin()->create());
        $data = ['id'=>1, 'brand'=>'Rolex','model'=>'Submariner','details'=>'40 mm','price'=>650000,'cost'=>600000,'expected_version'=>1,'limited_edition'=>true, 'listing_type'=>'preorder'];
        $this->postJson('/watch', $data)->assertOk();
        $this->getJson('/catalog')->assertJsonPath('0.previous_price', 685000)->assertJsonPath('0.price', 650000)->assertJsonPath('0.limited_edition', 1)->assertJsonPath('0.listing_type', 'preorder');
        $this->postJson('/watch', array_merge($data, ['expected_version'=>2,'details'=>'40 mm steel']))->assertOk();
        $this->assertDatabaseHas('watches', ['id'=>1,'previous_price'=>685000]);
        $this->postJson('/watch', array_merge($data, ['expected_version'=>3,'price'=>700000,'limited_edition'=>false]))->assertOk();
        $this->assertDatabaseHas('watches', ['id'=>1,'previous_price'=>650000,'price'=>700000,'limited_edition'=>false]);
    }

    public function test_discontinued_watch_edition_can_be_created_and_updated(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->admin()->create());
        $data = ['brand'=>'Seiko', 'model'=>'Discontinued watch', 'details'=>'40 mm', 'price'=>12000, 'cost'=>9000, 'stock'=>2, 'listing_type'=>'in_stock'];
        $this->postJson('/watch', $data + ['discontinued_model'=>'invalid'])->assertUnprocessable();
        $this->postJson('/watch', $data + ['discontinued_model'=>true, 'images'=>[UploadedFile::fake()->image('watch.jpg')]])->assertOk();
        $watch = $this->getJson('/catalog')->assertJsonPath('0.discontinued_model', 1)->assertJsonPath('0.limited_edition', 0)->json('0');
        $this->assertDatabaseHas('watches', ['id'=>$watch['id'], 'stock'=>2, 'discontinued_model'=>true]);

        unset($data['stock']);
        $edit = $data + ['id'=>$watch['id']];
        $this->postJson('/watch', $edit + ['expected_version'=>1, 'limited_edition'=>true])->assertOk();
        $this->assertDatabaseHas('watches', ['id'=>$watch['id'], 'limited_edition'=>true, 'discontinued_model'=>false, 'stock'=>2]);
        $this->postJson('/watch', $edit + ['expected_version'=>2, 'limited_edition'=>false, 'discontinued_model'=>false])->assertOk();
        $this->assertDatabaseHas('watches', ['id'=>$watch['id'], 'limited_edition'=>false, 'discontinued_model'=>false, 'stock'=>2]);
    }

    public function test_facebook_link_is_optional_and_limited_to_facebook(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->admin()->create());
        $id = DB::table('transaction_posts')->insertGetId(['title'=>'Recent sale','caption'=>'A watch sold','date'=>'2026-12-29','published'=>true,'photo'=>'grid0','gallery'=>'[]']);
        $data = ['id'=>$id,'title'=>'Recent sale','caption'=>'A watch sold','date'=>'2026-12-29','published'=>true];
        $this->postJson('/transaction-post', $data + ['facebook_url'=>'https://facebook.com.evil.example/post'])->assertUnprocessable();
        $link = 'https://www.facebook.com/BrotherDeybTimepiece/posts/123';
        $this->postJson('/transaction-post', $data + ['facebook_url'=>$link])->assertOk();
        $this->getJson('/transactions')->assertJsonFragment(['id'=>$id, 'facebook_url'=>$link]);
        $this->postJson('/transaction-post', $data + ['facebook_url'=>null])->assertOk();
        $this->getJson('/transactions')->assertJsonFragment(['id'=>$id,'facebook_url'=>null]);
    }
}
