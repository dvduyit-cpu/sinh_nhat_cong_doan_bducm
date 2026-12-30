<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class TestEmail extends Mailable
{
    public function build(): static
    {
        return $this->subject('Email thử từ Góc sinh nhật')->view('emails.test');
    }
}
