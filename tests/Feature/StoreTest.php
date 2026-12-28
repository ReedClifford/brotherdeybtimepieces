<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_warranty_shows_coverage_and_buyer_name_only(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $code = $this->postJson('/order', ['watch_id'=>1, 'expected_price'=>685000, 'customer'=>'Example', 'contact'=>'qa@example.invalid','terms'=>true])->json('code');
        $this->postJson('/warranty', ['code'=>'NOTFOUND'])->assertNotFound();
        $this->postJson('/warranty', compact('code'))->assertJsonPath('coverage','pending');
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/manage/1', ['action'=>'Paid'])->assertOk();
        auth()->logout();
        $this->postJson('/warranty', compact('code'))->assertJsonPath('coverage','active')
            ->assertJsonPath('customer','Example')->assertJsonMissingPath('price')->assertJsonMissingPath('contact');
        $this->travel(367)->days();
        $this->postJson('/warranty', compact('code'))->assertJsonPath('coverage','expired');
    }

    public function test_preorder_eta_is_admin_managed_and_visible_on_the_same_link(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $data = ['watch_id'=>1, 'expected_price'=>685000, 'customer'=>'Sample', 'contact'=>'qa@example.invalid', 'terms'=>true, 'eta'=>today()->addWeek()->toDateString()];
        $this->postJson('/order', $data)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $code = $this->postJson('/order', $data)->assertOk()->json('code');
        $this->postJson('/preorder-status', compact('code'))->assertJsonPath('eta', $data['eta']);
        $this->postJson('/manage/1',['action'=>'ETA','eta'=>'invalid'])->assertUnprocessable();
        $this->postJson('/manage/1',['action'=>'Paid'])->assertOk();
        $date = today()->addWeeks(2)->toDateString();
        $this->postJson('/manage/1',['action'=>'ETA','eta'=>$date])->assertOk();
        auth()->logout();
        $this->postJson('/preorder-status', compact('code'))->assertJsonPath('eta',$date)->assertJsonPath('status','Paid');
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/manage/1',['action'=>'ETA','eta'=>''])->assertOk();
        $this->postJson('/preorder-status', compact('code'))->assertJsonPath('eta',null);
    }

    public function test_purchase(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $this->getJson('/records')->assertUnauthorized();
        $this->getJson('/catalog')->assertJsonCount(4)->assertJsonMissingPath('0.cost');
        $code = $this->postJson('/order', ['watch_id' => 1, 'expected_price' => 685000, 'customer' => 'Test', 'contact' => 'qa@example.invalid', 'terms' => true])->assertOk()->json('code');
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/manage/1', ['action' => 'Paid'])->assertOk();
        $this->postJson('/manage/1', ['action' => 'Paid'])->assertStatus(409);
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
        $this->postJson('/lookup', compact('code'))->assertJson(['status' => 'Paid', 'expires' => today()->addYearNoOverflow()->toDateString()])->assertJsonMissingPath('customer');
    }

    public function test_galleries_and_transaction_privacy(): void
    {
        Storage::fake('local');
        $this->postJson('/transaction-post')->assertUnauthorized();
        $this->actingAs(User::factory()->admin()->create());
        $photos = fn () => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')];
        $this->postJson('/watch', ['images' => $photos(), 'layout' => '[1,0]', 'brand' => 'Test', 'model' => 'One', 'details' => '40 mm', 'price' => 900, 'cost' => 500, 'stock' => 1, 'specifications' => 'Dial: Blue'])->assertOk();
        $w = $this->getJson('/catalog')->assertJsonPath('0.specifications', 'Dial: Blue')->json('0');
        $this->get('/media?path='.$w['photo'])->assertOk();
        $this->get('/media?path=proofs/private.jpg')->assertNotFound();
        $this->assertCount(1, json_decode($w['gallery']));
        $data = ['title' => 'Watch sold', 'caption' => 'Collected', 'date' => '2026-12-01', 'published' => 0];
        $this->postJson('/transaction-post', $data + ['images' => $photos()])->assertOk();
        $this->getJson('/transactions')->assertJsonCount(0);
        $data['id'] = 1;
        $data['published'] = 1;
        $this->postJson('/transaction-post', $data)->assertOk();
        $p = $this->getJson('/transactions')->assertJsonCount(1)->json('0');
        $this->assertNotContains('contact', array_keys($p));
        $this->get('/media?path='.json_decode($p['gallery'])[0])->assertOk();
        $this->postJson('/transaction-post', $data + ['layout' => '["proofs/private.jpg"]'])->assertStatus(422);
        $data['published'] = 0;
        $this->postJson('/transaction-post', $data)->assertOk();
        auth()->logout();
        $this->get('/media?path='.$p['photo'])->assertNotFound();
    }

    public function test_deposits_and_walk_in_sales(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $order = ['customer' => 'Test', 'contact' => 'qa@example.invalid', 'watch_id' => 1, 'expected_price' => 685000];
        $this->postJson('/order', $order)->assertUnprocessable();
        $code = $this->postJson('/order', $order + ['terms' => true])->assertOk()->json('code');
        $this->postJson('/order', array_merge($order, ['terms' => true, 'contact' => 'second@example.invalid']))->assertOk();
        $sale = ['watch_id' => 1, 'price' => 600000, 'expected_stock' => 1, 'accept_loss' => true];
        $this->postJson('/sell', $sale)->assertUnauthorized();
        $this->actingAs(User::factory()->admin()->create());
        $deposit = ['action' => 'Deposit', 'deposit' => 10000];
        $this->postJson('/manage/1', ['action' => 'Ready'])->assertConflict();
        $this->postJson('/manage/1', $deposit)->assertOk();
        $this->postJson('/manage/1', $deposit)->assertConflict();
        $this->postJson('/manage/2', $deposit)->assertOk();
        $this->postJson('/manage/2', ['action' => 'Cancelled', 'refund_amount' => 0, 'cancellation_reason' => 'Customer cancelled'])->assertOk();
        $this->postJson('/manage/1', ['action' => 'Ready'])->assertOk();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
        $this->postJson('/lookup', compact('code'))->assertJson(['deposit' => 10000, 'status' => 'Ready'])->assertJsonMissingPath('contact');
        $this->postJson('/manage/1', ['action' => 'Paid'])->assertOk();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'in_stock']);
        $direct = $this->postJson('/sell', $sale)->assertOk()->json('code');
        $this->postJson('/preorder-invoice', ['code' => $direct])->assertNotFound();
        $this->postJson('/preorder-status', ['code' => $direct])->assertNotFound();
        $this->postJson('/lookup', ['code' => $direct])->assertOk()->assertJsonPath('status', 'Paid');
        $this->postJson('/preorder-status', compact('code'))->assertOk();
        $this->postJson('/sell', $sale)->assertConflict();
        $this->assertDatabaseHas('orders', ['price' => 600000, 'status' => 'Paid', 'direct_sale' => true]);
        $this->getJson('/catalog')->assertJsonCount(3);
    }

    public function test_required_percentage_and_photo(): void
    {
        Storage::fake('local');
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $data = ['watch_id' => 1, 'expected_price' => 685000, 'customer' => 'Sample', 'contact' => 'qa@example.invalid', 'terms' => true];
        $this->postJson('/order', $data + ['dp_percent' => 10])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/order', $data + ['dp_percent' => 101])->assertUnprocessable();
        $code = $this->postJson('/order', $data + ['dp_percent' => 10, 'watch_image' => UploadedFile::fake()->image('watch.jpg')])->assertOk()->json('code');
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 2]);
        auth()->logout();
        $this->postJson('/preorder-status', compact('code'))->assertJson(['customer' => 'Sample', 'photo' => 'private', 'dp_percent' => 10, 'dp_required' => 68500, 'deposit' => 0, 'status' => 'Pending'])->assertJsonMissingPath('contact');
        $this->postJson('/preorder-photo', compact('code'))->assertOk();
        $this->postJson('/preorder-photo', ['code' => 'wrong'])->assertNotFound();
        $this->postJson('/lookup', compact('code'))->assertJsonMissingPath('customer');
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/manage/1', ['action' => 'Deposit', 'deposit' => 10])->assertUnprocessable();
        $this->postJson('/manage/1', ['action' => 'Deposit', 'deposit' => 68500])->assertOk();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
    }

    public function test_invoice_requires_full_payment(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $code = $this->postJson('/order', ['watch_id' => 1, 'expected_price' => 685000, 'customer' => 'Sample', 'contact' => 'qa@example.invalid', 'terms' => true])->json('code');
        $this->getJson('/invoice/1')->assertUnauthorized();
        $this->postJson('/preorder-invoice', compact('code'))->assertNotFound();
        $this->actingAs(User::factory()->admin()->create());
        $this->getJson('/invoice/1')->assertNotFound();
        $this->postJson('/manage/1', ['action' => 'Deposit', 'deposit' => 85000])->assertOk();
        $this->getJson('/invoice/1')->assertNotFound();
        $payment = ['action' => 'Payment', 'amount' => 100000, 'expected_balance' => 600000];
        $this->postJson('/manage/1', $payment)->assertOk();
        $this->postJson('/manage/1', $payment)->assertConflict();
        $this->postJson('/manage/1', ['action' => 'Payment', 'amount' => 500001, 'expected_balance' => 500000])->assertUnprocessable();
        $this->getJson('/invoice/1')->assertNotFound();
        $this->postJson('/preorder-status', compact('code'))->assertJsonPath('balance', 500000);
        $this->postJson('/preorder-invoice', compact('code'))->assertNotFound();
        $this->postJson('/manage/1', ['action' => 'Payment', 'amount' => 500000, 'expected_balance' => 500000])->assertOk();
        $this->getJson('/invoice/1')->assertOk()->assertJsonCount(3, 'payments')->assertJsonPath('payments.0.amount', 85000)->assertJsonPath('payments.1.amount', 100000)->assertJsonPath('payments.2.amount', 500000);
        auth()->logout();
        $pdf = $this->postJson('/preorder-invoice', compact('code'))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->assertDownload("Invoice-$code.pdf");
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        if (getenv('INVOICE_PREVIEW')) {
            file_put_contents(storage_path('invoice-preview.pdf'), $pdf->getContent());
        }
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
    }
}

