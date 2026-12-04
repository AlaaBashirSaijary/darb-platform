<?php

namespace App\Mail;

use App\Models\Training;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TrainingReminder extends Mailable
{
    public function __construct(public Training $training, public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('يبدأ قريباً: ').$this->training->title);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reminder');
    }
}
