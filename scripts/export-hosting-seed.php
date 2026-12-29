<?php
// CLI only: export member data and public appearance, never authentication settings.
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Member;
use App\Services\SiteSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

if (config('database.default')!=='mysql') throw new RuntimeException('SQL hosting export requires the existing MySQL database.');
$output=base_path('deploy/hosting-seed');
File::ensureDirectoryExists($output);
File::ensureDirectoryExists(database_path('seed-data'));
$columns=['id','name','unit','email','day','month','gender','card_color','active'];
$members=Member::orderBy('name')->get($columns)->map(fn($member)=>array_intersect_key($member->toArray(),array_flip($columns)))->all();
$design=array_intersect_key(SiteSettings::get(),SiteSettings::defaults());
$payload=['version'=>1,'exported_at'=>now()->toIso8601String(),'members'=>$members];
$memberJson=json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
$designJson=json_encode(['version'=>1,'site_design'=>$design],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
File::put(database_path('seed-data/hosting-members.json'),$memberJson);
File::put(database_path('seed-data/hosting-design.json'),$designJson);

$sql="-- Goc Ky Niem: fresh hosting database + current member list.\n-- Import into an EMPTY MySQL/MariaDB database using phpMyAdmin.\n-- No DROP, admin password, Gmail credentials, wish history or gift draws.\nSET NAMES utf8mb4;\nSET time_zone = '+07:00';\n\n";
foreach(['migrations','settings','members','events','messages','gift_draws'] as $table){
    $schema=(array)DB::selectOne('SHOW CREATE TABLE `'.$table.'`');
    $ddl=array_values($schema)[1];
    $ddl=preg_replace('/\bAUTO_INCREMENT=\d+\s*/','',$ddl);
    $ddl=preg_replace('/COLLATE[= ](?:utf8mb4_[A-Za-z0-9_]+)/','COLLATE=utf8mb4_unicode_ci',$ddl);
    $sql.=$ddl.";\n\n";
}
$pdo=DB::connection()->getPdo();
$insert=function(string $table,array $row)use($pdo):string{
    $values=array_map(static function($value)use($pdo){if($value===null)return 'NULL';if(is_bool($value))return $value?'1':'0';if(is_int($value))return (string)$value;return $pdo->quote((string)$value);},array_values($row));
    return 'INSERT INTO `'.$table.'` (`'.implode('`,`',array_keys($row)).'`) VALUES ('.implode(',',$values).");\n";
};
foreach(glob(database_path('migrations/*.php')) as $migration)$sql.=$insert('migrations',['migration'=>pathinfo($migration,PATHINFO_FILENAME),'batch'=>1]);
$sql.="\nSTART TRANSACTION;\n";
$sql.=$insert('settings',['name'=>'password','value'=>null]);
$sql.=$insert('settings',['name'=>'site_design','value'=>json_encode($design,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
foreach($members as $member)$sql.=$insert('members',$member);
$sql.="COMMIT;\n";
File::put($output.'/hosting-seed.sql',$sql);

foreach(['HostingSeeder','HostingMembersSeeder','HostingDemoSeeder'] as $class){
    File::ensureDirectoryExists($output.'/database/seeders');
    File::copy(database_path('seeders/'.$class.'.php'),$output.'/database/seeders/'.$class.'.php');
}
File::ensureDirectoryExists($output.'/database/seed-data');
File::copy(database_path('seed-data/hosting-members.json'),$output.'/database/seed-data/hosting-members.json');
File::copy(database_path('seed-data/hosting-design.json'),$output.'/database/seed-data/hosting-design.json');
File::ensureDirectoryExists($output.'/config');
File::copy(config_path('birthday.php'),$output.'/config/birthday.php');
File::copy(base_path('.env.hosting.example'),$output.'/.env.hosting.example');
File::copy(base_path('deploy/HUONG-DAN-HOSTING.md'),$output.'/HUONG-DAN-HOSTING.md');
foreach(['logo','hero_image','memory_image_1','memory_image_2'] as $key){
    $relative=$design[$key]??'';
    if(!is_string($relative)||!preg_match('~^uploads/design/[a-zA-Z0-9._-]+\.(?:png|jpe?g|webp)$~i',$relative))continue;
    $source=realpath(public_path($relative));$allowed=realpath(public_path('uploads/design'));
    if(!$source||!$allowed||!str_starts_with(str_replace('\\','/',$source),str_replace('\\','/',$allowed).'/'))continue;
    File::ensureDirectoryExists(dirname($output.'/public/'.$relative));
    File::copy($source,$output.'/public/'.$relative);
}
File::put($output.'/seed-summary.json',json_encode(['members'=>count($members),'exported_at'=>$payload['exported_at'],'contains_admin_password'=>false,'contains_gmail_credentials'=>false,'contains_wish_history'=>false,'contains_gift_history'=>false],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
$zip=new ZipArchive;
if($zip->open(base_path('deploy/hosting-seed.zip'),ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Cannot create deployment ZIP.');
foreach(File::allFiles($output,true) as $file)$zip->addFile($file->getPathname(),str_replace('\\','/',$file->getRelativePathname()));
$zip->close();
echo 'Exported '.count($members).' members. Files: deploy/hosting-seed.zip and deploy/hosting-seed/hosting-seed.sql'.PHP_EOL;
