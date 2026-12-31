<?php

use App\Services\Birthdays;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('birthdays:send-greetings', function () {
    app(\App\Services\GmailSettings::class)->apply();
    $failed = false;
    foreach (['send' => 'thiệp chúc mừng', 'notifyMembers' => 'thông báo nội bộ'] as $method => $label) {
        try {
            $sent = app(\App\Services\BirthdayGreetings::class)->{$method}();
            $this->info("Đã gửi {$sent} email {$label}.");
        } catch (\Throwable $e) {
            $failed = true;
            $this->error("Có email {$label} chưa gửi được. Kiểm tra cấu hình và nhật ký, chạy lại lệnh để thử các thư còn lỗi.");
        }
    }
    return $failed ? 1 : 0;
})->purpose('Gửi thiệp sinh nhật hôm nay và thông báo đến thành viên nội bộ');

Schedule::command('birthdays:send-greetings')->dailyAt('07:00')
    ->timezone('Asia/Ho_Chi_Minh')->withoutOverlapping();

Artisan::command('birthdays:sync', function (Birthdays $birthdays) {
    $birthdays->sync();
    $this->info('Đã cập nhật sinh nhật hôm nay theo giờ Việt Nam.');
})->purpose('Create today’s birthday events without duplicates');
