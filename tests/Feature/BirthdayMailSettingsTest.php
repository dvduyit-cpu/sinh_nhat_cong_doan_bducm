<?php

namespace Tests\Feature;

use App\Mail\BirthdayGreeting;
use App\Mail\BirthdayNotice;
use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Services\BirthdayMailSettings;
use App\Services\Birthdays;
use App\Services\BirthdayGreetings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BirthdayMailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $id, array $extra = []): Member
    {
        return Member::create(array_replace(['id' => $id, 'name' => $id, 'unit' => 'Phân hiệu',
            'day' => 30, 'month' => 12, 'active' => true, 'email' => $id.'@example.test'], $extra));
    }

    public function test_greeting_shows_age_for_the_event_year_and_hides_it_without_a_birth_year(): void
    {
        $person = $this->member('birthday', ['birth_year' => 1990]);
        $event = new BirthdayEvent(['id' => 'birthday-2026', 'name' => $person->name, 'date' => '2026-12-30']);
        $event->setRelation('person', $person);
        DB::table('settings')->insert(['name' => 'birthday_mail_templates', 'value' => json_encode([
            'greeting_body' => 'Lời chúc đã lưu',
        ])]);
        $this->assertStringContainsString('Chúc mừng sinh nhật lần thứ 36!', (new BirthdayGreeting($event))->render());
        $person->birth_year = null;
        $this->assertStringNotContainsString('Chúc mừng sinh nhật lần thứ', (new BirthdayGreeting($event))->render());
    }

    public function test_admin_can_send_the_saved_birthday_template_to_an_arbitrary_test_address(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        DB::table('settings')->insert(['name' => 'birthday_mail_templates', 'value' => json_encode([
            'greeting_subject' => 'Happy {name}', 'greeting_body' => 'Custom saved birthday message',
            'web_url' => 'https://example.test/birthday',
        ])]);
        $this->withSession(['admin' => true])->get('/admin/birthday-mail')->assertOk()
            ->assertSee('birthday-test-recipient', false);
        $settingsBefore = DB::table('settings')->orderBy('name')->get()->toArray();
        $this->post(route('admin.birthday-mail.test'), ['recipient' => 'anyone@example.test'])
            ->assertRedirect('/admin/birthday-mail')->assertSessionHas('success');
        Mail::assertSent(BirthdayGreeting::class, function ($mail) {
            $this->assertTrue($mail->isTest);
            $html = $mail->render();
            $this->assertSame('[Gửi thử] Happy Nguyễn An', $mail->subject);
            $this->assertStringContainsString('Custom saved birthday message', $html);
            $this->assertStringContainsString('Chúc mừng sinh nhật lần thứ 30!', $html);
            $this->assertStringContainsString('href="https://example.test/birthday/"', $html);
            $this->assertStringNotContainsString('/events/preview', $html);
            return $mail->hasTo('anyone@example.test');
        });
        Mail::assertSentCount(1);
        $this->assertDatabaseCount('members', 0);
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('gift_draws', 0);
        $this->assertEquals($settingsBefore, DB::table('settings')->orderBy('name')->get()->toArray());
    }

    public function test_birthday_test_mail_requires_admin_and_a_valid_recipient(): void
    {
        Mail::fake();
        $this->post(route('admin.birthday-mail.test'), ['recipient' => 'anyone@example.test'])->assertRedirect('/admin');
        $this->withSession(['admin' => true])->post(route('admin.birthday-mail.test'), ['recipient' => 'invalid'])
            ->assertSessionHasErrors('recipient');
        Mail::assertNothingSent();
    }

    public function test_admin_can_send_both_test_mail_types_with_three_sample_birthdays(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->withSession(['admin' => true])->post(route('admin.birthday-mail.test'),
            ['recipient' => 'test@example.test', 'kind' => 'both'])
            ->assertRedirect('/admin/birthday-mail')->assertSessionHas('success');
        Mail::assertSent(BirthdayGreeting::class, fn ($mail) => $mail->isTest && $mail->hasTo('test@example.test'));
        Mail::assertSent(BirthdayNotice::class, function ($mail) {
            $this->assertTrue($mail->isTest);
            $this->assertCount(3, $mail->events);
            $html = $mail->render();
            foreach (['Nguyễn An', 'Trần Bình', 'Lê Chi'] as $name) $this->assertStringContainsString($name, $html);
            $this->assertStringStartsWith('[Gửi thử] ', $mail->subject);
            $this->assertStringNotContainsString('celebrate=preview', $html);
            $this->assertSame(1, substr_count($html, '<a href='));
            return $mail->hasTo('test@example.test');
        });
        Mail::assertSentCount(2);
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('members', 0);
        $this->assertSame(0, DB::table('settings')->where('name', 'like', 'birthday_mail:%')->count());
        $this->assertSame(0, DB::table('settings')->where('name', 'like', 'birthday_notice:%')->count());
    }

    public function test_admin_can_test_only_the_summary_and_invalid_kinds_do_not_send(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->withSession(['admin' => true])->post(route('admin.birthday-mail.test'),
            ['recipient' => 'test@example.test', 'kind' => 'notice'])->assertSessionHas('success');
        Mail::assertSent(BirthdayNotice::class, 1);
        Mail::assertNotSent(BirthdayGreeting::class);
        $this->post(route('admin.birthday-mail.test'), ['recipient' => 'test@example.test', 'kind' => 'invalid'])
            ->assertSessionHasErrors('kind');
        Mail::assertSentCount(1);
    }

    public function test_failure_of_one_test_mail_does_not_prevent_trying_the_other_type(): void
    {
        config(['mail.default' => 'smtp']);
        $greeting = \Mockery::mock(\Illuminate\Mail\PendingMail::class);
        $greeting->shouldReceive('send')->once()->with(\Mockery::type(BirthdayGreeting::class))
            ->andThrow(new \RuntimeException('SMTP unavailable'));
        $notice = \Mockery::mock(\Illuminate\Mail\PendingMail::class);
        $notice->shouldReceive('send')->once()->with(\Mockery::type(BirthdayNotice::class));
        Mail::shouldReceive('to')->twice()->with('test@example.test')->andReturn($greeting, $notice);
        $this->withSession(['admin' => true])->post(route('admin.birthday-mail.test'),
            ['recipient' => 'test@example.test', 'kind' => 'both'])
            ->assertSessionHas('warning')->assertSessionMissing('success');
        $this->assertStringContainsString('Đã gửi: thông báo tổng hợp', session('warning'));
        $this->assertStringContainsString('Chưa gửi được: thiệp cá nhân', session('warning'));
    }

    public function test_birthday_test_mail_reports_missing_transport_instead_of_claiming_success(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $this->withSession(['admin' => true])->post(route('admin.birthday-mail.test'), ['recipient' => 'anyone@example.test'])
            ->assertRedirect('/admin/birthday-mail')->assertSessionHas('warning')->assertSessionMissing('success');
        Mail::assertNothingSent();
    }

    public function test_birthday_test_mail_reports_smtp_failure_and_preserves_the_recipient(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('to')->once()->with('anyone@example.test')->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->withSession(['admin' => true])->post(route('admin.birthday-mail.test'), ['recipient' => 'anyone@example.test'])
            ->assertRedirect('/admin/birthday-mail')->assertSessionHas('warning')->assertSessionMissing('success')
            ->assertSessionHasInput('recipient', 'anyone@example.test');
    }

    public function test_admin_can_customize_both_templates_and_preview_without_sending(): void
    {
        Mail::fake();
        $this->get('/admin/birthday-mail')->assertRedirect('/admin');
        $this->put('/admin/birthday-mail', [])->assertRedirect('/admin');
        $this->get('/admin/birthday-mail/preview/greeting')->assertRedirect('/admin');
        $data = BirthdayMailSettings::defaults();
        $data['web_url'] = 'http://103.124.95.145/~nhconvrx/public/';
        $data['greeting_title'] = 'Dear {name}';
        $data['greeting_body'] = 'Ngày {date} <script>alert(1)</script>';
        $data['notice_title'] = 'Today: {birthdays}';
        $this->withSession(['admin' => true])->put('/admin/birthday-mail', $data)
            ->assertSessionHasNoErrors()->assertRedirect('/admin/birthday-mail');
        $this->get('/admin/birthday-mail')->assertOk()->assertSee('Dear {name}');
        $this->get('/admin/birthday-mail/preview/greeting')->assertOk()->assertSee('Dear Nguyễn An')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>', false)->assertSee('href="http://103.124.95.145/~nhconvrx/public/"', false)->assertSee('123456')->assertSee('24 giờ');
        $this->get('/admin/birthday-mail/preview/notice')->assertOk()->assertSee('Today: Nguyễn An')
            ->assertSee('http://103.124.95.145/~nhconvrx/public/#send-wish', false);
        $this->get('/admin/birthday-mail/preview/invalid')->assertNotFound();
        Mail::assertNothingSent();
        $data['web_url'] = 'javascript:alert(1)';
        $this->put('/admin/birthday-mail', $data)->assertSessionHasErrors('web_url');
        $this->assertSame('http://103.124.95.145/~nhconvrx/public', BirthdayMailSettings::get()['web_url']);
    }

    public function test_notices_reach_only_active_members_once_per_address_and_day(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 30)->setTime(7, 0));
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->member('birthday');
        $this->member('other', ['day' => 31]);
        $this->member('duplicate', ['email' => 'other@example.test', 'day' => 31]);
        $this->member('hidden', ['active' => false]);
        $this->member('deleted')->delete();
        $this->member('invalid', ['email' => 'invalid', 'day' => 31]);
        $this->member('empty', ['email' => null, 'day' => 31]);
        $service = app(BirthdayGreetings::class);
        $this->assertSame(2, $service->notifyMembers());
        $this->assertSame(0, $service->notifyMembers());
        Mail::assertSent(BirthdayNotice::class, function ($mail) {
            return $mail->hasTo('other@example.test') && $mail->events->pluck('name')->all() === ['birthday']
                && count($mail->to) === 1 && count($mail->cc) === 0;
        });
        Mail::assertSentCount(2);
        $this->travelTo(now()->addDay());
        $this->assertSame(2, $service->notifyMembers());
    }

    public function test_no_birthdays_or_disabled_templates_send_nothing(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 30)->setTime(7, 0));
        Mail::fake();
        $this->member('tomorrow', ['day' => 31]);
        $this->assertSame(0, app(BirthdayGreetings::class)->notifyMembers());
        $this->member('today');
        DB::table('settings')->insert(['name' => 'birthday_mail_templates', 'value' => json_encode([
            'greeting_enabled' => false, 'notice_enabled' => false,
        ])]);
        $this->assertSame(0, app(BirthdayGreetings::class)->send());
        $this->assertSame(0, app(BirthdayGreetings::class)->notifyMembers());
        Mail::assertNothingSent();
    }

    public function test_failed_notice_can_be_retried_without_resending_successes(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 30)->setTime(7, 0));
        config(['mail.default' => 'smtp']);
        $this->member('a-failure');
        $this->member('z-success');
        $pending = \Mockery::mock(\Illuminate\Mail\PendingMail::class);
        $pending->shouldReceive('send')->once()->with(\Mockery::type(BirthdayNotice::class));
        Mail::shouldReceive('to')->once()->with('a-failure@example.test')->andThrow(new \RuntimeException('SMTP unavailable'));
        Mail::shouldReceive('to')->once()->with('z-success@example.test')->andReturn($pending);
        try {
            app(BirthdayGreetings::class)->notifyMembers();
            $this->fail('Should report the failed delivery');
        } catch (\RuntimeException $e) {
            $this->assertSame('SMTP unavailable', $e->getMessage());
        }
        Mail::shouldReceive('getDefaultDriver')->andReturn('smtp');
        Mail::fake();
        $this->assertSame(1, app(BirthdayGreetings::class)->notifyMembers());
        Mail::assertSent(BirthdayNotice::class, fn ($mail) => $mail->hasTo('a-failure@example.test'));
        Mail::assertSentCount(1);
    }

    public function test_notice_link_selects_the_correct_birthday_recipient(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 30));
        $this->member('first');
        $this->member('second');
        app(Birthdays::class)->sync();
        $this->get('/?celebrate=second-2026')->assertOk()->assertSee('value="second-2026" selected', false);
    }

    public function test_morning_command_sends_both_mail_types_and_does_not_repeat_successes(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 30)->setTime(7, 0));
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->member('birthday');
        $this->member('colleague', ['day' => 31]);
        $this->artisan('birthdays:send-greetings')->assertSuccessful();
        Mail::assertSent(BirthdayGreeting::class, 1);
        Mail::assertSent(BirthdayNotice::class, 2);
        $this->artisan('birthdays:send-greetings')->assertSuccessful();
        Mail::assertSentCount(3);
    }
}
