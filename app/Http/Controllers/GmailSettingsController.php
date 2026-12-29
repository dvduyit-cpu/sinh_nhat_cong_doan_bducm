<?php
namespace App\Http\Controllers;

use App\Services\GmailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class GmailSettingsController extends Controller
{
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
        return redirect()->route('admin.email')->with('success','Đã lưu cấu hình Gmail. Chưa gửi email; mã sẽ được gửi khi người sinh nhật yêu cầu.');
    }
}
