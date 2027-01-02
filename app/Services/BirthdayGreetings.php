<?php

namespace App\Services;

use App\Mail\BirthdayGreeting;
use App\Mail\BirthdayNotice;
use App\Models\BirthdayEvent;
use App\Models\Member;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BirthdayGreetings
{
    public function send(): int
    {
        if (!BirthdayMailSettings::get()['greeting_enabled']) return 0;
        return Cache::lock('birthday-morning-emails', 7200)->get(function () {
            app(Birthdays::class)->sync();
            $events = BirthdayEvent::with('person')->where('date', today()->toDateString())->get();
            $sent = 0;
            $failure = null;
            foreach ($events as $event) {
                if (!$event->visibleToday() || !filter_var($event->person->email, FILTER_VALIDATE_EMAIL)) continue;
                $key = 'birthday_mail:'.hash('sha256', $event->id);
                if (DB::table('settings')->where('name', $key)->exists()) continue;
                if (config('mail.default') === 'log' || config('mail.default') === 'array') {
                    throw new \RuntimeException('Cần cấu hình Gmail hoặc SMTP trước khi gửi email sinh nhật.');
                }
                try {
                    DB::transaction(function () use ($event, $key) {
                        BirthdayEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
                        $code = (string) random_int(100000, 999999);
                        $expiresAt = now()->addHours(24);
                        $draw = DB::table('gift_draws')->where('event', $event->id)->first();
                        DB::table('gift_draws')->updateOrInsert(['event' => $event->id], [
                            'email' => $event->person->email,
                            'code_hash' => \Illuminate\Support\Facades\Hash::make($code),
                            'expires_at' => $expiresAt, 'sent_at' => now(),
                            'send_count' => ($draw->send_count ?? 0) + 1, 'attempts' => 0,
                        ]);
                        Mail::to($event->person->email)->send(new BirthdayGreeting($event, false, $code, $expiresAt->toDateTimeString()));
                        DB::table('settings')->insert(['name' => $key, 'value' => now()->toIso8601String()]);
                    });
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                    $failure ??= $e;
                }
            }
            if ($failure) throw $failure;
            return $sent;
        }) ?? 0;
    }

    public function notifyMembers(): int
    {
        if (!BirthdayMailSettings::get()['notice_enabled']) return 0;
        return Cache::lock('birthday-internal-notices', 7200)->get(function () {
            app(Birthdays::class)->sync();
            $events = BirthdayEvent::with('person')->where('date', today()->toDateString())
                ->get()->filter->visibleToday()->values();
            if ($events->isEmpty()) return 0;
            if (in_array(config('mail.default'), ['log', 'array'], true)) {
                throw new \RuntimeException('Cần cấu hình Gmail hoặc SMTP trước khi gửi thông báo sinh nhật.');
            }
            $sent = 0;
            $failure = null;
            $seen = [];
            foreach (Member::where('active', true)->whereNotNull('email')->orderBy('id')->cursor() as $member) {
                $email = strtolower(trim($member->email));
                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || isset($seen[$email])) continue;
                $seen[$email] = true;
                $key = 'birthday_notice:'.hash('sha256', today()->toDateString().'|'.$email);
                if (DB::table('settings')->where('name', $key)->exists()) continue;
                try {
                    // Send separately so internal recipients cannot see each other's email addresses.
                    Mail::to($email)->send(new BirthdayNotice($member, $events));
                    DB::table('settings')->insert(['name' => $key, 'value' => now()->toIso8601String()]);
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                    $failure ??= $e;
                }
            }
            if ($failure) throw $failure;
            return $sent;
        }) ?? 0;
    }
}
