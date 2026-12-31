<?php

namespace App\Mail;

use App\Models\Member;
use App\Services\BirthdayMailSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

class BirthdayNotice extends Mailable
{
    public function __construct(public Member $recipient, public Collection $events, public bool $isTest = false) {}

    public function build(): static
    {
        $settings = BirthdayMailSettings::get();
        $values = ['name' => $this->recipient->name, 'date' => today()->format('d/m/Y'),
            'birthdays' => $this->events->pluck('name')->implode(', ')];
        return $this->subject(($this->isTest ? '[Gửi thử] ' : '').BirthdayMailSettings::text($settings['notice_subject'], $values))
            ->view('emails.birthday-notice', [
                'settings' => $settings,
                'heading' => BirthdayMailSettings::text($settings['notice_title'], $values),
                'messageBody' => BirthdayMailSettings::text($settings['notice_body'], $values),
            ]);
    }
}
