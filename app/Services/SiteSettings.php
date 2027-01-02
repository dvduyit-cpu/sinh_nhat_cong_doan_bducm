<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class SiteSettings
{
    public const HERO_FONTS = [
        'playfair' => "'Playfair Display', serif",
        'golden' => "'Golden Hopes', cursive",
        'montserrat' => "'Montserrat', sans-serif",
        'vietnam' => "'Be Vietnam Pro', sans-serif",
        'serif' => 'Georgia, serif',
        'arial' => 'Arial, sans-serif',
        'system' => 'system-ui, sans-serif',
    ];

    public static function heroDefaults(): array
    {
        $defaults = [];
        foreach (['heading' => ['playfair', 64, 38, 700, 'italic'], 'birthday' => ['golden', 112, 72, 400, 'normal'], 'description' => ['montserrat', 16, 14, 400, 'normal']] as $part => $values) {
            foreach (['font', 'size', 'mobile_size', 'weight', 'style'] as $index => $property) {
                $defaults['hero_'.$part.'_'.$property] = $values[$index];
            }
        }
        return $defaults;
    }
    public const FONTS = ['vietnam' => "'Be Vietnam Pro', sans-serif", 'serif' => "Georgia, 'Times New Roman', serif", 'arial' => 'Arial, sans-serif', 'system' => 'system-ui, sans-serif'];
    public static function texts(): array
    {
        return [
            'banner_title' => 'Góc sinh nhật yêu thương',
            'banner_subtitle' => 'Trao lời chúc – Gửi yêu thương – Gắn kết đồng nghiệp',
            'card_title' => 'Happy Birthday',
            'card_letter' => "Một tuổi mới,\nngàn điều tốt đẹp.",
            'card_recipient_label' => 'GỬI ĐẾN',
            'card_open_label' => 'Mở thiệp →',
            'gift_game_title' => 'Quay quà sinh nhật',
            'gift_game_hint' => 'Nhập mã email · Một lượt duy nhất',
            'quick_1' => 'Chúc bạn luôn tỏa sáng và tự tin trong mọi hành trình.',
            'quick_2' => 'Chúc tuổi mới nhiều niềm vui và thành công rực rỡ.',
            'quick_3' => 'Chúc bạn công việc thuận lợi, đạt nhiều kết quả tốt.',
            'hero_eyebrow' => 'MỘT NGÀY ĐẶC BIỆT',
            'extra_1' => 'Gửi lời chúc',
            'extra_2' => 'Quản trị',
            'extra_3' => 'Chúc mừng',
            'extra_4' => 'Gửi những lời chúc tốt đẹp nhất đến',
            'extra_5' => 'Một lời chúc nhỏ',
            'extra_6' => 'Hộp quà bí mật',
            'extra_7' => 'Ghép đôi kỷ niệm',
            'extra_8' => 'Thắp một điều ước',
            'extra_9' => 'Tắt 3 ngọn nến · Gửi điều ước',
            'extra_10' => ' Mưa giấy màu nhẹ nhàng',
            'extra_11' => 'Lời chúc từ Phân hiệu',
            'extra_12' => 'đón những lời chúc',
            'extra_13' => ' Lời chúc đọc',
            'extra_14' => 'Chọn một lời chúc để điền vào biểu mẫu',
            'extra_15' => 'Dành tặng bạn ngày đặc biệt',
            'extra_16' => ' Quà bất ngờ',
            'extra_17' => '▶ Phát nhạc bạn chọn',
            'copy_1' => 'Sinh nhật hôm nay',
            'copy_2' => 'Khoảnh khắc',
            'copy_3' => 'sinh nhật',
            'copy_4' => 'đồng nghiệp trong đại gia đình Phân hiệu.',
            'copy_5' => '✦   ✧   ✦',
            'copy_6' => 'Cùng gửi lời chúc mừng đến những đồng nghiệp có ngày sinh hôm nay!',
            'copy_7' => '← Tất cả thiệp',
            'copy_8' => 'Gửi tim ♡',
            'copy_10' => '💌 Hôm nay chưa có sinh nhật. Hẹn gặp ở ngày đặc biệt tiếp theo!',
            'copy_11' => 'Gửi đến đồng nghiệp của bạn những lời chúc sinh nhật thật ý nghĩa!',
            'copy_12' => 'Một niềm vui lớn',
            'copy_15' => 'Khu gửi lời chúc sẽ mở khi có sinh nhật hôm nay.',
            'copy_16' => 'Lời chúc từ đồng nghiệp',
            'copy_17' => 'Những lời chúc ý nghĩa được gửi đến từ các đồng nghiệp trong Phân hiệu.',
            'copy_19' => 'Trạm niềm vui',
            'copy_20' => 'Một chút bất ngờ, một kỷ niệm đáng yêu dành riêng cho hôm nay.',
            'copy_21' => 'Chọn quà · Nhận thử thách vui',
            'copy_22' => 'Tìm 6 cặp hình sinh nhật',
            'copy_23' => 'Khoảnh khắc đáng nhớ',
            'copy_24' => 'Nhìn lại những khoảnh khắc sinh nhật ấm áp của tập thể!',
            'copy_25' => 'Niềm vui bên đồng nghiệp',
            'copy_26' => 'Ảnh tập thể · Chờ bổ sung',
            'copy_27' => 'Cùng nhau đón tuổi mới',
            'copy_28' => 'Ảnh sự kiện · Chờ bổ sung',
            'copy_29' => 'Chút ngọt ngào ngày sinh nhật',
            'copy_30' => '❧   ✦   ❧',
            'copy_31' => 'Công đoàn Phân hiệu xin gửi đến các đồng nghiệp lời chúc mừng sinh nhật thật nhiều sức khỏe, hạnh phúc, bình an và thành công trong công việc cũng như cuộc sống. Chúc bạn luôn giữ vững tinh thần tích cực, năng lượng nhiệt huyết và tiếp tục đồng hành, đóng góp cho sự phát triển chung của Phân hiệu.',
            'copy_33' => 'Gắn kết đồng nghiệp · Lan tỏa niềm vui · Cùng nhau phát triển',
            'copy_34' => 'THIỆP SINH NHẬT',
            'copy_35' => ' Thiệp sinh nhật',
            'copy_36' => 'Thiệp',
            'copy_37' => ' Bánh kem – Chạm để',
            'copy_38' => 'Chạm vào bánh kem để nhận một điều tốt đẹp',
            'copy_39' => ' Khung lưu lời chúc',
            'copy_40' => 'Lời chúc sinh nhật',
            'copy_41' => '❧   🎂   ❧',
            'copy_42' => '↓   Tải khung lời chúc về máy',
            'copy_43' => '♧   Bấm mở quà để nhận bất ngờ',
            'copy_44' => '♫ Nhạc dành cho buổi tiệc',
            'copy_45' => 'Mở bài nhạc trên YouTube ↗',
            'copy_46' => 'Hoặc chọn một trong 10 bản remix',
            'copy_47' => '♫ Bật nhạc sinh nhật',
        ];
    }
    public static function defaults(): array
    {
        return array_merge(['logo_size' => 150, 'logo_mobile_size' => 110, 'union_logo_size' => 140, 'union_logo_mobile_size' => 100], self::texts(), ['site_name'=>'BAN CHẤP HÀNH CÔNG ĐOÀN CƠ SỞ PHÂN HIỆU TRƯỜNG ĐẠI HỌC BÌNH DƯƠNG TẠI CÀ MAU','font'=>'vietnam','music_volume'=>27,'music_file'=>'','primary'=>'#0455b6','accent'=>'#ed3159','background'=>'#f8f7ff','surface'=>'#ffffff','text_color'=>'#172d55','spacing'=>24,'radius'=>18,'font_size'=>14,'logo'=>'','union_logo'=>'','hero_image'=>'','memory_image_1'=>'','memory_image_2'=>'','show_sidebar'=>true,'show_games'=>true,'show_memories'=>true,'show_greeting'=>true]);
    }
    public static function get(): array
    {
        $saved = json_decode(DB::table('settings')->where('name','site_design')->value('value') ?? '{}', true);
        if (is_array($saved) && in_array($saved['site_name'] ?? '', ['Công đoàn Phân hiệu', 'BAN CHẤP HÀNH CĐCS PHÂN HIỆU TRƯỜNG ĐẠI HỌC BÌNH DƯƠNG TẠI CÀ MAU'], true)) {
            unset($saved['site_name']);
        }
        return array_replace(self::heroDefaults(), self::defaults(), is_array($saved) ? $saved : []);
    }
}
