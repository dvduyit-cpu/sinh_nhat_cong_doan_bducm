<?php

namespace App\Http\Controllers;

use App\Mail\BirthdayGreeting;
use App\Mail\BirthdayNotice;
use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Services\BirthdayMailSettings;
use App\Services\GmailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BirthdayMailSettingsController extends Controller
{
    public function edit()
    {
        return view('birthday-mail-settings', ['templates' => BirthdayMailSettings::get()]);
    }

    public function update(Request $request)
    {
        $rules = [
            'web_url' => ['required', 'url:http,https', 'max:500', function ($attribute, $value, $fail) {
                $parts = parse_url($value);
                if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
                    $fail('Địa chỉ website không được chứa tài khoản, tham số hoặc dấu #.');
                }
            }],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'greeting_enabled' => 'sometimes|boolean', 'notice_enabled' => 'sometimes|boolean',
        ];
        foreach (['signature', 'greeting_subject', 'greeting_title', 'greeting_body', 'greeting_button',
            'notice_subject', 'notice_title', 'notice_body', 'notice_button'] as $key) {
            $rules[$key] = 'required|string|max:'.(str_ends_with($key, '_body') ? 6000 : 500);
        }
        $data = $request->validate($rules);
        $data['greeting_enabled'] = $request->boolean('greeting_enabled');
        $data['notice_enabled'] = $request->boolean('notice_enabled');
        $data['web_url'] = rtrim($data['web_url'], '/');
        DB::table('settings')->updateOrInsert(['name' => 'birthday_mail_templates'],
            ['value' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        return redirect()->route('admin.birthday-mail')->with('success', 'Đã lưu mẫu email sinh nhật và thông báo nội bộ.');
    }

    public function preview(string $kind)
    {
        abort_unless(in_array($kind, ['greeting', 'notice'], true), 404);
        $event = new BirthdayEvent(['id' => 'preview', 'name' => 'Nguyễn An', 'unit' => 'Phân hiệu', 'date' => today()->toDateString()]);
        $event->setRelation('person', new Member(['birth_year' => today()->year - 30]));
        $mail = $kind === 'greeting' ? new BirthdayGreeting($event, true, '123456', now()->addHours(24)->toDateTimeString())
            : new BirthdayNotice(new Member(['name' => 'Trần Bình']), collect([$event]));
        return response($mail->render())->header('Cache-Control', 'no-store');
    }

    public function sendTest(Request $request, GmailSettings $gmail)
    {
        $data = $request->validate(['recipient' => 'required|email:rfc|max:254',
            'kind' => 'sometimes|required|in:greeting,notice,both'], [
            'recipient.required' => 'Nhập email nhận thiệp thử.',
            'recipient.email' => 'Địa chỉ email nhận thử không hợp lệ.',
        ]);
        try {
            $gmail->apply();
            if (in_array(config('mail.default'), ['log', 'array'], true)) {
                return redirect()->route('admin.birthday-mail')->withInput($data)
                    ->with('warning', 'Vui lòng lưu cấu hình Gmail hoặc SMTP trước khi gửi thiệp thử.');
            }
            if ($gmail->configured()) Mail::purge('smtp');
            $event = new BirthdayEvent(['id' => 'preview', 'name' => 'Nguyễn An',
                'unit' => 'Phân hiệu', 'date' => today()->toDateString()]);
            $event->setRelation('person', new Member(['birth_year' => today()->year - 30]));
            $events = collect([$event,
                new BirthdayEvent(['id' => 'preview-2', 'name' => 'Trần Bình', 'unit' => 'Phòng Hành chính', 'date' => today()->toDateString()]),
                new BirthdayEvent(['id' => 'preview-3', 'name' => 'Lê Chi', 'unit' => 'Phòng Đào tạo', 'date' => today()->toDateString()]),
            ]);
            $kind = $data['kind'] ?? 'greeting';
            $mails = [];
            if ($kind !== 'notice') $mails['thiệp cá nhân'] = new BirthdayGreeting($event, true, '123456', now()->addHours(24)->toDateTimeString());
            if ($kind !== 'greeting') $mails['thông báo tổng hợp'] = new BirthdayNotice(new Member(['name' => 'Bạn đồng nghiệp']), $events, true);
            $sent = [];
            $failed = [];
            foreach ($mails as $label => $mail) {
                try {
                    Mail::to($data['recipient'])->send($mail);
                    $sent[] = $label;
                } catch (\Throwable $e) {
                    report($e);
                    $failed[] = $label;
                }
            }
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('admin.birthday-mail')->withInput($data)
                ->with('warning', 'Chưa gửi được thiệp thử. Kiểm tra Gmail, mật khẩu ứng dụng hoặc kết nối SMTP rồi thử lại.');
        }
        if ($failed) {
            $message = $sent ? 'Đã gửi: '.implode(', ', $sent).'. ' : '';
            return redirect()->route('admin.birthday-mail')->withInput($data)
                ->with('warning', $message.'Chưa gửi được: '.implode(', ', $failed).'. Kiểm tra Gmail hoặc SMTP rồi thử lại.');
        }
        return redirect()->route('admin.birthday-mail')->withInput($data)
            ->with('success', 'Đã gửi '.count($sent).' thư thử ('.implode(', ', $sent).') đến '.$data['recipient'].'. Vui lòng kiểm tra hộp thư đến và thư rác.');
    }
}
