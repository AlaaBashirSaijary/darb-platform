<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** Tells a member they have a new private message. Deliberately carries no message text. */
class NewMessageNotice extends Mailable
{
    public function __construct(public User $recipient, public User $sender) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('رسالة جديدة من :name', ['name' => $this->sender->name]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-message', with: [
            'openUrl' => route('messages.show', $this->sender),
            'unsubscribeUrl' => URL::signedRoute('messages.unsubscribe', ['user' => $this->recipient->id]),
        ]);
    }
}
