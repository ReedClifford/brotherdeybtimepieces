<?php
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
class AuditProbeTest extends TestCase {
 use RefreshDatabase;
 private function requestOrder($overrides=[]) {return $this->postJson('/order',array_merge(['watch_id'=>1,'customer'=>'QA','contact'=>'qa@example.invalid','terms'=>true],$overrides));}
 public function test_duplicate_and_invalid_contacts_are_accepted():void {
  $this->seed(); $a=$this->requestOrder();$b=$this->requestOrder();$c=$this->requestOrder(['contact'=>'x']);
  $a->assertOk();$b->assertOk();$c->assertOk();
  $this->assertNotEquals($a->json('code'),$b->json('code'));
  $this->assertDatabaseCount('orders',3);
  fwrite(STDERR,"OBSERVATION identical orders produce distinct codes; invalid contact x accepted.\n");
 }
 public function test_zero_price_cannot_be_paid():void {
  $this->seed();DB::table('watches')->where('id',1)->update(['price'=>0]);
  $this->getJson('/catalog')->assertJsonPath('0.price',0);
  $this->requestOrder()->assertOk();$this->actingAs(User::factory()->create());
  $this->postJson('/manage/1',['action'=>'Paid'])->assertConflict();
  fwrite(STDERR,"OBSERVATION zero price watch can be requested but cannot be paid.\n");
 }
 public function test_cancellation_does_not_record_refund_or_forfeiture():void {
  $this->seed();$code=$this->requestOrder()->json('code');$this->actingAs(User::factory()->create());
  $this->postJson('/manage/1',['action'=>'Deposit','deposit'=>10000])->assertOk();
  $this->postJson('/manage/1',['action'=>'Payment','amount'=>5000,'expected_balance'=>675000])->assertOk();
  $this->postJson('/manage/1',['action'=>'Cancelled'])->assertOk();
  $this->assertDatabaseHas('watches',['id'=>1,'stock'=>2]);
  $this->assertDatabaseHas('orders',['id'=>1,'status'=>'Cancelled']);
  $this->assertDatabaseCount('order_payments',2);
  $this->postJson('/preorder-status',['code'=>$code])->assertJsonPath('balance',670000);
  fwrite(STDERR,"OBSERVATION Cancelled order retains DP and installment with no refund or forfeiture entry; stock restored.\n");
 }
 public function test_public_missing_watch_returns_success_and_generic_user_can_admin():void{
  $this->get('/watches/999999')->assertOk();
  $this->actingAs(User::factory()->create());
  $this->getJson('/records')->assertOk();
  fwrite(STDERR,"OBSERVATION nonexistent product HTTP 200; ordinary authenticated user can read admin records.\n");
 }
 public function test_zero_price_and_stale_stock_admin_edit_validation():void {
  $this->seed();$this->actingAs(User::factory()->create());
  $data=['id'=>1,'brand'=>'Rolex','model'=>'Submariner Date','details'=>'40 mm','price'=>0,'cost'=>640000,'stock'=>2];
  $this->postJson('/watch',$data)->assertOk();
  $this->assertDatabaseHas('watches',['id'=>1,'price'=>0]);
  $this->postJson('/sell',['watch_id'=>1,'price'=>1,'expected_stock'=>2])->assertOk();
  $this->postJson('/watch',$data)->assertOk();
  $this->assertDatabaseHas('watches',['id'=>1,'stock'=>2]);
  fwrite(STDERR,"OBSERVATION same stale watch edit restores stock after direct sale; 0 price and cost loss accepted.\n");
 }
}
