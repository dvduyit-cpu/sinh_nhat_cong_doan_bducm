<?php
namespace Tests\Feature;

use App\Services\GmailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GmailSettingsTest extends TestCase
{
    use RefreshDatabase;
    public function test_admin_can_send_test_email_only_after_configuration(): void {
        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/admin/email/test', ['recipient'=>'recipient@example.com'])->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->post('/admin/email/test', ['recipient'=>'recipient@example.com'])->assertSessionHas('warning');
        \Illuminate\Support\Facades\Mail::assertNothingSent();
        $this->put('/admin/email', ['address'=>'sender@gmail.com','name'=>'Sinh nhật','app_password'=>'abcdefghijklmnop'])->assertSessionHasNoErrors();
        $this->post('/admin/email/test', ['recipient'=>'recipient@example.com'])->assertRedirect('/admin/email')->assertSessionHas('success');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\TestEmail::class, fn ($mail) => $mail->hasTo('recipient@example.com'));
        \Illuminate\Support\Facades\Mail::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->post('/admin/email/test', ['recipient'=>'invalid'])->assertSessionHasErrors('recipient');
    }
    public function test_only_admin_can_store_encrypted_gmail_credentials(): void {
        $this->get('/admin/email')->assertRedirect('/admin');
        $this->put('/admin/email',[])->assertRedirect('/admin');
        $this->withSession(['admin'=>true])->get('/admin/email')->assertOk();
        $this->put('/admin/email',['address'=>'sender@gmail.com','name'=>'Sinh nhật','app_password'=>'abcd efgh ijkl mnop'])->assertSessionHasNoErrors()->assertRedirect('/admin/email');
        $raw=DB::table('settings')->where('name','gmail_sender')->value('value');
        $this->assertStringNotContainsString('abcdefghijklmnop',$raw);
        $settings=app(GmailSettings::class)->get();
        $this->assertSame('abcdefghijklmnop',Crypt::decryptString($settings['password']));
        $this->get('/admin/email')->assertOk()->assertDontSee('abcdefghijklmnop')->assertSee('sender@gmail.com');
        app(GmailSettings::class)->apply();
        $this->assertSame('smtp.gmail.com',config('mail.mailers.smtp.host'));
        $this->assertSame(465,config('mail.mailers.smtp.port'));
        $this->assertSame('smtps',config('mail.mailers.smtp.scheme'));
        $this->assertSame('sender@gmail.com',config('mail.from.address'));
    }
    public function test_existing_password_is_preserved_and_not_flashed_on_invalid_input(): void {
        $this->withSession(['admin'=>true]);
        $this->put('/admin/email',['address'=>'sender@gmail.com','name'=>'Sinh nhật','app_password'=>'abcdefghijklmnop'])->assertSessionHasNoErrors();
        $encrypted=app(GmailSettings::class)->get()['password'];
        $this->put('/admin/email',['address'=>'sender@gmail.com','name'=>'New name','app_password'=>''])->assertSessionHasNoErrors();
        $this->assertSame($encrypted,app(GmailSettings::class)->get()['password']);
        $this->put('/admin/email',['address'=>'changed@gmail.com','name'=>'New name','app_password'=>''])->assertSessionHasErrors('app_password');
        $this->put('/admin/email',['address'=>'invalid','name'=>'New name','app_password'=>'abcdefghijklmnop'])->assertSessionHasErrors('address')->assertSessionMissing('_old_input.app_password');
    }
}
