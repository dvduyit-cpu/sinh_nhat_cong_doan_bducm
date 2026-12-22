<?php

use App\Services\Birthdays;
use Illuminate\Support\Facades\Artisan;

Artisan::command('birthdays:sync', function (Birthdays $birthdays) {
    $birthdays->sync();
    $this->info('Đã cập nhật sinh nhật hôm nay theo giờ Việt Nam.');
})->purpose('Create today’s birthday events without duplicates');
