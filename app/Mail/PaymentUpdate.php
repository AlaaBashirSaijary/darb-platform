<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells a trainee whether the trainer confirmed or rejected their payment. */
class PaymentUpdate extends Mailable
{
    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->registration->isConfirmed()
            ? __('تم تأكيد حجزك في :t', ['t' => $this->registration->training->title])
            : __('لم يُؤكَّد دفعك لتدريب :t', ['t' => $this->registration->training->title]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-update', with: ['url' => route('trainings.show', $this->registration->training)]);
    }
}
