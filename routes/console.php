<?php

use App\Services\Birthdays;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('birthdays:send-greetings', function () {
    app(\App\Services\GmailSettings::class)->apply();
    $sent = app(\App\Services\BirthdayGreetings::class)->send();
    $this->info("Đã gửi {$sent} email sinh nhật.");
})->purpose('Gửi lời chúc tới nhân sự có sinh nhật hôm nay');

Schedule::command('birthdays:send-greetings')->dailyAt('07:00')
    ->timezone('Asia/Ho_Chi_Minh')->withoutOverlapping();

Artisan::command('birthdays:sync', function (Birthdays $birthdays) {
    $birthdays->sync();
    $this->info('Đã cập nhật sinh nhật hôm nay theo giờ Việt Nam.');
})->purpose('Create today’s birthday events without duplicates');
