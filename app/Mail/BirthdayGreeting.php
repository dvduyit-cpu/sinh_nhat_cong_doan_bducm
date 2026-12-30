<?php

namespace App\Mail;

use App\Models\BirthdayEvent;
use Illuminate\Mail\Mailable;

class BirthdayGreeting extends Mailable
{
    public function __construct(public BirthdayEvent $event) {}

    public function build(): static
    {
        return $this->subject('Chúc mừng sinh nhật '.$this->event->name)
            ->view('emails.birthday-greeting');
    }
}
