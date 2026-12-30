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
                abort_unless($cardOnly?$locked->availableForKeepsake():($locked->visibleToday() || $locked->remainingGiftSpins()>0),403,'Thiệp chưa mở hoặc không còn khả dụng.');
                $email=$locked->person->email;
                if (!$email || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw ValidationException::withMessages(['event'=>'Người sinh nhật chưa có email hợp lệ. Vui lòng nhờ quản trị viên cập nhật.']);
                $draw=DB::table('gift_draws')->where('event',$event->id)->first();
                if ($draw?->prize && !$cardOnly && $locked->remainingGiftSpins()<=0) throw ValidationException::withMessages(['event'=>'Bạn đã dùng hết lượt. Liên hệ quản trị viên nếu cần cấp thêm.']);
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
        $data=$request->validate(['code'=>[$unlocked?'nullable':'required','regex:/^[0-9]{6}$/'], 'request_id'=>'nullable|uuid']);
        $result=DB::transaction(function()use($event,$data,$unlocked){
            $locked=BirthdayEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();
            $locked->load('person');
            $replay = !empty($data['request_id']) && DB::table('gift_awards')->where('event',$event->id)->where('request_id',$data['request_id'])->exists();
            abort_unless($locked->visibleToday() || ($locked->availableForKeepsake() && ((int)$locked->bonus_spins>0 || $replay)),403,'Chỉ quay trong ngày sinh nhật hoặc khi được cấp lượt bổ sung.');
            $draw=DB::table('gift_draws')->where('event',$event->id)->first();
            if (!$draw) return ['error'=>'Bạn cần gửi mã bí mật qua email trước.'];
            if ($draw->email!==$locked->person->email) return ['error'=>'Email đã thay đổi. Vui lòng yêu cầu mã mới.'];
            if (!$unlocked && $draw->attempts>=5) return ['error'=>'Đã nhập sai 5 lần. Vui lòng yêu cầu mã mới.'];
            if (!$unlocked && !Hash::check($data['code'],$draw->code_hash)) {
                DB::table('gift_draws')->where('event',$event->id)->increment('attempts');
                return ['error'=>'Mã không đúng. Vui lòng kiểm tra email.'];
            }
            $requestId = $data['request_id'] ?? null;
            $previous = $requestId ? DB::table('gift_awards')->where('event',$event->id)->where('request_id',$requestId)->first() : null;
            if ($previous) return ['prize'=>$previous->prize,'already_drawn'=>true,'remaining_spins'=>$locked->remainingGiftSpins()];
            if ($draw->prize && (!$requestId || $locked->remainingGiftSpins()<=0)) return ['prize'=>$draw->prize,'already_drawn'=>true,'remaining_spins'=>$locked->remainingGiftSpins()];
            if (!$unlocked && now()->greaterThanOrEqualTo($draw->expires_at)) return ['error'=>'Mã đã hết hạn. Vui lòng yêu cầu mã mới.'];
            // Lock in a consistent order so stock cannot be awarded twice across recipients.
            $stock = DB::table('gift_inventory')->orderBy('id')->lockForUpdate()->get()->filter(fn($item) => $item->active && $item->quantity>0)->values();
            if ($stock->isEmpty()) return ['error'=>'Quà hiện đã hết. Lượt của bạn vẫn được giữ, vui lòng liên hệ quản trị viên bổ sung quà.'];
            $item = $stock[random_int(0, $stock->count()-1)];
            DB::table('gift_inventory')->where('id',$item->id)->decrement('quantity');
            if ($draw->prize || !$locked->visibleToday()) $locked->decrement('bonus_spins');
            DB::table('gift_awards')->insert(['event'=>$event->id,'inventory_id'=>$item->id,'request_id'=>$requestId,'email'=>$draw->email,'prize'=>$item->name,'drawn_at'=>now()]);
            DB::table('gift_draws')->where('event',$event->id)->update(['prize'=>$item->name,'drawn_at'=>now(),'receipt_sent_at'=>null,'receipt_attempted_at'=>null,'receipt_failed'=>false]);
            return ['prize'=>$item->name,'already_drawn'=>false,'remaining_spins'=>$locked->remainingGiftSpins(),'prizes'=>$stock->pluck('name')->all()];
        });
        if (isset($result['error'])) throw ValidationException::withMessages(['code'=>$result['error']]);
        $awardQuery = DB::table('gift_awards')->where('event',$event->id);
        $award = !empty($data['request_id']) ? (clone $awardQuery)->where('request_id',$data['request_id'])->first() : null;
        $award ??= $awardQuery->orderByDesc('id')->first();
        $result['award_id'] = $award?->id;
        $result['drawn_at'] = $award ? \Carbon\Carbon::parse($award->drawn_at)->format('d/m/Y H:i') : null;
        $sent=app(\App\Services\GiftReceipt::class)->send($event->id);
        return response()->json($result+['receipt_sent'=>$sent,'message'=>$sent?'Thông tin quà tặng đã được gửi đến email của bạn. Vui lòng xuất trình email xác nhận tại Phòng Hành chính – Tổng hợp để nhận quà hiện vật nhé!':'Quà đã được lưu. Email kết quả chưa gửi được; quản trị viên có thể gửi lại, bạn không mất quà.']);
    }

    public function resend(BirthdayEvent $event) {
        $sent=app(\App\Services\GiftReceipt::class)->send($event->id);
        return redirect()->to(route('admin',['section'=>'gifts']))->with($sent?'success':'warning',$sent?'Email kết quả quà đã được gửi.':'Chưa gửi được email hoặc cần chờ 60 giây giữa các lần thử. Kiểm tra cấu hình Gmail.');
    }
}
