<?php
namespace Tests\Feature;

use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Models\Wish;
use App\Services\Birthdays;
use App\Services\WishModeration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishModerationTest extends TestCase
{
    use RefreshDatabase;

    private function birthday(): BirthdayEvent
    {
        Member::create(['id'=>'birthday-person','name'=>'Nguyễn An','unit'=>'Văn phòng','day'=>today()->day,'month'=>today()->month,'active'=>true,'gender'=>'female','card_color'=>'blue']);
        app(Birthdays::class)->sync();
        return BirthdayEvent::firstOrFail();
    }

    public function test_profanity_is_blocked_in_both_fields_and_on_both_endpoints(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $event=$this->birthday();
        foreach (['ĐỊT MẸ','d.m','đ​m','f.u.c.k','v c l','l0n'] as $text) {
            $this->postJson(route('wishes.home'),['event'=>$event->id,'sender'=>'Bạn','message'=>$text])->assertUnprocessable()->assertJsonValidationErrors('message');
        }
        $this->postJson(route('wishes.store',$event),['sender'=>'fuck','message'=>'Chúc mừng sinh nhật'])->assertUnprocessable()->assertJsonValidationErrors('sender');
        $this->assertDatabaseCount('messages',0);
    }

    public function test_suspicious_wish_stays_private_until_admin_approval(): void
    {
        $event=$this->birthday();
        $this->postJson(route('wishes.store',$event),['sender'=>'Khách','message'=>'Bạn thật vô dụng'])->assertCreated()->assertJsonPath('status','pending');
        $wish=Wish::firstOrFail();
        $this->assertSame('pending',$wish->status);
        $this->get('/')->assertDontSee('Bạn thật vô dụng');
        $this->get(route('events.show',$event))->assertDontSee('Bạn thật vô dụng');
        $this->getJson(route('wishes.public'))->assertJsonPath('count',0);
        $this->getJson(route('wishes.public',['layout'=>'card','event'=>$event->id]))->assertJsonPath('count',0);
        $this->withSession(['admin'=>true])->get('/admin')->assertSee('Bạn thật vô dụng')->assertSee('Chờ duyệt');
        $this->patch(route('wishes.moderate',$wish),['status'=>'approved'])->assertRedirect();
        $this->withSession(['admin'=>false])->getJson(route('wishes.public'))->assertJsonPath('count',1);
    }

    public function test_normal_vietnamese_wishes_are_not_blocked_by_substrings(): void
    {
        $filter=new WishModeration;
        foreach (['Chúc bạn hạnh phúc, ngủ ngon và luôn vui vẻ.','Chúc anh Đức mạnh khỏe, năm mới đủ may mắn.','Chúc mừng sinh nhật, mọi điều tốt lành!'] as $text) {
            $this->assertSame('approved',$filter->status('Nguyễn Dũng',$text));
        }
    }
}
