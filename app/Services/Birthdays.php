<?php
namespace App\Services;
use App\Models\BirthdayEvent;
use App\Models\Member;
use Illuminate\Support\Facades\DB;
class Birthdays {
    public function sync(): void {
        DB::transaction(function () {
            DB::table('settings')->where('name','password')->lockForUpdate()->first();
            $today=today();
            $members=Member::where('active',true)->where(function($q)use($today){
                $q->where(fn($q)=>$q->where('month',$today->month)->where('day',$today->day));
                if ($today->format('m-d')==='02-28'&&!$today->isLeapYear()) $q->orWhere(fn($q)=>$q->where('month',2)->where('day',29));
            })->get();
            foreach ($members as $member) BirthdayEvent::firstOrCreate(['id'=>$member->id.'-'.$today->year], [
                'member'=>$member->id,'name'=>$member->name,'unit'=>$member->unit,'date'=>$today->toDateString(),
                'greeting'=>'Chúc tuổi mới rực rỡ, bình an và ngập tràn những điều đẹp đẽ. Mong mọi ước mơ của bạn đều tìm được ngày nở hoa.',
            ]);
        });
    }
}
