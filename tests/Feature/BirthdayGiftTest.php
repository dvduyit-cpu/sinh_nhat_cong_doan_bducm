<?php
namespace Tests\Feature;

use App\Http\Controllers\GiftController;
use App\Mail\BirthdayGiftCode;
use App\Mail\BirthdayGiftReceipt;
use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Services\Birthdays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BirthdayGiftTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->travelTo(now()->setTime(12,0));
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Mail::fake();
        DB::table('gift_inventory')->update(['quantity'=>100]);
    }
    private function birthday(string $id='person',?string $email='person@example.test'): BirthdayEvent {
        Member::create(['id'=>$id,'name'=>'Nguyễn An','unit'=>'Văn phòng','email'=>$email,'day'=>today()->day,'month'=>today()->month,'active'=>true,'gender'=>'female','card_color'=>'blue']);
        app(Birthdays::class)->sync();
        return BirthdayEvent::where('member',$id)->firstOrFail();
    }
    private function code(BirthdayEvent $event): string {
        $this->postJson(route('gift.code',$event),['email'=>'attacker@example.test'])->assertOk()->assertJsonMissingPath('code');
        $sent=Mail::sent(BirthdayGiftCode::class)->last();
        $this->assertTrue($sent->hasTo($event->person->email));
        return $sent->code;
    }
    public function test_card_requires_valid_email_code_and_does_not_draw_a_prize(): void {
        $event=$this->birthday();
        $this->postJson(route('card.unlock',$event),['code'=>'000000'])->assertUnprocessable();
        $code=$this->code($event);
        $this->postJson(route('card.unlock',$event),['code'=>$code])->assertOk()->assertJsonPath('url',route('events.show',$event))->assertSessionHas('unlocked_cards.'.$event->id,true);
        $this->assertNull(DB::table('gift_draws')->value('prize'));
        $this->flushSession();$this->travel(24)->hours();
        $this->postJson(route('card.unlock',$event),['code'=>$code])->assertUnprocessable();
    }
    public function test_code_is_only_emailed_to_registered_member_and_one_prize_is_permanent(): void {
        $event=$this->birthday();$code=$this->code($event);
        $this->assertNotSame($code,DB::table('gift_draws')->value('code_hash'));
        $response=$this->postJson(route('gift.draw',$event),['code'=>$code])->assertOk()->assertJsonPath('already_drawn',false);
        $prize=$response->json('prize');
        $response->assertJsonPath('receipt_sent',true);
        Mail::assertSent(BirthdayGiftReceipt::class,fn($mail)=>$mail->hasTo('person@example.test')&&$mail->prize===$prize&&$mail->recipientName==='Nguyễn An');
        $this->assertContains($prize,GiftController::PRIZES);
        $this->flushSession();
        $this->postJson(route('gift.draw',$event),['code'=>$code])->assertOk()->assertJsonPath('prize',$prize)->assertJsonPath('already_drawn',true);
        Mail::assertSent(BirthdayGiftReceipt::class,1);
        $this->postJson(route('gift.code',$event))->assertUnprocessable();
        $this->assertDatabaseCount('gift_draws',1);
        $this->get('/')->assertOk()->assertDontSee('gift-draw-form')->assertDontSee('person@example.test');
        $this->withSession(['admin'=>true])->get('/admin')->assertOk()->assertSee($prize);
    }
    public function test_personal_page_and_present_are_scoped_to_unlocked_recipient(): void {
        $first=$this->birthday();$second=$this->birthday('second','second@example.test');
        $first->wishes()->create(['id'=>'first-wish','sender'=>'A friend','message'=>'A special wish only for the first person','status'=>'approved','time'=>now()]);
        $second->wishes()->create(['id'=>'second-wish','sender'=>'Another friend','message'=>'A private wish for the second person','status'=>'approved','time'=>now()]);
        $this->get('/')->assertOk()->assertDontSee('background-music.js');
        $this->get(route('events.show',$first))->assertOk()->assertSee('data-personal-unlock',false)->assertDontSee('A special wish only for the first person')->assertDontSee('personal-gift-form')->assertDontSee('background-music.js');
        $code=$this->code($first);
        $this->postJson(route('card.unlock',$first),['code'=>$code])->assertOk();
        $this->get(route('events.show',$first))->assertOk()->assertSee('A special wish only for the first person')->assertSee('personal-gift-form')->assertDontSee('data-gift-wheel')->assertDontSee('A private wish for the second person')->assertSee('background-music.js');
        $this->get(route('events.show',$second))->assertOk()->assertSee('data-personal-unlock',false)->assertDontSee('personal-gift-form')->assertDontSee('background-music.js');
        $this->getJson(route('events.memories',$second))->assertForbidden();
        $this->postJson(route('gift.draw',$second))->assertUnprocessable();
        $this->travel(11)->minutes();
        $prize=$this->postJson(route('gift.draw',$first))->assertOk()->assertJsonPath('already_drawn',false)->json('prize');
        $this->postJson(route('gift.draw',$first))->assertOk()->assertJsonPath('already_drawn',true)->assertJsonPath('prize',$prize);
        $this->get(route('events.show',$first))->assertOk()->assertSee($prize)->assertSee('data-completed="1"',false);
        $first->person->update(['email'=>'changed@example.test']);
        $this->get(route('events.show',$first))->assertOk()->assertSee('data-personal-unlock',false)->assertDontSee($prize);
        $this->postJson(route('gift.draw',$first))->assertUnprocessable();
    }
    public function test_keepsakes_remain_read_only_and_available_by_year_after_birthday(): void {
        $event=$this->birthday();
        $past=BirthdayEvent::create(array_replace($event->getAttributes(),['id'=>'person-past','date'=>today()->subYear()->toDateString()]));
        $past->wishes()->create(['id'=>'past-wish','sender'=>'Old Friend','message'=>'A treasured wish from last year','status'=>'approved','time'=>today()->subYear()->setTime(9,30)]);
        $past->wishes()->create(['id'=>'hidden-wish','sender'=>'Hidden Friend','message'=>'This is still hidden','status'=>'hidden','time'=>today()->subYear()]);
        $code=$this->code($event);
        $this->postJson(route('card.unlock',$event),['code'=>$code])->assertOk();
        $this->get(route('events.show',$event))->assertOk()->assertSee(route('events.show',$past),false)->assertDontSee('name="sender"',false)->assertDontSee('name="message"',false)->assertDontSee('music-toggle');
        $this->get(route('events.show',$past))->assertOk()->assertSee('Old Friend')->assertSee('A treasured wish from last year')->assertSee(today()->subYear()->format('d/m/Y'))->assertDontSee('This is still hidden')->assertDontSee('name="sender"',false);
        $this->getJson(route('events.memories',$past))->assertOk()->assertJsonPath('count',1);
        $this->postJson(route('gift.draw',$past))->assertForbidden();
        $this->travel(1)->days();
        $this->get(route('events.show',$event))->assertOk()->assertDontSee('data-personal-unlock',false);
        $this->assertDatabaseHas('messages',['id'=>'past-wish']);
        $this->flushSession();
        $this->getJson(route('events.memories',$past))->assertForbidden();
        $this->get(route('events.show',$past))->assertOk()->assertSee('data-personal-unlock',false)->assertDontSee('A treasured wish from last year');
        DB::table('gift_draws')->insert(['event'=>$past->id,'email'=>'person@example.test','code_hash'=>'expired','expires_at'=>now()->subDay(),'sent_at'=>now()->subDay(),'send_count'=>5,'attempts'=>5]);
        $this->postJson(route('card.code',$past))->assertOk();
        $code=Mail::sent(BirthdayGiftCode::class)->last()->code;
        $this->postJson(route('card.unlock',$past),['code'=>$code])->assertOk();
        $this->get(route('events.show',$past))->assertOk()->assertSee('A treasured wish from last year');
        $event->person->update(['email'=>'new-owner@example.test']);
        $this->getJson(route('events.memories',$past))->assertForbidden();
    }
    public function test_wrong_codes_and_expired_codes_cannot_draw(): void {
        $event=$this->birthday();$code=$this->code($event);
        $wrong=$code==='111111'?'222222':'111111';
        for($i=0;$i<5;$i++) $this->postJson(route('gift.draw',$event),['code'=>$wrong])->assertUnprocessable();
        $this->assertSame(5,(int)DB::table('gift_draws')->value('attempts'));
        $this->postJson(route('gift.draw',$event),['code'=>$code])->assertUnprocessable();
        $this->assertNull(DB::table('gift_draws')->value('prize'));
        $this->travel(61)->seconds();$code=$this->code($event);
        DB::table('gift_draws')->where('event',$event->id)->update(['expires_at'=>now()]);
        $this->postJson(route('gift.draw',$event),['code'=>$code])->assertUnprocessable();
        $this->assertNull(DB::table('gift_draws')->value('prize'));
    }
    public function test_resend_cooldown_and_daily_limit_are_shared_across_sessions(): void {
        $event=$this->birthday();$this->code($event);
        $this->flushSession();
        $this->postJson(route('gift.code',$event))->assertUnprocessable();
        for($i=0;$i<4;$i++) {$this->travel(61)->seconds();$this->code($event);}
        $this->travel(61)->seconds();
        $this->postJson(route('gift.code',$event))->assertUnprocessable();
        Mail::assertSent(BirthdayGiftCode::class,5);
    }
    public function test_codes_cannot_be_used_for_another_person_or_after_email_changes(): void {
        $first=$this->birthday();$second=$this->birthday('second','other@example.test');$code=$this->code($first);
        $this->postJson(route('gift.draw',$second),['code'=>$code])->assertUnprocessable();
        $first->person->update(['email'=>'new@example.test']);
        $this->postJson(route('gift.draw',$first),['code'=>$code])->assertUnprocessable();
        $this->assertNull(DB::table('gift_draws')->value('prize'));
    }
    public function test_missing_email_inactive_or_past_birthdays_are_rejected(): void {
        $event=$this->birthday('person',null);
        $this->postJson(route('gift.code',$event))->assertUnprocessable();
        $event->person->update(['email'=>'person@example.test','active'=>false]);
        $this->postJson(route('gift.code',$event))->assertForbidden();
        $this->postJson(route('gift.draw',$event),['code'=>'123456'])->assertForbidden();
        $event->person->update(['active'=>true]);
        $this->travel(1)->days();
        $this->postJson(route('gift.code',$event))->assertForbidden();
        Mail::assertNothingSent();
    }
    public function test_failed_email_does_not_consume_code_allowance(): void {
        $event=$this->birthday();
        Mail::shouldReceive('to')->once()->with('person@example.test')->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('Mail unavailable'));
        $this->postJson(route('gift.code',$event))->assertStatus(503);
        $this->assertDatabaseCount('gift_draws',0);
    }
    public function test_next_year_has_a_separate_birthday_allowance(): void {
        $event=$this->birthday();$code=$this->code($event);
        $this->postJson(route('gift.draw',$event),['code'=>$code])->assertOk();
        $this->travel(1)->years();app(Birthdays::class)->sync();
        $next=BirthdayEvent::where('member','person')->where('date',today()->toDateString())->firstOrFail();
        $code=$this->code($next);
        $this->postJson(route('gift.draw',$next),['code'=>$code])->assertOk()->assertJsonPath('already_drawn',false);
        $this->assertDatabaseCount('gift_draws',2);
    }
    public function test_receipt_failure_preserves_prize_and_admin_can_retry_without_redrawing(): void {
        $event=$this->birthday();$code=$this->code($event);
        Mail::shouldReceive('to')->once()->with('person@example.test')->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('Receipt unavailable'));
        $prize=$this->postJson(route('gift.draw',$event),['code'=>$code])->assertOk()->assertJsonPath('receipt_sent',false)->json('prize');
        $this->assertDatabaseHas('gift_draws',['event'=>$event->id,'prize'=>$prize,'receipt_failed'=>true,'receipt_sent_at'=>null]);
        $this->post(route('gifts.receipt',$event))->assertRedirect('/admin');
        Mail::swap(new \Illuminate\Support\Testing\Fakes\MailFake(new \Illuminate\Mail\MailManager($this->app)));$this->travel(61)->seconds();
        $this->withSession(['admin'=>true])->post(route('gifts.receipt',$event))->assertRedirect('/admin?section=gifts');
        Mail::assertSent(BirthdayGiftReceipt::class,fn($mail)=>$mail->prize===$prize&&$mail->hasTo('person@example.test'));
        $this->post(route('gifts.receipt',$event));
        Mail::assertSent(BirthdayGiftReceipt::class,1);
        $this->assertSame($prize,DB::table('gift_draws')->value('prize'));
        $this->assertNotNull(DB::table('gift_draws')->value('receipt_sent_at'));
    }
}
