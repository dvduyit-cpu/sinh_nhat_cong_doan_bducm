<?php
namespace App\Services;
use App\Mail\BirthdayGiftReceipt;
use App\Models\BirthdayEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class GiftReceipt
{
    public function send(string $eventId): bool {
        return DB::transaction(function()use($eventId){
            $event=BirthdayEvent::whereKey($eventId)->lockForUpdate()->firstOrFail();
            $draw=DB::table('gift_draws')->where('event',$eventId)->first();
            if (!$draw?->prize) return false;
            $awards = DB::table('gift_awards')->where('event',$eventId)->orderBy('id')->get();
            if ($awards->isEmpty()) {
                DB::table('gift_awards')->insert(collect((array)$draw)->only(['event','email','prize','drawn_at','receipt_sent_at','receipt_attempted_at','receipt_failed'])->all());
                $awards = DB::table('gift_awards')->where('event',$eventId)->orderBy('id')->get();
            }
            $allSent = true;
            foreach ($awards as $award) {
                if ($award->receipt_sent_at) continue;
                if ($award->receipt_attempted_at && now()->diffInSeconds(\Carbon\Carbon::parse($award->receipt_attempted_at),true)<60) { $allSent=false; continue; }
                DB::table('gift_awards')->where('id',$award->id)->update(['receipt_attempted_at'=>now()]);
                $latest = $award->id === $awards->last()->id;
                if ($latest) DB::table('gift_draws')->where('event',$eventId)->update(['receipt_attempted_at'=>now()]);
                try {
                app(GmailSettings::class)->apply();
                if (!app()->environment('testing')&&!in_array(config('mail.default'),['smtp','ses','postmark','resend','mailgun','sendmail'])) throw new \RuntimeException('Email sender is not configured.');
                Mail::to($award->email)->send(new BirthdayGiftReceipt($event->name,$award->prize,\Carbon\Carbon::parse($award->drawn_at)->format('d/m/Y H:i')));
                DB::table('gift_awards')->where('id',$award->id)->update(['receipt_sent_at'=>now(),'receipt_failed'=>false]);
                if ($latest) DB::table('gift_draws')->where('event',$eventId)->update(['receipt_sent_at'=>now(),'receipt_failed'=>false]);
            } catch (\Throwable $exception) {
                report($exception);
                DB::table('gift_awards')->where('id',$award->id)->update(['receipt_failed'=>true]);
                if ($latest) DB::table('gift_draws')->where('event',$eventId)->update(['receipt_failed'=>true]);
                $allSent = false;
                }
            }
            return $allSent;
        });
    }
}
