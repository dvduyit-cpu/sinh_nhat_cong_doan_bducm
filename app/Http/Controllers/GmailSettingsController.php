<?php
namespace App\Http\Controllers;

use App\Services\GmailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class GmailSettingsController extends Controller
{
    public function sendTest(Request $request, GmailSettings $settings) {
        $data = $request->validate(['recipient' => 'required|email:rfc|max:254']);
        if (!$settings->configured()) {
            return redirect()->route('admin.email')->with('warning', 'Vui lòng lưu cấu hình Gmail trước khi gửi thử.');
        }
        try {
            $settings->apply();
            Mail::purge('smtp');
            Mail::to($data['recipient'])->send(new \App\Mail\TestEmail());
        } catch (\Throwable $e) {
            return redirect()->route('admin.email')->with('warning', 'Chưa gửi được email thử. Kiểm tra địa chỉ Gmail, mật khẩu ứng dụng và kết nối SMTP của máy chủ.');
        }
        return redirect()->route('admin.email')->with('success', 'Đã gửi email thử đến '.$data['recipient'].'. Vui lòng kiểm tra hộp thư đến và thư rác.');
    }
    public function edit(GmailSettings $settings) {
        $saved=$settings->get();
        return view('gmail-settings',['gmailAddress'=>$saved['address']??'','gmailName'=>$saved['name']??'Góc kỷ niệm','gmailConfigured'=>$settings->configured()]);
    }
    public function update(Request $request,GmailSettings $settings) {
        $saved=$settings->get();
        $request->merge(['app_password'=>preg_replace('/\s+/','',(string)$request->input('app_password',''))]);
        $data=$request->validate([
            'address'=>'required|email:rfc|max:254','name'=>'required|string|max:120',
            'app_password'=>[(empty($saved['password'])||($saved['address']??'')!==$request->input('address'))?'required':'nullable','regex:/^[a-zA-Z0-9]{16}$/'],
        ],['app_password.regex'=>'Nhập mật khẩu ứng dụng Google gồm 16 ký tự. Không dùng mật khẩu đăng nhập Gmail.']);
        if (!empty($data['app_password'])) $saved['password']=Crypt::encryptString($data['app_password']);
        $saved['address']=$data['address'];$saved['name']=$data['name'];
        DB::table('settings')->updateOrInsert(['name'=>'gmail_sender'],['value'=>json_encode($saved,JSON_THROW_ON_ERROR)]);
        return redirect()->route('admin.email')->with('success','Đã lưu cấu hình Gmail. Mã được gửi khi có yêu cầu; email sinh nhật tự động theo lịch 7h nếu đã bật và cấu hình cron trên hosting.');
    }
}
