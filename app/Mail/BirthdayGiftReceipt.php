<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;
class BirthdayGiftReceipt extends Mailable
{
    public function __construct(public string $recipientName, public string $prize, public string $drawnAt) {}
    public function build(): static {
        return $this->subject('Quà sinh nhật của bạn: '.$this->prize)->view('emails.gift-receipt');
    }
}
