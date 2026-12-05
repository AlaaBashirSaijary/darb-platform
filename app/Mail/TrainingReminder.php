<?php

namespace App\Mail;

use App\Models\Training;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TrainingReminder extends Mailable
{
    public function __construct(public Training $training, public User $user, public string $kind = 'hour', public array $streak = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->kind === 'day' ? __('غداً: ') : __('يبدأ قريباً: ')).$this->training->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reminder');
    }
}
