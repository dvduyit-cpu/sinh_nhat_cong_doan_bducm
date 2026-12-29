<?php
namespace App\Services;

use Illuminate\Support\Str;

class WishModeration
{
    /** Deterministic screening, not a complete understanding of intent. */
    public function status(string $sender, string $message): string
    {
        foreach (['sender'=>$sender, 'message'=>$message] as $field=>$value) {
            if ($this->matches($value, [
                'địt', 'đụ má', 'đụ mẹ', 'địt mẹ', 'địt má', 'đéo', 'vãi lồn', 'cặc', 'lồn',
                'đmm', 'đm', 'dmm', 'dm', 'đcm', 'dcm', 'vcl', 'vl', 'cc',
                'fuck', 'fucking', 'bitch', 'shit', 'asshole',
            ])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $field=>'Nội dung có từ ngữ không phù hợp. Bạn vui lòng dùng lời lẽ lịch sự, tích cực trước khi gửi nhé.',
                ]);
            }
        }

        foreach ([$sender,$message] as $value) {
            if ($this->matches($value, [
                'đồ ngu', 'mày ngu', 'ngu ngốc', 'đồ điên', 'khốn nạn', 'mất dạy', 'vô dụng', 'súc vật',
                'rác rưởi', 'cút', 'đáng ghét', 'xấu xí', 'đồ chó', 'con chó',
                'chết đi', 'đi chết', 'chết sớm', 'chết tiệt', 'giết mày', 'tao giết',
                'hate you', 'kill you', 'go die', 'idiot', 'stupid',
            ])) return 'pending';
        }
        return 'approved';
    }

    private function matches(string $value, array $phrases): bool
    {
        // Remove invisible separators; normalize accents, common substitutions and punctuation.
        $value=preg_replace('/[\p{Cf}\p{Mn}]/u','',mb_strtolower($value));
        $value=Str::ascii($value,'vi');
        $value=strtr($value,['0'=>'o','1'=>'i','3'=>'e','4'=>'a','5'=>'s','7'=>'t','@'=>'a','$'=>'s']);
        $value=trim(preg_replace('/[^a-z0-9]+/',' ',$value));
        foreach ($phrases as $phrase) {
            $phrase=Str::ascii(mb_strtolower($phrase),'vi');
            // Also catch letters separated by dots/spaces, without matching inside normal words.
            $letters=str_split(str_replace(' ','',$phrase));
            $pattern=implode(' *',array_map(fn($letter)=>preg_quote($letter,'/'),$letters));
            if (preg_match('/(?<![a-z0-9])'.$pattern.'(?![a-z0-9])/',$value)) return true;
        }
        return false;
    }
}
