<?php
namespace Database\Seeders;

use App\Models\Member;
use App\Models\BirthdayEvent;
use App\Services\Birthdays;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TodayDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach ([
                ['demo-lan', 'Nguyễn Ngọc Lan', 'Phòng Hành chính · Dữ liệu mẫu', 'female', 'blue'],
                ['demo-minh', 'Trần Quang Minh', 'Phòng Đào tạo · Dữ liệu mẫu', 'male', 'blue'],
                ['demo-huy', 'Lê Gia Huy', 'Trung tâm CNTT · Dữ liệu mẫu', 'male', 'red'],
            ] as [$id, $name, $unit, $gender, $color]) {
                Member::updateOrCreate(['id' => $id], ['name'=>$name,'unit'=>$unit,'gender'=>$gender,'card_color'=>$color,'day'=>today()->day,'month'=>today()->month,'active'=>true]);
                BirthdayEvent::where('id', $id.'-'.today()->year)->update(['date'=>today()->toDateString()]);
            }
            app(Birthdays::class)->sync();
            foreach (['demo-lan','demo-minh','demo-huy'] as $index=>$id) {
                DB::table('messages')->updateOrInsert(['id'=>'reference-demo-wish-'.$index], [
                    'event'=>$id.'-'.today()->year,'sender'=>['Tập thể Phòng Hành chính','Đồng nghiệp Phân hiệu','Công đoàn Phân hiệu'][$index],
                    'message'=>['Chúc bạn luôn mạnh khỏe, nhiều năng lượng và gặt hái thêm nhiều thành công.','Chúc bạn một tuổi mới nhiều sức khỏe, công việc thuận lợi và luôn giữ tinh thần tích cực.','Chúc bạn ngày càng vững vàng, đạt được những mục tiêu đã đặt ra.'][$index],
                    'status'=>'approved','time'=>now()->format('Y-m-d H:i:s'),
                ]);
            }
        });
        $this->command?->info('Đã chuẩn bị 3 nhân sự và 3 lời chúc mẫu cho ngày '.today()->format('d/m/Y').'.');
    }
}
