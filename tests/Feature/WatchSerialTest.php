<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WatchSerialTest extends TestCase
{
    use RefreshDatabase;

    public function test_serial_is_optional_per_sale_and_visible_only_through_private_transaction_code(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->admin()->create());
        $first = ['watch_id'=>1, 'price'=>685000, 'expected_stock'=>2, 'expected_version'=>1];
        $this->postJson('/sell', $first + ['serial_number'=>str_repeat('A',101)])->assertUnprocessable()->assertJsonValidationErrors('serial_number');
        $this->assertDatabaseHas('watches', ['id'=>1,'stock'=>2,'version'=>1]);
        $this->assertDatabaseCount('orders',0);
        $code1 = $this->postJson('/sell',$first+['serial_number'=>'000251-A9'])->assertOk()->json('code');
        $code2 = $this->postJson('/sell',['watch_id'=>1,'price'=>685000,'expected_stock'=>1,'expected_version'=>2])->assertOk()->json('code');
        $this->assertDatabaseHas('orders',['code'=>$code1,'serial_number'=>'000251-A9']);
        $this->assertDatabaseHas('orders',['code'=>$code2,'serial_number'=>null]);
        $this->assertDatabaseHas('watches',['id'=>1,'stock'=>0,'version'=>3]);
        $this->getJson('/invoice/1')->assertOk()->assertJsonPath('serial_number','000251-A9');
        $this->getJson('/records')->assertOk()->assertJsonPath('orders.1.serial_number','000251-A9');
        auth()->logout();
        $this->postJson('/warranty',['code'=>$code1])->assertOk()->assertJsonPath('serial_number','000251-A9')->assertJsonPath('coverage','active')->assertJsonPath('customer','Walk-in customer')->assertJsonMissingPath('contact')->assertJsonMissingPath('price')->assertHeader('Cache-Control','no-store, private');
        $this->postJson('/warranty',['code'=>$code2])->assertOk()->assertJsonPath('serial_number',null);
        $this->getJson('/catalog')->assertOk()->assertJsonMissingPath('0.serial_number');
        $this->postJson('/manage/1',['action'=>'Warranty','serial_number'=>'FAIL'])->assertUnauthorized();
        $this->postJson('/warranty',['code'=>'BD-INVALID'])->assertNotFound();
    }

    public function test_serial_can_be_added_or_corrected_on_paid_preorder_without_changing_warranty_expiry(): void
    {
        $this->seed();
        DB::table('watches')->where('id',1)->update(['listing_type'=>'preorder']);
        $code = $this->postJson('/order',['watch_id'=>1,'expected_price'=>685000,'customer'=>'QA','contact'=>'qa@example.invalid','terms'=>true,'serial_number'=>'CLIENT-INJECTED'])->assertOk()->json('code');
        $this->postJson('/warranty',compact('code'))->assertJsonPath('serial_number',null);
        $this->actingAs(User::factory()->admin()->create());
        $this->postJson('/manage/1',['action'=>'Warranty','serial_number'=>'ABC'])->assertConflict();
        $this->postJson('/manage/1',['action'=>'Paid'])->assertOk();
        $expiry=today()->addYearNoOverflow()->toDateString();
        $this->postJson('/manage/1',['action'=>'Warranty','serial_number'=>'001-XYZ'])->assertOk();
        $this->postJson('/warranty',compact('code'))->assertJsonPath('serial_number','001-XYZ')->assertJsonPath('end',$expiry);
        $this->postJson('/manage/1',['action'=>'Warranty','expires'=>$expiry])->assertOk();
        $this->postJson('/warranty',compact('code'))->assertJsonPath('serial_number','001-XYZ');
        $this->postJson('/manage/1',['action'=>'Warranty','serial_number'=>str_repeat('X',101)])->assertUnprocessable();
        $this->postJson('/manage/1',['action'=>'Warranty','serial_number'=>''])->assertOk();
        $this->postJson('/warranty',compact('code'))->assertJsonPath('serial_number',null)->assertJsonPath('end',$expiry);
    }
}
