<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function sale(array $overrides = []): array
    {
        return array_replace([
            'item' => 'Seiko Speedtimer',
            'sale_reference' => 'SSC911',
            'serial_number' => '00123',
            'customer' => 'Supplier client',
            'contact' => '09171234567',
            'cost' => 20000,
            'price' => 27000,
            'sold' => today()->subDays(2)->toDateString(),
            'request_key' => (string) Str::uuid(),
        ], $overrides);
    }

    public function test_supplier_sale_is_paid_warrantied_idempotent_and_not_stocked(): void
    {
        $this->seed();
        $watches = DB::table('watches')->get()->toArray();
        $movements = DB::table('stock_movements')->count();
        $this->actingAs(User::factory()->create(['is_staff' => true]));
        $d = $this->sale();
        $code = $this->postJson('/sales/supplier', $d)->assertOk()->json('code');
        $this->postJson('/sales/supplier', $d)->assertOk()->assertJsonPath('code', $code);
        $this->postJson('/sales/supplier', array_replace($d, ['price' => 28000]))->assertConflict();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('orders', ['watch_id' => null, 'direct_sale' => true, 'code' => $code, 'status' => 'Paid', 'cost' => 20000, 'price' => 27000, 'sale_reference' => 'SSC911', 'contact' => '+639171234567']);
        $this->assertEquals($watches, DB::table('watches')->get()->toArray());
        $this->assertDatabaseCount('stock_movements', $movements);
        $this->assertDatabaseHas('order_payments', ['order_id' => 1, 'amount' => 27000, 'paid_on' => $d['sold'], 'kind' => 'Full payment']);
        $this->getJson('/records')->assertOk()->assertJsonPath('orders.0.balance', 0)->assertJsonPath('orders.0.watch_id', null);
        $this->getJson('/invoice/1')->assertOk()->assertJsonPath('serial_number', '00123');
        $this->postJson('/warranty', ['code' => $code])->assertOk()->assertJsonPath('customer', 'Supplier client')->assertJsonPath('end', today()->subDays(2)->addYearNoOverflow()->toDateString());
        $this->getJson('/catalog')->assertJsonMissing(['model' => 'Seiko Speedtimer']);

        $change = array_replace($d, ['expected_version' => 1, 'price' => 29000, 'cost' => 21000, 'customer' => 'New name', 'sold' => today()->toDateString(), 'expires' => today()->addYearNoOverflow()->toDateString()]);
        $this->postJson('/sales/1/edit', $change)->assertOk();
        $this->assertDatabaseHas('orders', ['code' => $code, 'watch_id' => null, 'sale_version' => 2, 'price' => 29000, 'cost' => 21000, 'customer' => 'New name']);
        $this->assertDatabaseHas('order_payments', ['order_id' => 1, 'amount' => 29000, 'paid_on' => today()->toDateString()]);
        $this->assertDatabaseCount('sale_revisions', 1);
        $this->assertDatabaseCount('stock_movements', $movements);
        $this->postJson('/sales/1/edit', $change)->assertConflict();
        $this->getJson('/invoice/1')->assertOk()->assertJsonPath('price', 29000);
        $this->postJson('/warranty', ['code' => $code])->assertOk()->assertJsonPath('customer', 'New name');
    }

    public function test_inventory_sale_correction_does_not_deduct_stock_twice(): void
    {
        $this->seed();
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $code = $this->postJson('/sell', ['watch_id'=>1, 'price'=>685000, 'expected_stock'=>2, 'expected_version'=>1])->assertOk()->json('code');
        $movements = DB::table('stock_movements')->count();
        $d = $this->sale(['cost'=>630000, 'price'=>690000, 'expected_version'=>1, 'item'=>'Corrected model', 'reason'=>'Corrected invoice']);
        $this->postJson('/sales/1/edit', $d)->assertOk();
        $this->assertDatabaseHas('orders',['id'=>1,'watch_id'=>1,'code'=>$code,'price'=>690000,'item'=>'Corrected model']);
        $this->assertDatabaseHas('watches',['id'=>1,'stock'=>1,'version'=>2]);
        $this->assertDatabaseCount('stock_movements',$movements);
        $this->assertDatabaseHas('sale_revisions',['order_id'=>1,'user_id'=>$user->id,'reason'=>'Corrected invoice']);
        $this->postJson('/manage/1',['action'=>'Warranty','serial_number'=>'new'])->assertOk();
        $this->postJson('/sales/1/edit', array_replace($d,['expected_version'=>2]))->assertConflict();
        $this->getJson('/invoice/1')->assertOk()->assertJsonPath('payments.0.amount',690000);
    }

    public function test_validation_access_and_preorder_payment_history(): void
    {
        $this->seed();
        $d = $this->sale();
        $this->postJson('/sales/supplier',$d)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->postJson('/sales/supplier',$d)->assertForbidden();
        $this->postJson('/sales/1/edit',$d)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/sales/supplier',array_replace($d,['price'=>1]))->assertUnprocessable();
        $this->postJson('/sales/supplier',array_replace($d,['sold'=>today()->addDay()->toDateString()]))->assertUnprocessable();
        $this->assertDatabaseCount('orders',0);

        DB::table('watches')->where('id',1)->update(['listing_type'=>'preorder']);
        $this->postJson('/order',['watch_id'=>1,'customer'=>'Preorder buyer','contact'=>'buyer@example.invalid','terms'=>true,'expected_price'=>685000])->assertOk();
        $edit = $this->sale(['cost'=>600000,'price'=>685000,'sold'=>today()->toDateString(),'expected_version'=>1]);
        $this->postJson('/sales/1/edit',$edit)->assertConflict();
        $this->postJson('/manage/1',['action'=>'Deposit','deposit'=>100000])->assertOk();
        $this->postJson('/manage/1',['action'=>'Paid'])->assertOk();
        $original = DB::table('order_payments')->get()->toArray();
        $this->postJson('/sales/1/edit',array_replace($edit,['price'=>690000]))->assertConflict();
        $this->postJson('/sales/1/edit',$edit)->assertOk();
        $this->assertEquals($original,DB::table('order_payments')->get()->toArray());
        $this->getJson('/invoice/1')->assertOk()->assertJsonPath('price',685000);
    }
}
