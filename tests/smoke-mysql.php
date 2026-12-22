<?php
// Real HTTP + MySQL check. Creates temporary records and always removes them.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default')!=='mysql') throw new RuntimeException('This check requires MySQL.');
$id='smoke_'.bin2hex(random_bytes(8));
$jar=storage_path('framework/'.$id.'.cookies');
$base=rtrim($argv[1]??'http://localhost:8000','/');
function requestPage(string $url, ?array $post=null): array {
    global $jar;
    $curl=curl_init($url);
    $options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>$jar,CURLOPT_COOKIEJAR=>$jar,CURLOPT_TIMEOUT=>15];
    if($post!==null) $options += [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post),CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded']];
    curl_setopt_array($curl,$options); $html=curl_exec($curl);
    if($html===false) throw new RuntimeException(curl_error($curl));
    $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE); curl_close($curl);
    return [$status,$html];
}
function verify(bool $value,string $label): void { if(!$value) throw new RuntimeException($label); echo "PASS: $label\n"; }
try {
    App\Models\Member::create(['id'=>$id,'name'=>$id,'unit'=>'Kiểm tra MySQL','day'=>today()->day,'month'=>today()->month,'active'=>true,'gender'=>'female','card_color'=>'blue']);
    [$status,$html]=requestPage($base.'/'); verify($status===200&&str_contains($html,$id),'Laravel home reads MySQL');
    $event=$id.'-'.today()->year;
    [$status,$html]=requestPage($base.'/events/'.$event);
    verify($status===200&&str_contains($html,'theme-rose'),'Real birthday card renders');
    preg_match('/name="_token" value="([^"]+)"/',$html,$matches);
    verify(isset($matches[1]),'Laravel CSRF token available');
    [$status]=requestPage($base.'/events/'.$event.'/wishes',['sender'=>'Kiểm tra','message'=>'Should fail without CSRF']);
    verify(in_array($status,[403,419],true),'Missing CSRF rejected');
    [$status]=requestPage($base.'/events/'.$event.'/wishes',['_token'=>$matches[1],'sender'=>'Kiểm tra','message'=>'Chúc mừng sinh nhật 🎂']);
    verify($status===302,'Real HTTP wish accepted');
    $wish=App\Models\Wish::where('event',$event)->first();
    verify($wish?->status==='approved'&&$wish->message==='Chúc mừng sinh nhật 🎂','Public Unicode wish persisted in MySQL');
    $wish->update(['status'=>'approved']);
    [$status,$html]=requestPage($base.'/events/'.$event);
    verify($status===200&&str_contains($html,'Chúc mừng sinh nhật 🎂'),'Approved wish visible');
    App\Models\Member::whereKey($id)->update(['active'=>false]);
    [$status]=requestPage($base.'/events/'.$event); verify($status===404,'Hidden member direct URL blocked');
} finally {
    App\Models\Wish::where('event',$id.'-'.today()->year)->delete();
    App\Models\BirthdayEvent::where('member',$id)->delete();
    App\Models\Member::whereKey($id)->delete();
    if(is_file($jar)) unlink($jar);
}
