<?php
// CLI only. Build sample data in memory; never change the source database.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\BirthdayEvent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

if (config('database.default') !== 'mysql') throw new RuntimeException('Run this exporter with the existing MySQL configuration.');
$source = DB::connection();
$sourceConfig = $source->getConfig();
$tables = ['migrations','settings','members','events','messages','gift_draws'];
$sql = "-- Birthday website: FICTIONAL SAMPLE DATA + administrator password hash.\n-- Import into an EMPTY MySQL/MariaDB database. No source members, email credentials or verification codes.\n-- Sample birthdays: ".today()->format('d/m/Y').".\nSET NAMES utf8mb4;\nSET time_zone = '+07:00';\n\n";
foreach ($tables as $table) {
    $schema = array_values((array)$source->selectOne('SHOW CREATE TABLE `'.$table.'`'))[1];
    $schema = preg_replace('/\bAUTO_INCREMENT=\d+\s*/', '', $schema);
    $schema = preg_replace('/(COLLATE[= ])(?:utf8mb4_[A-Za-z0-9_]+)/', '${1}utf8mb4_unicode_ci', $schema);
    $sql .= $schema.";\n\n";
}

$password = 'SinhNhat!'.bin2hex(random_bytes(7));
config([
    'database.connections.hosting_demo' => ['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],
    'birthday.initial_admin_password' => $password,
    // Use default appearance rather than exporting any existing personal data.
    'birthday.seed_data_directory' => base_path('deploy/hosting-demo/no-imported-data'),
]);
DB::setDefaultConnection('hosting_demo');
if (Artisan::call('migrate',['--database'=>'hosting_demo','--force'=>true]) !== 0) throw new RuntimeException(Artisan::output());
if (Artisan::call('db:seed',['--database'=>'hosting_demo','--class'=>'Database\\Seeders\\HostingDemoSeeder','--force'=>true]) !== 0) throw new RuntimeException(Artisan::output());
foreach (BirthdayEvent::with('person')->get() as $event) {
    $date = \Carbon\Carbon::parse($event->date)->subYear();
    $past = BirthdayEvent::create(array_replace($event->getAttributes(), ['id'=>$event->member.'-'.$date->year,'date'=>$date->toDateString()]));
    foreach (['Tập thể Công đoàn','Đồng nghiệp thân mến'] as $index=>$sender) {
        $past->wishes()->create(['id'=>$past->id.'-sample-'.$index,'sender'=>$sender.' · Dữ liệu mẫu','message'=>'Chúc bạn tuổi mới bình an, nhiều sức khỏe và luôn gặp những điều tốt đẹp!','status'=>'approved','time'=>$date->copy()->setTime(9+$index,30)->format('Y-m-d H:i:s')]);
    }
}
if (!Hash::check($password, DB::table('settings')->where('name','password')->value('value'))) throw new RuntimeException('Sample administrator password failed verification.');

$counts = [];
$sql .= "START TRANSACTION;\n";
foreach ($tables as $table) {
    $rows = DB::table($table)->get();
    $counts[$table] = $rows->count();
    foreach ($rows as $row) {
        $row = (array)$row;
        $values = array_map(static function ($value) use ($source): string {
            if ($value === null) return 'NULL';
            if (is_int($value)) return (string)$value;
            return $source->getPdo()->quote((string)$value);
        }, array_values($row));
        $sql .= 'INSERT INTO `'.$table.'` (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',$values).");\n";
    }
}
$sql .= "COMMIT;\n";

