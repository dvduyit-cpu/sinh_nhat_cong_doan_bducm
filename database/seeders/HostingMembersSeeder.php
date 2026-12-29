<?php
namespace Database\Seeders;

use App\Models\Member;
use App\Services\Birthdays;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class HostingMembersSeeder extends Seeder
{
    public function run(): void {
        $path=config('birthday.seed_data_directory',database_path('seed-data')).'/hosting-members.json';
        if (!is_file($path)) throw new \RuntimeException('Thiếu database/seed-data/hosting-members.json.');
        $payload=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        if (($payload['version']??null)!==1) throw new \RuntimeException('Phiên bản dữ liệu seed không hợp lệ.');
        $validated=Validator::make($payload,[
            'members'=>'required|array|max:5000',
            'members.*'=>'required|array:id,name,unit,email,day,month,gender,card_color,active',
            'members.*.id'=>'required|string|max:100|distinct',
            'members.*.name'=>'required|string|max:100',
            'members.*.unit'=>'present|string|max:150',
            'members.*.email'=>'nullable|email:rfc|max:254',
            'members.*.day'=>'required|integer|between:1,31',
            'members.*.month'=>'required|integer|between:1,12',
            'members.*.gender'=>['required',Rule::in(['unspecified','female','male'])],
            'members.*.card_color'=>['required',Rule::in(['blue','red'])],
            'members.*.active'=>'required|boolean',
        ])->validate();
        foreach($validated['members'] as $member) if(!checkdate((int)$member['month'],(int)$member['day'],2000)) throw new \RuntimeException('Ngày sinh không hợp lệ: '.$member['id']);
        $added=0;
        DB::transaction(function()use($validated,&$added){
            $this->call(HostingSeeder::class);
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            foreach($validated['members'] as $row) {
                $member=Member::withTrashed()->firstOrCreate(['id'=>$row['id']],$row);
                if($member->wasRecentlyCreated)$added++;
            }
            app(Birthdays::class)->sync();
        });
        $this->command?->info("Đã thêm $added thành viên. Giữ nguyên các thành viên có ID trùng, kể cả đã xóa.");
    }
}
