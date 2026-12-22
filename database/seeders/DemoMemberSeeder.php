<?php
namespace Database\Seeders;

use App\Models\Member;
use App\Services\Birthdays;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoMemberSeeder extends Seeder
{
    public function run(): void
    {
        // Fictional examples. Stable IDs avoid duplicates and preserve later edits.
        $samples = [
            ['demo-lan', 'Nguyễn Ngọc Lan', 'Phòng Hành chính · Dữ liệu mẫu', 'female', 'blue', 0],
            ['demo-minh', 'Trần Quang Minh', 'Phòng Đào tạo · Dữ liệu mẫu', 'male', 'blue', 0],
            ['demo-huy', 'Lê Gia Huy', 'Trung tâm Công nghệ thông tin · Dữ liệu mẫu', 'male', 'red', 0],
            ['demo-anh', 'Phạm Mai Anh', 'Phòng Công tác sinh viên · Dữ liệu mẫu', 'female', 'blue', 5],
            ['demo-khang', 'Võ Bảo Khang', 'Phòng Khảo thí · Dữ liệu mẫu', 'male', 'blue', 12],
            ['demo-thao', 'Đặng Phương Thảo', 'Thư viện · Dữ liệu mẫu', 'female', 'blue', 20],
        ];
        DB::transaction(function () use ($samples) {
            DB::table('settings')->where('name', 'password')->lockForUpdate()->first();
            foreach ($samples as [$id, $name, $unit, $gender, $color, $offset]) {
                $birthday = today()->addDays($offset);
                Member::firstOrCreate(['id' => $id], [
                    'name' => $name, 'unit' => $unit, 'gender' => $gender,
                    'card_color' => $color, 'day' => $birthday->day,
                    'month' => $birthday->month, 'active' => true,
                ]);
            }
            app(Birthdays::class)->sync();
        });
        $this->command?->info('Đã thêm 6 thành viên minh họa; giữ nguyên dữ liệu có sẵn.');
    }
}
