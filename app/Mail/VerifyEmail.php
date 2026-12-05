<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** Proves the user owns the address; required before an account can hold admin rights. */
class VerifyEmail extends Mailable
{
    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('أكّد بريدك الإلكتروني في درب'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verify', with: [
            'url' => URL::temporarySignedRoute('verification.verify', now()->addDays(2), ['id' => $this->user->id, 'hash' => sha1((string) $this->user->email)]),
        ]);
    }
}
