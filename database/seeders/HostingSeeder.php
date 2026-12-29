<?php
namespace Database\Seeders;

use App\Services\SiteSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class HostingSeeder extends Seeder
{
    public function run(): void {
        $password=config('birthday.initial_admin_password');
        if ($password!==null&&$password!==''&&(!is_string($password)||mb_strlen($password)<12||mb_strlen($password)>100)) {
            throw new \RuntimeException('BIRTHDAY_ADMIN_PASSWORD cần từ 12 đến 100 ký tự.');
        }
        $design=SiteSettings::defaults();
        $path=config('birthday.seed_data_directory',database_path('seed-data')).'/hosting-design.json';
        if(is_file($path)) {
            $payload=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
            if(($payload['version']??null)!==1) throw new \RuntimeException('Phiên bản cấu hình giao diện seed không hợp lệ.');
            $rules=['site_design'=>'required|array:'.implode(',',array_keys($design)),'site_design.site_name'=>'required|string|max:120','site_design.font'=>['required',Rule::in(array_keys(SiteSettings::FONTS))],'site_design.spacing'=>'required|integer|between:16,48','site_design.radius'=>'required|integer|between:0,32','site_design.font_size'=>'required|integer|between:12,20'];
            foreach(['primary','accent','background','surface','text_color'] as $key)$rules['site_design.'.$key]=['required','regex:/^#[0-9a-fA-F]{6}$/'];
            foreach(SiteSettings::texts() as $key=>$text)$rules['site_design.'.$key]='required|string|max:3000';
            foreach(['show_sidebar','show_games','show_memories','show_greeting'] as $key)$rules['site_design.'.$key]='required|boolean';
            foreach(['logo','hero_image','memory_image_1','memory_image_2'] as $key)$rules['site_design.'.$key]=['present','nullable','string','regex:~^(?:uploads/design/[a-zA-Z0-9._-]+\.(?:png|jpe?g|webp))?$~i'];
            $design=Validator::make($payload,$rules)->validate()['site_design'];
        }
        DB::transaction(function()use($password,$design){
            DB::table('settings')->insertOrIgnore(['name'=>'password','value'=>null]);
            $admin=DB::table('settings')->where('name','password')->lockForUpdate()->first();
            if ($password&&!$admin->value) DB::table('settings')->where('name','password')->update(['value'=>Hash::make($password)]);
            DB::table('settings')->insertOrIgnore(['name'=>'site_design','value'=>json_encode($design,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
        });
        $this->command?->info('Đã khởi tạo cấu hình hosting. Giữ nguyên dữ liệu và mật khẩu đã có.');
        if (!DB::table('settings')->where('name','password')->value('value')) $this->command?->warn('Vào /admin để tạo mật khẩu trước khi chia sẻ website, hoặc đặt BIRTHDAY_ADMIN_PASSWORD rồi chạy lại seeder.');
    }
}
