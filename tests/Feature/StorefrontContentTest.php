<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_faqs_are_managed_by_store_staff_and_only_published_questions_are_public(): void
    {
        $this->getJson('/storefront/manage')->assertUnauthorized();
        $this->postJson('/storefront/faq', [])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson('/storefront/socials', [])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $faq = ['question' => 'How do I inquire?', 'answer' => 'Send a message.', 'sort_order' => 2, 'published' => true];
        $id = $this->postJson('/storefront/faq', $faq)->assertOk()->json('id');
        $draft = $this->postJson('/storefront/faq', [...$faq, 'question'=>'Draft', 'published'=>false])->assertOk()->json('id');
        $first = $this->postJson('/storefront/faq', [...$faq, 'question'=>'First', 'sort_order'=>1])->assertOk()->json('id');
        $this->getJson('/storefront/manage')->assertJsonCount(3, 'faqs');
        $this->getJson('/storefront/content')->assertJsonCount(2, 'faqs')->assertJsonPath('faqs.0.id', $first)->assertJsonPath('faqs.1.id', $id);
        $this->postJson('/storefront/faq', [...$faq, 'id'=>$draft, 'question'=>'Published now'])->assertOk();
        $this->deleteJson('/storefront/faq/'.$id)->assertOk();
        $this->getJson('/storefront/content')->assertJsonCount(2, 'faqs')->assertJsonPath('faqs.1.question', 'Published now');
    }

    public function test_social_links_are_preconfigured_and_platform_validated(): void
    {
        $this->getJson('/storefront/content')->assertJsonPath('socials.instagram', 'https://www.instagram.com/brother_deyb_timepiece/')->assertJsonPath('socials.tiktok', 'https://www.tiktok.com/@brother_deyb_timepiece');
        $this->actingAs(User::factory()->admin()->create());
        $links = ['facebook'=>'https://www.facebook.com/Example', 'instagram'=>'https://www.instagram.com/example/', 'tiktok'=>null];
        $this->postJson('/storefront/socials', [...$links, 'instagram'=>'https://instagram.com.evil.test/example'])->assertUnprocessable();
        $this->postJson('/storefront/socials', [...$links, 'facebook'=>'javascript:alert(1)'])->assertUnprocessable();
        $this->postJson('/storefront/socials', $links)->assertOk();
        $this->getJson('/storefront/content')->assertJsonPath('socials.facebook', $links['facebook'])->assertJsonPath('socials.tiktok', null);
    }

    public function test_collection_and_consignment_preserve_cost_and_stock_and_keep_ownership_private(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->admin()->create());
        $watch = DB::table('watches')->find(1);
        $data = ['id'=>1, 'brand'=>$watch->brand, 'model'=>$watch->model, 'details'=>$watch->details, 'cost'=>$watch->cost, 'price'=>$watch->price, 'expected_version'=>1];
        $this->postJson('/watch', $data + ['collection'=>'invalid', 'consigned'=>true])->assertUnprocessable();
        $this->postJson('/watch', $data + ['collection'=>'ladies', 'consigned'=>true])->assertOk();
        $this->getJson('/catalog')->assertJsonPath('0.collection','ladies')->assertJsonMissingPath('0.consigned')->assertJsonMissingPath('0.cost');
        $this->getJson('/records')->assertJsonPath('watches.0.consigned', 1);
        $this->assertDatabaseHas('watches', ['id'=>1, 'stock'=>$watch->stock, 'cost'=>$watch->cost, 'consigned'=>true]);
        $this->postJson('/sell', ['watch_id'=>1, 'price'=>$watch->price, 'expected_stock'=>$watch->stock, 'expected_version'=>2])->assertOk();
        $this->assertDatabaseHas('orders', ['watch_id'=>1, 'cost'=>$watch->cost, 'price'=>$watch->price, 'status'=>'Paid']);
        $this->assertDatabaseHas('watches', ['id'=>1, 'stock'=>$watch->stock-1, 'consigned'=>true]);
    }
}
