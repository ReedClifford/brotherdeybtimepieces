<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function order(array $overrides = [])
    {
        return $this->postJson('/order', array_merge(['watch_id' => 1, 'customer' => 'Test Customer', 'contact' => '09171234567', 'terms' => true, 'expected_price' => 685000], $overrides));
    }

    private function admin(): void
    {
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_non_admin_is_blocked_from_private_records_and_modifications(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create());
        $this->getJson('/records')->assertForbidden();
        $this->postJson('/watch', [])->assertForbidden();
        $this->postJson('/manage/1', ['action' => 'Paid'])->assertForbidden();
        $this->postJson('/stock/1', [])->assertForbidden();
        $this->getJson('/stock-history/1')->assertForbidden();
        $this->getJson('/invoice/1')->assertForbidden();
        $this->getJson('/proof/1')->assertForbidden();
        $this->order(['dp_percent' => 20])->assertForbidden();
        $this->getJson('/catalog')->assertOk()->assertJsonMissingPath('0.cost')->assertJsonMissingPath('0.version');
        $this->admin();
        $this->getJson('/records')->assertOk()->assertJsonPath('watches.0.version', 1)->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_password_only_login_requires_designated_admin(): void
    {
        User::factory()->create(['email' => 'admin@store.local']);
        $this->postJson('/login', ['password' => 'password'])->assertUnprocessable();
        DB::table('users')->where('email', 'admin@store.local')->update(['is_admin' => true]);
        $this->postJson('/login', ['password' => 'password'])->assertOk();
        $this->getJson('/records')->assertOk();
        $this->postJson('/logout')->assertOk();
        $this->getJson('/records')->assertUnauthorized();
    }

    public function test_staff_can_manage_store_but_cannot_access_dashboard_report(): void
    {
        $this->seed();
        $staff = User::factory()->create(['email' => 'staff@store.local', 'is_staff' => true]);
        User::factory()->create(['email' => 'regular@store.local']);
        $this->postJson('/login', ['email' => 'regular@store.local', 'password' => 'password'])->assertUnprocessable();
        $this->postJson('/login', ['email' => 'staff@store.local', 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/login', ['email' => 'staff@store.local', 'password' => 'password'])->assertOk();
        $this->assertAuthenticatedAs($staff);
        $this->getJson('/records')->assertOk()->assertJsonPath('permissions.dashboard', false);
        $this->getJson('/dashboard/records')->assertForbidden();
        $this->getJson('/stock-history/1')->assertOk();
        $this->postJson('/expense', ['date'=>'2026-12-29','description'=>'Packaging','amount'=>100])->assertOk();
        $this->assertDatabaseHas('expenses', ['description'=>'Packaging','amount'=>100]);
        $this->postJson('/logout')->assertOk();
        $this->getJson('/dashboard/records')->assertUnauthorized();
        $this->admin();
        $this->getJson('/records')->assertOk()->assertJsonPath('permissions.dashboard', true);
        $this->getJson('/dashboard/records')->assertOk();
    }

    public function test_duplicate_and_retry_are_safe_and_price_is_confirmed(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $key = (string) Str::uuid();
        $first = $this->order(['request_key' => $key])->assertOk()->json('code');
        $this->order(['request_key' => $key, 'contact' => '+63 917 123 4567'])->assertOk()->assertJsonPath('code', $first);
        $this->order(['request_key' => $key, 'customer' => 'Different'])->assertConflict();
        $this->order(['contact' => '639171234567', 'request_key' => (string) Str::uuid()])->assertConflict()->assertJsonMissingPath('code');
        $this->assertDatabaseCount('orders', 1);
        $this->order(['contact' => str_repeat('x', 151)])->assertUnprocessable();
        $this->order(['expected_price' => null])->assertUnprocessable();
        $this->order(['contact' => 'other@example.invalid', 'expected_price' => 1])->assertConflict();
        $this->order(['contact' => 'other@example.invalid'])->assertOk();
        $this->admin();
        $this->postJson('/manage/1', ['action' => 'Cancelled'])->assertOk();
        $this->order(['request_key' => (string) Str::uuid()])->assertOk();
    }

    public function test_zero_price_and_missing_product_are_not_available(): void
    {
        $this->seed();
        $this->admin();
        $this->postJson('/watch', ['brand' => 'Test', 'model' => 'Zero', 'details' => '40 mm', 'price' => 0, 'cost' => 0, 'stock' => 1])->assertUnprocessable();
        DB::table('watches')->where('id', 1)->update(['price' => 0]);
        $this->getJson('/catalog')->assertJsonCount(3);
        $this->get('/watches/1')->assertNotFound();
        $this->get('/watches/99999')->assertNotFound();
        $this->order()->assertConflict();
        $this->get('/watches/2')->assertOk();
    }

    public function test_stock_edits_are_versioned_and_logged(): void
    {
        $this->seed();
        $this->admin();
        $edit = ['id' => 1, 'brand' => 'Rolex', 'model' => 'Submariner', 'details' => '40 mm', 'reference' => 'QA-1', 'condition' => 'Pre-owned', 'price' => 685000, 'cost' => 640000, 'expected_version' => 1];
        $this->postJson('/watch', $edit + ['stock' => 9])->assertUnprocessable();
        $this->postJson('/sell', ['watch_id' => 1, 'price' => 685000, 'expected_stock' => 2, 'expected_version' => 1])->assertOk();
        $this->postJson('/watch', $edit)->assertConflict();
        $this->postJson('/stock/1', ['quantity' => 3, 'reason' => 'New delivery', 'expected_version' => 1])->assertConflict();
        $this->postJson('/stock/1', ['quantity' => -2, 'reason' => 'Correction', 'expected_version' => 2])->assertConflict();
        $this->postJson('/stock/1', ['quantity' => 3, 'reason' => 'New delivery', 'expected_version' => 2])->assertOk();
        $this->postJson('/watch', array_merge($edit, ['expected_version' => '3']))->assertOk();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 4, 'version' => 4, 'reference' => 'QA-1']);
        $this->getJson('/stock-history/1')->assertJsonCount(2)->assertJsonPath('0.balance', 4)->assertJsonPath('1.quantity', -1);
    }

    public function test_loss_sale_requires_explicit_confirmation(): void
    {
        $this->seed();
        $this->admin();
        $sale = ['watch_id' => 1, 'price' => 1, 'expected_stock' => 2, 'expected_version' => 1];
        $this->postJson('/sell', $sale)->assertUnprocessable();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 2]);
        $this->postJson('/sell', $sale + ['accept_loss' => true])->assertOk();
        $this->postJson('/sell', $sale + ['accept_loss' => true])->assertConflict();
    }

    public function test_cancellation_settlement_and_stock_are_atomic(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $code = $this->order()->assertOk()->json('code');
        $this->admin();
        $this->postJson('/manage/1', ['action' => 'Deposit', 'deposit' => 10000])->assertOk();
        $this->postJson('/manage/1', ['action' => 'Payment', 'amount' => 5000, 'expected_balance' => 675000])->assertOk();
        $this->postJson('/manage/1', ['action' => 'Cancelled'])->assertUnprocessable();
        $this->postJson('/manage/1', ['action' => 'Cancelled', 'refund_amount' => 15001, 'cancellation_reason' => 'Customer request'])->assertUnprocessable();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
        $this->postJson('/manage/1', ['action' => 'Cancelled', 'refund_amount' => 5000, 'cancellation_reason' => 'Return installment; agreed deposit retained'])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => 1, 'status' => 'Cancelled', 'refund_amount' => 5000, 'retained_amount' => 10000]);
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 2, 'version' => 3]);
        $this->getJson('/stock-history/1')->assertJsonCount(2)->assertJsonPath('0.quantity', 1);
        $this->postJson('/manage/1', ['action' => 'Cancelled', 'refund_amount' => 0, 'cancellation_reason' => 'Repeat'])->assertConflict();
        $this->postJson('/preorder-status', ['code' => $code])->assertJsonPath('balance', 0)->assertJsonPath('refund_amount', 5000)->assertJsonPath('retained_amount', 10000);
        $this->postJson('/preorder-invoice', ['code' => $code])->assertNotFound();
    }

    public function test_fulfillment_and_payment_progress_are_independent(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $code = $this->order()->assertOk()->json('code');
        $this->admin();
        $this->postJson('/manage/1', ['action' => 'HandedOver'])->assertConflict();
        $this->postJson('/manage/1', ['action' => 'Paid'])->assertOk();
        $this->postJson('/preorder-status', ['code' => $code])->assertJsonPath('status', 'Paid')->assertJsonPath('fulfillment_status', 'Awaiting arrival');
        $this->postJson('/manage/1', ['action' => 'HandedOver'])->assertConflict();
        $this->postJson('/manage/1', ['action' => 'Ready'])->assertOk();
        $this->postJson('/manage/1', ['action' => 'HandedOver'])->assertOk();
        $this->postJson('/preorder-status', ['code' => $code])->assertJsonPath('status', 'Paid')->assertJsonPath('fulfillment_status', 'Handed over');
        $this->postJson('/manage/1', ['action' => 'Ready'])->assertConflict();
        $this->postJson('/manage/1', ['action' => 'HandedOver'])->assertConflict();
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 1]);
    }

    public function test_private_payment_proof_is_not_public_and_rejects_bad_upload(): void
    {
        Storage::fake('local');
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $this->order()->assertOk();
        $this->admin();
        $this->postJson('/manage/1', ['action' => 'Proof', 'image' => UploadedFile::fake()->create('bad.txt')])->assertUnprocessable();
        $this->postJson('/manage/1', ['action' => 'Proof', 'image' => UploadedFile::fake()->image('proof.jpg')])->assertOk();
        $this->get('/proof/1')->assertOk();
        $path = DB::table('orders')->where('id', 1)->value('proof');
        auth()->logout();
        $this->getJson('/proof/1')->assertUnauthorized();
        $this->get('/media?path='.$path)->assertNotFound();
    }
    public function test_legacy_contact_and_cancelled_order_reconciliation(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $this->order()->assertOk();
        DB::table('orders')->where('id', 1)->update(['contact' => '0917 123 4567', 'active_fingerprint' => null]);
        $this->order(['contact' => '+63 917 123 4567'])->assertConflict();
        $this->admin();
        $this->postJson('/manage/1', ['action' => 'Deposit', 'deposit' => 10000])->assertOk();
        $this->postJson('/manage/1', ['action' => 'Cancelled', 'refund_amount' => 0, 'cancellation_reason' => 'Legacy cancellation'])->assertOk();
        DB::table('orders')->where('id', 1)->update(['refund_amount' => null, 'retained_amount' => null, 'cancellation_reason' => null]);
        $this->postJson('/manage/1', ['action' => 'Reconcile', 'refund_amount' => 10000, 'cancellation_reason' => 'Refund confirmed'])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => 1, 'refund_amount' => 10000, 'retained_amount' => 0]);
        $this->assertDatabaseHas('watches', ['id' => 1, 'stock' => 2]);
        $this->postJson('/manage/1', ['action' => 'Reconcile', 'refund_amount' => 10000, 'cancellation_reason' => 'Again'])->assertConflict();
    }
    public function test_upgrade_preserves_existing_records_and_creates_opening_stock_ledger(): void
    {
        $this->seed();
        DB::table('watches')->where('id', 1)->update(['listing_type' => 'preorder']);
        $this->order()->assertOk();
        $before = DB::table('orders')->first();
        $watchCount = DB::table('watches')->count();
        $this->actingAs(User::factory()->admin()->create(['email' => 'admin@store.local']));
        $this->postJson('/manage/1', ['action' => 'Deposit', 'deposit' => 10000])->assertOk();
        $this->postJson('/manage/1', ['action' => 'Ready'])->assertOk();
        $migration = require database_path('migrations/2026_12_28_000007_store_integrity.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseHas('orders', ['id' => $before->id, 'code' => $before->code, 'status' => 'Ready', 'fulfillment_status' => 'Ready', 'deposit' => 10000]);
        $this->assertDatabaseCount('watches', $watchCount);
        $this->assertDatabaseHas('stock_movements', ['watch_id' => 1, 'quantity' => 1, 'balance' => 1, 'reason' => 'Opening balance (migration)']);
        $this->assertDatabaseHas('users', ['email' => 'admin@store.local', 'is_admin' => true]);
        $this->assertDatabaseHas('order_payments', ['order_id' => 1, 'amount' => 10000]);
    }
    public function test_preorder_is_restricted_to_preorder_listings(): void
    {
        $this->seed();
        $this->getJson('/catalog')->assertJsonPath('0.listing_type', 'in_stock');
        $this->order()->assertConflict();
        $this->assertDatabaseCount('orders', 0);
        $this->admin();
        $edit = ['id'=>1, 'brand'=>'Rolex', 'model'=>'Submariner Date', 'details'=>'41 mm', 'price'=>685000, 'cost'=>640000, 'expected_version'=>1];
        $this->postJson('/watch', $edit + ['listing_type'=>'invalid'])->assertUnprocessable();
        $this->postJson('/watch', $edit + ['listing_type'=>'preorder'])->assertOk();
        $this->getJson('/catalog')->assertJsonPath('0.listing_type', 'preorder');
        $this->postJson('/sell', ['watch_id'=>1, 'price'=>685000, 'expected_stock'=>2, 'expected_version'=>2])->assertConflict();
        auth()->logout();
        $this->order()->assertOk();
        DB::table('watches')->where('id', 1)->update(['stock'=>0]);
        $this->order(['contact'=>'another@example.invalid'])->assertConflict();
        $this->getJson('/catalog')->assertJsonCount(3);
        $this->get('/watches/1')->assertNotFound();
    }
}
