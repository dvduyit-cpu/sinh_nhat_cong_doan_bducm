<?php
namespace App\Services;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class GmailSettings
{
    public function get(): array {
        $value=json_decode(DB::table('settings')->where('name','gmail_sender')->value('value')??'{}',true);
        return is_array($value)?$value:[];
    }
    public function configured(): bool {
        $settings=$this->get();
        return !empty($settings['address'])&&!empty($settings['password']);
    }
    public function apply(): void {
        $settings=$this->get();
        if (!$this->configured()) return;
        config([
            'mail.default'=>'smtp',
            'mail.mailers.smtp'=>[
                'transport'=>'smtp','scheme'=>'smtps','host'=>'smtp.gmail.com','port'=>465,
                'username'=>$settings['address'],'password'=>Crypt::decryptString($settings['password']),
                'timeout'=>15,'local_domain'=>parse_url(config('app.url'),PHP_URL_HOST),
            ],
            'mail.from.address'=>$settings['address'],'mail.from.name'=>$settings['name'],
        ]);
    }
}
