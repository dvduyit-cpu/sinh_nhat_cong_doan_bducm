<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;

class BirthdayGiftCode extends Mailable
{
    public function __construct(public string $recipientName, public string $code) {}
    public function build(): static {
        return $this->subject('Mã bí mật quay quà sinh nhật')->view('emails.gift-code');
    }
}
