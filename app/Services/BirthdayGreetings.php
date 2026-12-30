<?php

namespace App\Services;

use App\Mail\BirthdayGreeting;
use App\Models\BirthdayEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BirthdayGreetings
{
    public function send(): int
    {
        return Cache::lock('birthday-morning-emails', 600)->get(function () {
            app(Birthdays::class)->sync();
            $events = BirthdayEvent::with('person')->where('date', today()->toDateString())->get();
            $sent = 0;
            foreach ($events as $event) {
                if (!$event->visibleToday() || !filter_var($event->person->email, FILTER_VALIDATE_EMAIL)) continue;
                $key = 'birthday_mail:'.hash('sha256', $event->id);
                if (DB::table('settings')->where('name', $key)->exists()) continue;
                if (config('mail.default') === 'log' || config('mail.default') === 'array') {
                    throw new \RuntimeException('Cần cấu hình Gmail hoặc SMTP trước khi gửi email sinh nhật.');
                }
                Mail::to($event->person->email)->send(new BirthdayGreeting($event));
                DB::table('settings')->insert(['name' => $key, 'value' => now()->toIso8601String()]);
                $sent++;
            }
            return $sent;
        }) ?? 0;
    }
}
