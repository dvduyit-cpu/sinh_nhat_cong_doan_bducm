<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class BirthdayMailSettings
{
    public static function defaults(): array
    {
        return [
            'greeting_enabled' => true,
            'notice_enabled' => true,
            'web_url' => rtrim(config('app.url'), '/'),
            'color' => '#0756b3',
            'signature' => 'Ban Chấp hành Công đoàn cơ sở Phân hiệu Trường Đại học Bình Dương tại Cà Mau',
            'greeting_subject' => 'Chúc mừng sinh nhật {name}!',
            'greeting_title' => 'Chúc mừng sinh nhật, {name}!',
            'greeting_body' => "Thân gửi {name},\n\nNhân ngày sinh nhật {date}, Công đoàn Phân hiệu chúc bạn thật nhiều sức khỏe, hạnh phúc và thành công. Mong tuổi mới của bạn luôn rực rỡ, bình an và đầy những niềm vui!\n\nMời bạn mở thiệp để đón nhận lời chúc từ đồng nghiệp và lưu lại những kỷ niệm dành riêng cho mình.",
            'greeting_button' => 'Mở thiệp sinh nhật của bạn',
            'notice_subject' => 'Hôm nay {date}: cùng chúc mừng sinh nhật {birthdays}',
            'notice_title' => 'Hôm nay, ai đang đón tuổi mới?',
            'notice_body' => "Thân gửi {name},\n\nHôm nay {date} là sinh nhật của: {birthdays}.\n\nMời bạn dành một lời chúc thật đẹp đến đồng nghiệp. Mỗi lời chúc là một niềm vui và sẽ được lưu trong thiệp cá nhân của người nhận.",
            'notice_button' => 'Gửi lời chúc sinh nhật',
        ];
    }

    public static function get(): array
    {
        $saved = json_decode(DB::table('settings')->where('name', 'birthday_mail_templates')->value('value') ?? '{}', true);
        return array_replace(self::defaults(), is_array($saved) ? array_intersect_key($saved, self::defaults()) : []);
    }

    public static function text(string $text, array $values): string
    {
        return strtr($text, array_combine(
            array_map(fn ($key) => '{'.$key.'}', array_keys($values)), array_values($values)
        ));
    }

    public static function cardUrl(string $event): string
    {
        return rtrim(self::get()['web_url'], '/').'/events/'.rawurlencode($event);
    }

    public static function wishUrl(?string $event = null): string
    {
        return rtrim(self::get()['web_url'], '/').'/'
            .($event ? '?celebrate='.rawurlencode($event) : '').'#send-wish';
    }
}
