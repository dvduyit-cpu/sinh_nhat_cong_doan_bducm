<?php
namespace App\Http\Controllers;

use App\Mail\BirthdayGiftCode;
use App\Models\BirthdayEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class GiftController extends Controller
{
    public const PRIZES=['Gậy đấm lưng','Móc khóa','Bộ bình chiết du lịch'];

    public function unlock(Request $request, BirthdayEvent $event)
    {
        $data=$request->validate(['code'=>['required','regex:/^[0-9]{6}$/']]);
        $event->load('person');
        abort_unless($event->availableForKeepsake(),403);
        $valid=DB::transaction(function()use($event,$data){
            $draw=DB::table('gift_draws')->where('event',$event->id)->lockForUpdate()->first();
            if (!$draw || $draw->email!==$event->person->email || $draw->attempts>=5 || now()->greaterThanOrEqualTo($draw->expires_at)) return false;
            if (!Hash::check($data['code'],$draw->code_hash)) {
                DB::table('gift_draws')->where('event',$event->id)->increment('attempts');
                return false;
            }
            return true;
        });
        if (!$valid) throw ValidationException::withMessages(['code'=>'Mã không đúng hoặc đã hết hạn. Vui lòng kiểm tra email hoặc yêu cầu mã mới.']);
        $request->session()->put('unlocked_cards.'.$event->id,true);
        $request->session()->put('card_emails.'.$event->id,$event->person->email);
        $request->session()->put('keepsake_members.'.$event->member,$event->person->email);
        return response()->json(['url'=>route('events.show',$event)]);
    }

    public function cardCode(BirthdayEvent $event) { return $this->code($event,true); }

    public function code(BirthdayEvent $event, bool $cardOnly=false)
    {
        app(\App\Services\GmailSettings::class)->apply();
        // Never pretend that log/array mail transports delivered a real email.
        if (!app()->environment('testing') && !in_array(config('mail.default'),['smtp','ses','postmark','resend','mailgun','sendmail'])) {
            return response()->json(['message'=>'Chức năng gửi mã chưa được cấu hình email. Vui lòng liên hệ quản trị viên.'],503);
        }
        try {
            DB::transaction(function()use($event,$cardOnly){
                $locked=BirthdayEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
                $locked->load('person');
                abort_unless($cardOnly?$locked->availableForKeepsake():$locked->visibleToday(),403,'Thiệp chưa mở hoặc không còn khả dụng.');
                $email=$locked->person->email;
                if (!$email || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw ValidationException::withMessages(['event'=>'Người sinh nhật chưa có email hợp lệ. Vui lòng nhờ quản trị viên cập nhật.']);
                $draw=DB::table('gift_draws')->where('event',$event->id)->first();
                if ($draw?->prize && !$cardOnly) throw ValidationException::withMessages(['event'=>'Bạn đã quay quà trong kỳ sinh nhật này. Không thể cấp thêm lượt.']);
                if ($draw && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($draw->sent_at),true)<60) throw ValidationException::withMessages(['event'=>'Vui lòng chờ 60 giây trước khi gửi lại mã.']);
                $sendCount=$draw?->send_count??0;
                if ($cardOnly && $draw && \Illuminate\Support\Carbon::parse($draw->sent_at)->lt(today())) $sendCount=0;
                if ($sendCount>=5) throw ValidationException::withMessages(['event'=>'Đã đạt giới hạn gửi mã. Vui lòng thử lại vào ngày mai.']);
                $code=(string)random_int(100000,999999);
                DB::table('gift_draws')->updateOrInsert(['event'=>$event->id],[
                    'email'=>$email,'code_hash'=>Hash::make($code),'expires_at'=>now()->addMinutes(10),
                    'sent_at'=>now(),'send_count'=>$sendCount+1,'attempts'=>0,
                ]);
                Mail::to($email)->send(new BirthdayGiftCode($locked->name,$code));
            });
        } catch (ValidationException $e) { throw $e;
        } catch (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e) {
            report($e);
            return response()->json(['message'=>'Chưa gửi được email. Vui lòng thử lại sau hoặc liên hệ quản trị viên.'],503);
        }
        return response()->json(['message'=>'Mã bí mật đã được gửi đến email do quản trị viên đăng ký cho người sinh nhật. Mã có hiệu lực 10 phút.']);
    }

    public function draw(Request $request, BirthdayEvent $event)
    {
        $event->load('person');
        $unlocked=$event->keepsakeUnlocked($request);
        $data=$request->validate(['code'=>[$unlocked?'nullable':'required','regex:/^[0-9]{6}$/']]);
        $result=DB::transaction(function()use($event,$data,$unlocked){
            $locked=BirthdayEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $locked->load('person');
            abort_unless($locked->visibleToday(),403,'Chỉ quay quà trong ngày sinh nhật.');
            $draw=DB::table('gift_draws')->where('event',$event->id)->first();
            if (!$draw) return ['error'=>'Bạn cần gửi mã bí mật qua email trước.'];
            if ($draw->email!==$locked->person->email) return ['error'=>'Email đã thay đổi. Vui lòng yêu cầu mã mới.'];
            if (!$unlocked && $draw->attempts>=5) return ['error'=>'Đã nhập sai 5 lần. Vui lòng yêu cầu mã mới.'];
            if (!$unlocked && !Hash::check($data['code'],$draw->code_hash)) {
                DB::table('gift_draws')->where('event',$event->id)->increment('attempts');
                return ['error'=>'Mã không đúng. Vui lòng kiểm tra email.'];
            }
            if ($draw->prize) return ['prize'=>$draw->prize,'already_drawn'=>true];
            if (!$unlocked && now()->greaterThanOrEqualTo($draw->expires_at)) return ['error'=>'Mã đã hết hạn. Vui lòng yêu cầu mã mới.'];
            $prize=self::PRIZES[random_int(0,count(self::PRIZES)-1)];
            DB::table('gift_draws')->where('event',$event->id)->update(['prize'=>$prize,'drawn_at'=>now()]);
            return ['prize'=>$prize,'already_drawn'=>false];
        });
        if (isset($result['error'])) throw ValidationException::withMessages(['code'=>$result['error']]);
        $sent=app(\App\Services\GiftReceipt::class)->send($event->id);
        return response()->json($result+['receipt_sent'=>$sent,'message'=>$sent?'Quà đã được lưu và tên món quà đã gửi đến email của bạn.':'Quà đã được lưu. Email kết quả chưa gửi được; quản trị viên có thể gửi lại, bạn không mất quà.']);
    }

    public function resend(BirthdayEvent $event) {
        $sent=app(\App\Services\GiftReceipt::class)->send($event->id);
        return redirect()->to(route('admin',['section'=>'gifts']))->with($sent?'success':'warning',$sent?'Email kết quả quà đã được gửi.':'Chưa gửi được email hoặc cần chờ 60 giây giữa các lần thử. Kiểm tra cấu hình Gmail.');
    }
}
