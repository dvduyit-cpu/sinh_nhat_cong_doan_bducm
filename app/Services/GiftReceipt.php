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
            if ($draw->receipt_sent_at) return true;
            if ($draw->receipt_attempted_at && now()->diffInSeconds(\Carbon\Carbon::parse($draw->receipt_attempted_at),true)<60) return false;
            DB::table('gift_draws')->where('event',$eventId)->update(['receipt_attempted_at'=>now()]);
            try {
                app(GmailSettings::class)->apply();
                if (!app()->environment('testing')&&!in_array(config('mail.default'),['smtp','ses','postmark','resend','mailgun','sendmail'])) throw new \RuntimeException('Email sender is not configured.');
                Mail::to($draw->email)->send(new BirthdayGiftReceipt($event->name,$draw->prize,\Carbon\Carbon::parse($draw->drawn_at)->format('d/m/Y H:i')));
                DB::table('gift_draws')->where('event',$eventId)->update(['receipt_sent_at'=>now(),'receipt_failed'=>false]);
                return true;
            } catch (\Throwable $exception) {
                report($exception);
                DB::table('gift_draws')->where('event',$eventId)->update(['receipt_failed'=>true]);
                return false;
            }
        });
    }
}
