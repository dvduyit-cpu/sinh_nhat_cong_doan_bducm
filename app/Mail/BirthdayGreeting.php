<?php

namespace App\Mail;

use App\Models\BirthdayEvent;
use App\Services\BirthdayMailSettings;
use Illuminate\Mail\Mailable;

class BirthdayGreeting extends Mailable
{
    public function __construct(public BirthdayEvent $event, public bool $isTest = false, public ?string $code = null, public ?string $codeExpiresAt = null) {}

    public function build(): static
    {
        $settings = BirthdayMailSettings::get();
        $values = ['name' => $this->event->name, 'date' => \Carbon\Carbon::parse($this->event->date)->format('d/m/Y')];
        return $this->subject(($this->isTest ? '[Gửi thử] ' : '').BirthdayMailSettings::text($settings['greeting_subject'], $values))
            ->view('emails.birthday-greeting', [
                'settings' => $settings,
                'heading' => BirthdayMailSettings::text($settings['greeting_title'], $values),
                'messageBody' => BirthdayMailSettings::text($settings['greeting_body'], $values),
            ]);
    }
}
