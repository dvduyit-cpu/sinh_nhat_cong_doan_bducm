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
        $this->get('/')->assertOk()->assertSee('gift-draw-form')->assertDontSee('person@example.test');
        $this->withSession(['admin'=>true])->get('/admin')->assertOk()->assertSee($prize);
    }
    public function test_wrong_codes_and_expired_codes_cannot_draw(): void {
        $event=$this->birthday();$code=$this->code($event);
        $wrong=$code==='111111'?'222222':'111111';
        for($i=0;$i<5;$i++) $this->postJson(route('gift.draw',$event),['code'=>$wrong])->assertUnprocessable();
        $this->assertSame(5,(int)DB::table('gift_draws')->value('attempts'));
        $this->postJson(route('gift.draw',$event),['code'=>$code])->assertUnprocessable();
        $this->assertNull(DB::table('gift_draws')->value('prize'));
        $this->travel(61)->seconds();$code=$this->code($event);
        $this->travel(10)->minutes();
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
