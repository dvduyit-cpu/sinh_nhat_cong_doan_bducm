<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Services\Birthdays;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BirthdayTodayDemoSeeder extends Seeder
{
    public function run(): void
    {
        $date = today();
        DB::transaction(function () use ($date) {
            foreach ([
                ['Nguyễn An (Mẫu)', 'Phân hiệu · Dữ liệu mẫu', 'female'],
                ['Trần Bình (Mẫu)', 'Phòng Hành chính · Dữ liệu mẫu', 'male'],
                ['Lê Chi (Mẫu)', 'Phòng Đào tạo · Dữ liệu mẫu', 'female'],
            ] as $index => [$name, $unit, $gender]) {
                Member::withTrashed()->firstOrCreate(['id' => 'birthday-demo-'.$date->format('Ymd').'-'.($index + 1)], [
                    'name' => $name, 'unit' => $unit, 'gender' => $gender, 'card_color' => 'blue',
                    'day' => $date->day, 'month' => $date->month, 'email' => null, 'active' => true,
                ]);
            }
            app(Birthdays::class)->sync();
        });
        $this->command?->info('Đã tạo dữ liệu 3 người sinh nhật ngày '.$date->format('d/m/Y').'. Chạy lại cùng ngày không tạo trùng hoặc khôi phục người đã xóa.');
        $this->command?->info('Email mẫu để trống; không gửi thư và không tạo quà. Có thể sửa email trong Admin → Thành viên để thử mở thiệp.');
    }
}
