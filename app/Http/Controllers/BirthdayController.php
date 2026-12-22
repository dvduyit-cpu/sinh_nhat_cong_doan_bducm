<?php
namespace App\Http\Controllers;
use App\Models\BirthdayEvent;
use App\Models\Member;
use App\Models\Wish;
use App\Services\Birthdays;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class BirthdayController extends Controller {
    public function index(Request $request, Birthdays $birthdays) {
        foreach (['templates'=>'templates','admin'=>'admin','archive'=>'archive'] as $key=>$route) if ($request->has($key)) return redirect()->route($route);
        if ($request->filled('event')) return redirect()->route('events.show',['event'=>$request->query('event')]);
        $birthdays->sync();
        $events=BirthdayEvent::with(['person','wishes'=>fn($q)=>$q->where('status','approved')])->where('date',today()->toDateString())->get()->filter->visibleToday();
        return view('home',compact('events'));
    }
    public function templates() { return view('templates'); }
    public function show(Request $request, BirthdayEvent $event) {
        $event->load('person');
        abort_unless($request->session()->get('admin')||$event->visibleToday(),404);
        $wishes=$event->wishes()->where('status','approved')->get();
        return view('event',compact('event','wishes'));
    }
    public function wish(Request $request, BirthdayEvent $event) {
        $data=$request->validate(['sender'=>'required|string|max:100','message'=>'required|string|max:1000'],[
            'sender.required'=>'Bạn cho mình biết tên nhé.',
            'sender.max'=>'Tên của bạn tối đa 100 ký tự nhé.',
            'message.required'=>'Viết một lời chúc nhỏ trước khi gửi nhé.',
            'message.max'=>'Lời chúc tối đa 1000 ký tự nhé.',
        ]);
        DB::transaction(function()use($event,$data){
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            $event->load('person');
            abort_unless($event->visibleToday(),403,'Chỉ nhận lời chúc trong ngày sinh nhật.');
            $event->wishes()->create($data+['id'=>Str::random(20),'status'=>'approved','time'=>now()->format('Y-m-d H:i:s')]);
        });
        if($request->expectsJson()) return response()->json(['message'=>'Đã gửi lời chúc! Mọi người đều có thể xem bên dưới.'],201);
        $target=route('events.show',$event).'?open=1';
        return redirect()->to($target)->with('success','Đã gửi lời chúc! Mọi người đều có thể xem bên dưới.');
    }
    public function homeWish(Request $request) {
        $request->validate(['event'=>'required|string|max:100']);
        return $this->wish($request,BirthdayEvent::findOrFail($request->input('event')));
    }
    public function publicWishes(Request $request) {
        $events=BirthdayEvent::with('person')->where('date',today()->toDateString())->get()->filter->visibleToday();
        $query=Wish::with('birthdayEvent')->whereIn('event',$events->modelKeys())->where('status','approved');
        if($request->filled('event')) $query->where('event',$request->query('event'));
        $wishes=$query->orderByDesc('sequence')->get();
        $partial=$request->query('layout')==='card'?'partials.card-wishes':'partials.wish-list';
        return response()->json(['html'=>view($partial,compact('wishes'))->render(),'count'=>$wishes->count()])->header('Cache-Control','no-store');
    }
    public function admin(Request $request) {
        $configured=(bool)DB::table('settings')->where('name','password')->value('value');
        $members=$request->session()->get('admin')?Member::orderBy('name')->get():collect();
        $messages=$request->session()->get('admin')?Wish::with('birthdayEvent')->orderByDesc('sequence')->get():collect();
        return view('admin',compact('configured','members','messages'));
    }
    public function setup(Request $request) {
        $request->validate(['password'=>'required|string|min:12|max:100']);
        DB::transaction(function()use($request){
            $setting=DB::table('settings')->where('name','password')->lockForUpdate()->first();
            if ($setting->value) throw ValidationException::withMessages(['password'=>'Đã thiết lập mật khẩu. Vui lòng đăng nhập.']);
            DB::table('settings')->where('name','password')->update(['value'=>Hash::make($request->input('password'))]);
        });
        $request->session()->regenerate(); $request->session()->put('admin',true);
        return redirect()->route('admin');
    }
    public function login(Request $request) {
        $request->validate(['password'=>'required|string|max:100']);
        $hash=DB::table('settings')->where('name','password')->value('value');
        if (!$hash||!Hash::check($request->input('password'),$hash)) throw ValidationException::withMessages(['password'=>'Mật khẩu không đúng.']);
        $request->session()->regenerate(); $request->session()->put('admin',true);
        return redirect()->route('admin');
    }
    public function logout(Request $request) {
        $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('home');
    }
    public function member(Request $request, Birthdays $birthdays, ?Member $member=null) {
        $data=$request->validate(['name'=>'required|string|max:100','unit'=>'nullable|string|max:150','day'=>'required|integer|between:1,31','month'=>'required|integer|between:1,12','gender'=>['required',Rule::in(['unspecified','female','male'])],'card_color'=>['required',Rule::in(['blue','red'])],'active'=>'sometimes|accepted']);
        if (!checkdate((int)$data['month'],(int)$data['day'],2000)) throw ValidationException::withMessages(['day'=>'Ngày sinh không hợp lệ.']);
        $data['unit']=$data['unit']??''; $data['active']=$request->boolean('active');
        DB::transaction(function()use($member,$data,$birthdays){
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            if ($member?->exists) $member->update($data); else Member::create($data+['id'=>Str::random(20)]);
            $birthdays->sync();
        });
        return redirect()->route('admin')->with('success','Đã lưu thành viên và mẫu thiệp.');
    }
    public function moderate(Request $request, Wish $wish) {
        $data=$request->validate(['status'=>['required',Rule::in(['pending','approved','hidden'])]]);
        $wish->update($data);
        return redirect()->to(route('admin').'#moderation')->with('success','Đã cập nhật lời chúc.');
    }
    public function archive() {
        $events=BirthdayEvent::with('person')->orderByDesc('date')->get();
        return view('archive',compact('events'));
    }
    public function import(Request $request, Birthdays $birthdays) {
        $request->validate(['csv'=>'required|file|max:1024']);
        $handle=fopen($request->file('csv')->getRealPath(),'r'); $rows=[];
        try {
            fgetcsv($handle,0,',','"','');
            while(($row=fgetcsv($handle,0,',','"',''))!==false) {
                if ($row===[null]) continue;
                if(count($row)<4||!trim($row[0])||mb_strlen(trim($row[0]))>100||mb_strlen(trim($row[1]))>150||!checkdate((int)$row[3],(int)$row[2],2000)) throw ValidationException::withMessages(['csv'=>'CSV không hợp lệ ở dòng '.(count($rows)+2)]);
                $rows[]=['name'=>trim($row[0]),'unit'=>trim($row[1]),'day'=>(int)$row[2],'month'=>(int)$row[3]];
                if(count($rows)>5000) throw ValidationException::withMessages(['csv'=>'Tối đa 5000 thành viên mỗi lần nhập.']);
            }
        } finally { fclose($handle); }
        DB::transaction(function()use($rows,$birthdays){
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            foreach($rows as $row) Member::firstOrCreate($row,['id'=>Str::random(20),'active'=>true,'gender'=>'unspecified','card_color'=>'blue']);
            $birthdays->sync();
        });
        return redirect()->route('admin')->with('success','Đã nhập danh sách. Chọn giới tính và màu thiệp cho từng thành viên.');
    }
}
