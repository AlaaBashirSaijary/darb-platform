<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetLink extends Mailable
{
    public function __construct(public User $user, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('إعادة تعيين كلمة المرور في درب'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-reset', with: [
            'url' => route('password.reset', ['token' => $this->token, 'email' => $this->user->email]),
        ]);
    }
}
