<?php

namespace Tests\Feature;

use App\Mail\BirthdayGiftCode;
use App\Mail\BirthdayGiftReceipt;
use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Services\Birthdays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class GiftInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void {
        parent::setUp();
        $this->travelTo(now()->setTime(12, 0));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Mail::fake();
    }
    private function birthday(string $id = 'recipient'): BirthdayEvent {
        Member::create(['id'=>$id,'name'=>$id,'unit'=>'Phân hiệu','email'=>$id.'@example.test','day'=>today()->day,'month'=>today()->month,'active'=>true]);
        app(Birthdays::class)->sync();
        return BirthdayEvent::where('member',$id)->firstOrFail();
    }
    private function unlock(BirthdayEvent $event): void {
        $this->postJson(route('card.code',$event))->assertOk();
        $code = Mail::sent(BirthdayGiftCode::class)->last()->code;
        $this->postJson(route('card.unlock',$event),['code'=>$code])->assertOk();
    }
    public function test_only_admin_can_mark_individual_gifts_collected_without_changing_stock(): void {
        $event = $this->birthday();
        $this->unlock($event);
        $item = DB::table('gift_inventory')->insertGetId(['name'=>'Quà xác nhận','quantity'=>2,'active'=>true]);
        $this->postJson(route('gift.draw',$event),['request_id'=>(string) Str::uuid()])->assertOk();
        $award = DB::table('gift_awards')->first();
        $this->patch(route('admin.gifts.collected',$award->id))->assertRedirect('/admin');
        $this->assertNull(DB::table('gift_awards')->where('id',$award->id)->value('collected_at'));
        $this->withSession(['admin'=>true])->get('/admin?section=gifts')->assertOk()->assertSee('Chưa nhận')->assertSee('Đánh dấu đã nhận');
        $this->patch(route('admin.gifts.collected',$award->id))->assertRedirect('/admin?section=gifts')->assertSessionHas('success');
        $collectedAt = DB::table('gift_awards')->where('id',$award->id)->value('collected_at');
        $this->assertNotNull($collectedAt);
        $this->travel(5)->minutes();
        $this->patch(route('admin.gifts.collected',$award->id))->assertRedirect();
        $this->assertSame($collectedAt,DB::table('gift_awards')->where('id',$award->id)->value('collected_at'));
        $this->assertDatabaseHas('gift_inventory',['id'=>$item,'quantity'=>1]);
        $this->assertDatabaseCount('gift_awards',1);
        $this->get('/admin?section=gifts')->assertOk()->assertSee('Đã nhận')->assertDontSee('Đánh dấu đã nhận');
        $this->patch(route('admin.gifts.collected',999999))->assertNotFound();
    }
    public function test_inventory_and_grants_require_admin_and_validate_inputs(): void {
        $event = $this->birthday();
        $this->get(route('admin.inventory'))->assertRedirect('/admin');
        $this->post(route('admin.inventory.store'),['name'=>'Custom','quantity'=>3])->assertRedirect('/admin');
        $this->post(route('admin.spins.grant',$event),['quantity'=>1,'reason'=>'Extra'])->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->get(route('admin.inventory'))->assertOk()->assertSee('recipient');
        $this->post(route('admin.inventory.store'),['name'=>'Quà mới','quantity'=>3])->assertSessionHasNoErrors();
        $item = DB::table('gift_inventory')->where('name','Quà mới')->first();
        $this->put(route('admin.inventory.update',$item->id),['name'=>'Quà mới','quantity'=>-1])->assertSessionHasErrors('quantity');
        $this->put(route('admin.inventory.update',$item->id),['name'=>'Quà đã sửa','quantity'=>2])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gift_inventory',['id'=>$item->id,'quantity'=>2,'active'=>false]);
        $this->post(route('admin.spins.grant',$event),['quantity'=>0,'reason'=>'Extra'])->assertSessionHasErrors('quantity');
        $this->post(route('admin.spins.grant',$event),['quantity'=>2,'reason'=>'Sinh nhật bổ sung'])->assertSessionHasNoErrors();
        $this->assertSame(2,(int)$event->fresh()->bonus_spins);
        $this->assertDatabaseHas('gift_spin_grants',['event'=>$event->id,'quantity'=>2,'reason'=>'Sinh nhật bổ sung']);
    }
    public function test_bonus_spins_keep_history_and_replaying_a_request_does_not_consume_stock(): void {
        $event = $this->birthday(); $this->unlock($event);
        $inventory = DB::table('gift_inventory')->insertGetId(['name'=>'Bình giữ nhiệt','quantity'=>3,'active'=>true]);
        $first = (string) Str::uuid();
        $this->postJson(route('gift.draw',$event),['request_id'=>$first])->assertOk()->assertJsonPath('prize','Bình giữ nhiệt')->assertJsonPath('remaining_spins',0);
        $this->withSession(['admin'=>true])->post(route('admin.spins.grant',$event),['quantity'=>1,'reason'=>'Tặng thêm'])->assertSessionHasNoErrors();
        $this->withSession(['admin'=>false])->postJson(route('gift.draw',$event),['request_id'=>$first])->assertOk()->assertJsonPath('already_drawn',true)->assertJsonPath('remaining_spins',1);
        $this->assertDatabaseHas('gift_inventory',['id'=>$inventory,'quantity'=>2]);
        $this->assertDatabaseCount('gift_awards',1);
        $this->get(route('events.show',$event))->assertOk()->assertSee('data-completed="0"',false);
        $second = (string) Str::uuid();
        $this->postJson(route('gift.draw',$event),['request_id'=>$second])->assertOk()->assertJsonPath('already_drawn',false)->assertJsonPath('remaining_spins',0);
        $this->postJson(route('gift.draw',$event),['request_id'=>$second])->assertOk()->assertJsonPath('already_drawn',true);
        $this->postJson(route('gift.draw',$event),['request_id'=>(string) Str::uuid()])->assertOk()->assertJsonPath('already_drawn',true);
        $this->assertDatabaseCount('gift_awards',2);
        $this->assertDatabaseHas('gift_inventory',['id'=>$inventory,'quantity'=>1]);
        Mail::assertSent(BirthdayGiftReceipt::class,2);
        $this->withSession(['admin'=>true])->get('/admin?section=gifts')->assertOk()->assertSee('Bình giữ nhiệt');
    }
    public function test_out_of_stock_and_disabled_gifts_do_not_consume_turns(): void {
        $event = $this->birthday(); $other = $this->birthday('other'); $this->unlock($event);
        DB::table('gift_inventory')->insert(['name'=>'Disabled','quantity'=>100,'active'=>false]);
        $id = (string) Str::uuid();
        $this->postJson(route('gift.draw',$event),['request_id'=>$id])->assertUnprocessable();
        $this->assertDatabaseCount('gift_awards',0);
        $inventory = DB::table('gift_inventory')->insertGetId(['name'=>'Last gift','quantity'=>1,'active'=>true]);
        $this->postJson(route('gift.draw',$event),['request_id'=>$id])->assertOk()->assertJsonPath('prize','Last gift');
        $this->unlock($other);
        $this->postJson(route('gift.draw',$other),['request_id'=>(string) Str::uuid()])->assertUnprocessable();
        $this->assertDatabaseHas('gift_inventory',['id'=>$inventory,'quantity'=>0]);
        $this->assertSame(1,$other->fresh()->remainingGiftSpins());
    }
    public function test_bonus_can_be_used_after_birthday_and_is_scoped_to_recipient(): void {
        $event = $this->birthday(); $other = $this->birthday('other'); $this->unlock($event);
        DB::table('gift_inventory')->insert(['name'=>'Bonus','quantity'=>3,'active'=>true]);
        $this->travel(1)->days();
        $this->postJson(route('gift.draw',$event),['request_id'=>(string) Str::uuid()])->assertForbidden();
        $this->withSession(['admin'=>true])->post(route('admin.spins.grant',$event),['quantity'=>1,'reason'=>'Nhận quà muộn'])->assertSessionHasNoErrors();
        $this->withSession(['admin'=>false])->postJson(route('gift.draw',$other),['request_id'=>(string) Str::uuid()])->assertUnprocessable();
        $id = (string) Str::uuid();
        $this->postJson(route('gift.draw',$event),['request_id'=>$id])->assertOk()->assertJsonPath('remaining_spins',0);
        $this->postJson(route('gift.draw',$event),['request_id'=>$id])->assertOk()->assertJsonPath('already_drawn',true);
        $this->postJson(route('gift.draw',$event),['request_id'=>(string) Str::uuid()])->assertForbidden();
        $this->assertDatabaseCount('gift_awards',1);
    }
}