// Import into a newly created scratch database to verify the actual MySQL file.
$scratch = 'birthday_demo_verify_'.bin2hex(random_bytes(6));
$created = false;
try {
    $source->statement('CREATE DATABASE `'.$scratch.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $created = true;
    config(['database.connections.hosting_demo_verify'=>array_replace($sourceConfig,['database'=>$scratch,'url'=>null])]);
    $verify = DB::connection('hosting_demo_verify');
    $verify->unprepared($sql);
    foreach ($counts as $table=>$count) if ($verify->table($table)->count() !== $count) throw new RuntimeException('Import count mismatch: '.$table);
    if (!Hash::check($password,$verify->table('settings')->where('name','password')->value('value'))) throw new RuntimeException('Imported administrator password failed verification.');
} finally {
    DB::purge('hosting_demo_verify');
    if ($created && preg_match('/^birthday_demo_verify_[a-f0-9]{12}$/D',$scratch)) $source->statement('DROP DATABASE `'.$scratch.'`');
}

$output = base_path('deploy/hosting-demo');
File::ensureDirectoryExists($output);
File::put($output.'/hosting-demo.sql',$sql);
$login = "QUẢN TRỊ WEBSITE SINH NHẬT\nĐường dẫn: /admin\nChỉ nhập mật khẩu, không cần tên đăng nhập.\nMật khẩu: ".$password."\n\nMật khẩu này dành riêng cho gói mẫu, không thay đổi mật khẩu website cục bộ.\nSQL chỉ lưu bản băm mật khẩu. Giữ tệp đăng nhập này ngoài thư mục public.\n";
File::put($output.'/THONG-TIN-DANG-NHAP.txt',$login);
$readme = "CÀI DATABASE MẪU LÊN HOSTING\n\n1. Tạo database MySQL/MariaDB trống trong hosting.\n2. Mở phpMyAdmin, chọn database đó, Import tệp hosting-demo.sql (UTF-8).\n3. Upload mã nguồn website hiện tại; webroot trỏ vào public. Cấu hình APP_URL, APP_KEY và DB_* trong .env; APP_DEBUG=false.\n4. Mở /admin và dùng mật khẩu trong THONG-TIN-DANG-NHAP.txt.\n\nGói gồm 6 nhân sự giả định, 3 người sinh nhật ngày ".today()->format('d/m/Y').", 3 thiệp năm trước và 9 lời chúc mẫu. Không có email cá nhân, mã mở thiệp hoặc lượt nhận quà giả.\nMuốn nhận mã mở thiệp: cập nhật email của nhân sự mẫu trong quản trị và cấu hình Gmail/SMTP. Không nhập mã mẫu cố định.\nTrang chủ chỉ hiện sinh nhật đúng hôm nay. Nếu cài vào ngày khác, sửa ngày sinh 3 nhân sự mẫu trong quản trị cho khớp ngày muốn thử.\nThiệp/lời chúc cũ được giữ để xem theo năm.\n\nChỉ import vào database trống; gói không dùng để ghi đè dữ liệu đang chạy. Không đưa các tệp SQL/ZIP/thông tin đăng nhập vào public.\nGói này là database mẫu, không chứa mã nguồn website, .env thật, APP_KEY hay mật khẩu email.\nĐã kiểm tra import trên MySQL và đối chiếu mật khẩu quản trị thành công.\n";
File::put($output.'/HUONG-DAN.txt',$readme);
File::put($output.'/summary.json',json_encode(['exported_at'=>now()->toIso8601String(),'sample_date'=>today()->toDateString(),'counts'=>$counts,'mysql_import_verified'=>true,'admin_password_verified'=>true,'contains_real_member_data'=>false,'contains_mail_credentials'=>false],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
$zip = new ZipArchive;
if ($zip->open(base_path('deploy/hosting-demo.zip'),ZipArchive::CREATE|ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Cannot create demo ZIP.');
foreach (['hosting-demo.sql','THONG-TIN-DANG-NHAP.txt','HUONG-DAN.txt','summary.json'] as $file) $zip->addFile($output.'/'.$file,$file);
$zip->close();
echo json_encode(['zip'=>'deploy/hosting-demo.zip','sql'=>'deploy/hosting-demo/hosting-demo.sql','admin_password'=>$password,'counts'=>$counts,'mysql_import_verified'=>true],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
