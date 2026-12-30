<?php

namespace Tests\Feature;

use App\Mail\BirthdayGreeting;
use App\Models\Member;
use App\Services\BirthdayGreetings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BirthdayGreetingTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_birthdays_receive_one_email_per_year(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 30)->setTime(7, 0));
        config(['mail.default' => 'smtp']);
        Mail::fake();
        foreach (['today' => [], 'tomorrow' => ['day' => 31], 'inactive' => ['active' => false], 'no-email' => ['email' => null]] as $id => $extra) {
            Member::create(array_replace(['id' => $id, 'name' => $id, 'unit' => 'Phân hiệu', 'day' => 30, 'month' => 12, 'active' => true, 'email' => $id.'@example.com'], $extra));
        }
        $this->assertSame(1, app(BirthdayGreetings::class)->send());
        $this->assertSame(0, app(BirthdayGreetings::class)->send());
        Mail::assertSent(BirthdayGreeting::class, fn ($mail) => $mail->hasTo('today@example.com'));
        Mail::assertSentCount(1);
        $this->travelTo(now()->setDate(2027, 12, 30));
        $this->assertSame(1, app(BirthdayGreetings::class)->send());
        Mail::assertSentCount(2);
    }

    public function test_empty_day_does_not_send_mail(): void
    {
        Mail::fake();
        $this->assertSame(0, app(BirthdayGreetings::class)->send());
        Mail::assertNothingSent();
    }

    public function test_failed_delivery_can_be_retried(): void
    {
        config(['mail.default' => 'smtp']);
        Member::create(['id' => 'retry', 'name' => 'Retry', 'unit' => 'Phân hiệu', 'day' => today()->day, 'month' => today()->month, 'active' => true, 'email' => 'retry@example.com']);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        try {
            app(BirthdayGreetings::class)->send();
            $this->fail('Delivery should fail');
        } catch (\RuntimeException $e) {
            $this->assertSame('SMTP unavailable', $e->getMessage());
        }
        $this->assertDatabaseMissing('settings', ['name' => 'birthday_mail:'.hash('sha256', 'retry-'.today()->year)]);
        Mail::shouldReceive('getDefaultDriver')->andReturn('smtp');
        Mail::fake();
        $this->assertSame(1, app(BirthdayGreetings::class)->send());
        Mail::assertSentCount(1);
    }
}
