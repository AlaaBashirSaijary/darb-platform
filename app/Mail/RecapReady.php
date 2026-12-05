<?php

namespace App\Mail;

use App\Models\Training;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/** Sent by the trainer once: the session recap (summary, Q&A, materials) is ready. */
class RecapReady extends Mailable
{
    public function __construct(public Training $training, public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('ملخص جلسة «:t» جاهز', ['t' => $this->training->title]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.recap', with: [
            'excerpt' => $this->training->summary ? Str::limit(trim($this->training->summary), 500) : null,
            'qaCount' => $this->training->qa()->whereNotNull('answer')->where('answer', '!=', '')->count(),
            'resourceCount' => $this->training->resources()->count(),
            'url' => route('trainings.show', $this->training).'#materials',
        ]);
    }
}
