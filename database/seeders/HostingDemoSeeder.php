<?php
namespace Database\Seeders;

use App\Models\Member;
use App\Models\BirthdayEvent;
use App\Services\Birthdays;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HostingDemoSeeder extends Seeder
{
    public function run(): void {
        DB::transaction(function(){
            $this->call(HostingSeeder::class);
            foreach([
                ['hosting-demo-lan','Nguyễn Ngọc Lan','Phòng Hành chính','female','blue',0],
                ['hosting-demo-minh','Trần Quang Minh','Phòng Đào tạo','male','blue',0],
                ['hosting-demo-huy','Lê Gia Huy','Trung tâm CNTT','male','red',0],
                ['hosting-demo-anh','Phạm Mai Anh','Phòng Công tác sinh viên','female','blue',5],
                ['hosting-demo-khang','Võ Bảo Khang','Phòng Khảo thí','male','blue',12],
                ['hosting-demo-thao','Đặng Phương Thảo','Thư viện','female','blue',20],
            ] as [$id,$name,$unit,$gender,$color,$offset]) {
                $date=today()->addDays($offset);
                Member::withTrashed()->firstOrCreate(['id'=>$id],['name'=>$name,'unit'=>$unit.' · Dữ liệu mẫu','gender'=>$gender,'card_color'=>$color,'day'=>$date->day,'month'=>$date->month,'email'=>null,'active'=>true]);
            }
            app(Birthdays::class)->sync();
            foreach(['hosting-demo-lan','hosting-demo-minh','hosting-demo-huy'] as $id){
                $event=BirthdayEvent::with('person')->find($id.'-'.today()->year);
                if(!$event?->visibleToday())continue;
                DB::table('messages')->insertOrIgnore(['id'=>$id.'-wish-'.today()->year,'event'=>$event->id,'sender'=>'Đồng nghiệp · Dữ liệu mẫu','message'=>'Chúc mừng sinh nhật! Chúc bạn tuổi mới nhiều sức khỏe, niềm vui và thành công.','status'=>'approved','time'=>now()]);
            }
        });
        $this->command?->info('Đã thêm 6 người và lời chúc minh họa; 3 người sinh nhật trong ngày chạy lần đầu. Không gửi email và không tạo lượt quay giả.');
    }
}
