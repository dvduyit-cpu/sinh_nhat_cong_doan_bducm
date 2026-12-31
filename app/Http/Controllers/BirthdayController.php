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
        abort_unless($request->session()->get('admin')||$event->availableForKeepsake(),404);
        $unlocked=$event->keepsakeUnlocked($request);
        $wishes=$unlocked?$event->wishes()->where('status','approved')->orderByDesc('time')->get():collect();
        $gift=$unlocked?DB::table('gift_draws')->where('event',$event->id)->value('prize'):null;
        $keepsakes=$unlocked?BirthdayEvent::where('member',$event->member)->where('date','<=',today()->toDateString())
            ->withCount(['wishes'=>fn($q)=>$q->where('status','approved')])->orderByDesc('date')->get():collect();
        $giftHistory = $unlocked ? DB::table('gift_awards')->where('event',$event->id)->orderByDesc('id')->get() : collect();
        $remainingSpins = $unlocked ? $event->remainingGiftSpins() : 0;
        return view('event',compact('event','wishes','unlocked','gift','keepsakes','giftHistory','remainingSpins'));
    }
    public function memories(Request $request, BirthdayEvent $event) {
        $event->load('person');
        abort_unless($event->availableForKeepsake(),404);
        abort_unless($event->keepsakeUnlocked($request),403);
        $wishes=$event->wishes()->where('status','approved')->orderByDesc('time')->get();
        return response()->json(['html'=>view('partials.keepsake-wishes',compact('wishes'))->render(),'count'=>$wishes->count()])->header('Cache-Control','no-store');
    }
    public function printKeepsake(Request $request, BirthdayEvent $event) {
        $event->load('person');
        abort_unless($event->availableForKeepsake(), 404);
        abort_unless($event->keepsakeUnlocked($request), 403);
        $wishes = $event->wishes()->where('status', 'approved')->orderByDesc('time')->get();
        return response()->view('keepsake-print', compact('event', 'wishes'))
            ->header('Cache-Control', 'private, no-store');
    }
    public function wish(Request $request, BirthdayEvent $event) {
        $data=$request->validate(['sender'=>'required|string|max:100','message'=>'required|string|max:1000'],[
            'sender.required'=>'Bạn cho mình biết tên nhé.',
            'sender.max'=>'Tên của bạn tối đa 100 ký tự nhé.',
            'message.required'=>'Viết một lời chúc nhỏ trước khi gửi nhé.',
            'message.max'=>'Lời chúc tối đa 1000 ký tự nhé.',
        ]);
        $status=app(\App\Services\WishModeration::class)->status($data['sender'],$data['message']);
        DB::transaction(function()use($event,$data,$status){
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            $event->load('person');
            abort_unless($event->visibleToday(),403,'Chỉ nhận lời chúc trong ngày sinh nhật.');
            $event->wishes()->create($data+['id'=>Str::random(20),'status'=>$status,'time'=>now()->format('Y-m-d H:i:s')]);
        });
        $feedback=$status==='pending'?'Lời chúc đã được gửi và đang chờ quản trị viên duyệt trước khi hiển thị.':'Đã gửi lời chúc! Mọi người đều có thể xem bên dưới.';
        if($request->expectsJson()) return response()->json(['message'=>$feedback,'status'=>$status],201);
        $target=route('events.show',$event).'?open=1';
        return redirect()->to($target)->with('success',$feedback);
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
        if (!$request->session()->get('admin')) return view('admin',compact('configured'));
        $data=$request->validate(['section'=>['nullable',Rule::in(['dashboard','members','wishes','gifts','import'])],'q'=>'nullable|string|max:100','status'=>['nullable',Rule::in(['pending','approved','hidden'])],'month'=>'nullable|integer|between:1,12']);
        $section=$data['section']??'dashboard';$search=trim($data['q']??'');
        $members=Member::query()->when($section==='members'&&$search,fn($q)=>$q->where(fn($q)=>$q->where('name','like','%'.$search.'%')->orWhere('unit','like','%'.$search.'%')->orWhere('email','like','%'.$search.'%')))->when($section==='members'&&!empty($data['month']),fn($q)=>$q->where('month',$data['month']))->orderBy('name')->paginate($section==='dashboard'?5:15,['*'],'members_page')->withQueryString();
        $messages=Wish::with('birthdayEvent')->when($section==='wishes'&&$search,fn($q)=>$q->where(fn($q)=>$q->where('sender','like','%'.$search.'%')->orWhere('message','like','%'.$search.'%')))->when($section==='wishes'&&!empty($data['status']),fn($q)=>$q->where('status',$data['status']))->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->orderByDesc('sequence')->paginate($section==='dashboard'?5:15,['*'],'wishes_page')->withQueryString();
        $giftResults=DB::table('gift_awards')->join('events','events.id','=','gift_awards.event')->whereNotNull('gift_awards.prize')->when($section==='gifts'&&$search,fn($q)=>$q->where(fn($q)=>$q->where('events.name','like','%'.$search.'%')->orWhere('gift_awards.prize','like','%'.$search.'%')))->select('events.name','gift_awards.*')->orderByDesc('gift_awards.drawn_at')->paginate($section==='dashboard'?5:15,['*'],'gifts_page')->withQueryString();
        $stats=['members'=>Member::count(),'today'=>BirthdayEvent::with('person')->where('date',today()->toDateString())->get()->filter->visibleToday()->count(),'pending'=>Wish::where('status','pending')->count(),'gifts'=>DB::table('gift_awards')->count()];
        return view('admin',compact('configured','members','messages','giftResults','section','search','stats'));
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
        $data=$request->validate(['name'=>'required|string|max:100','unit'=>'nullable|string|max:150','email'=>'nullable|email:rfc|max:254','day'=>'required|integer|between:1,31','month'=>'required|integer|between:1,12','birth_year'=>'nullable|integer|between:1900,'.today()->year,'gender'=>['required',Rule::in(['unspecified','female','male'])],'card_color'=>['required',Rule::in(['blue','red'])],'active'=>'sometimes|accepted']);
        if (!checkdate((int)$data['month'],(int)$data['day'],(int)($data['birth_year']??2000))) throw ValidationException::withMessages(['day'=>'Ngày sinh không hợp lệ.']);
        $data['unit']=$data['unit']??''; $data['active']=$request->boolean('active');
        DB::transaction(function()use($member,$data,$birthdays){
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            if ($member?->exists) $member->update($data); else Member::create($data+['id'=>Str::random(20)]);
            $birthdays->sync();
        });
        return redirect()->route('admin',$request->input('return_section')==='members'?['section'=>'members']:[])->with('success','Đã lưu thành viên và mẫu thiệp.');
    }
    public function moderate(Request $request, Wish $wish) {
        $data=$request->validate(['status'=>['required',Rule::in(['pending','approved','hidden'])]]);
        $wish->update($data);
        return redirect()->to(route('admin',['section'=>'wishes']))->with('success','Đã cập nhật lời chúc.');
    }
    public function destroyMembers(Request $request) {
        $data = $request->validate([
            'member_ids' => 'required|array|min:1|max:100',
            'member_ids.*' => 'required|string|distinct|exists:members,id,deleted_at,NULL',
        ]);
        $count = DB::transaction(function () use ($data) {
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            $members = Member::whereKey($data['member_ids'])->lockForUpdate()->get();
            foreach ($members as $member) {
                $member->update(['active' => false]);
                $member->delete();
            }
            return $members->count();
        });
        return redirect()->route('admin', ['section' => 'members'])
            ->with('success', "Đã xóa {$count} thành viên. Lịch sử sinh nhật và kết quả quà được giữ lại.");
    }
    public function destroyMember(Member $member) {
        DB::transaction(function()use($member){
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            $member->update(['active'=>false]);
            $member->delete();
        });
        return redirect()->route('admin',['section'=>'members'])->with('success','Đã xóa thành viên khỏi danh sách. Lịch sử sinh nhật và kết quả quà được giữ lại.');
    }
    public function destroyWish(Wish $wish) {
        $wish->delete();
        return redirect()->route('admin',['section'=>'wishes'])->with('success','Đã xóa lời chúc.');
    }
    public function editWish(Request $request,Wish $wish) {
        $data=$request->validate(['sender'=>'required|string|max:100','message'=>'required|string|max:1000']);
        $status=app(\App\Services\WishModeration::class)->status($data['sender'],$data['message']);
        $wish->update($data+['status'=>$status==='pending'?'pending':$wish->status]);
        return redirect()->route('admin',['section'=>'wishes'])->with('success','Đã cập nhật lời chúc.');
    }
    public function archive() {
        $events=BirthdayEvent::with('person')->orderByDesc('date')->get();
        return view('archive',compact('events'));
    }
    public function import(Request $request, Birthdays $birthdays, \App\Services\MemberSpreadsheetImport $importer) {
        $field = $request->hasFile('file') ? 'file' : 'csv';
        $request->validate([$field => 'required|file|max:5120|extensions:xlsx,xls,csv']);
        $rows = $importer->read($request->file($field), $field);
        $created = DB::transaction(function () use ($rows, $birthdays) {
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            $created = 0;
            foreach ($rows as $row) {
                $identity = array_intersect_key($row, array_flip(['name', 'unit', 'day', 'month']));
                $member = Member::firstOrCreate($identity, $row + ['id' => Str::random(20), 'active' => true, 'card_color' => 'blue']);
                if ($member->wasRecentlyCreated) $created++;
            }
            $birthdays->sync();
            return $created;
        });
        $skipped = count($rows) - $created;
        return redirect()->route('admin', ['section' => 'members'])
            ->with('success', "Đã thêm {$created} thành viên, bỏ qua {$skipped} dòng trùng họ tên, đơn vị, ngày và tháng sinh.");
    }
}
