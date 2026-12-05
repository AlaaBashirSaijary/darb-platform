<?php

namespace App\Mail;

use App\Models\Registration;
use App\Models\TrackEnrollment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells a trainee whether the trainer confirmed or rejected their payment. */
class PaymentUpdate extends Mailable
{
    public function __construct(public Registration|TrackEnrollment $registration) {}

    public function title(): string
    {
        return $this->registration instanceof TrackEnrollment ? $this->registration->track->title : $this->registration->training->title;
    }

    public function url(): string
    {
        return $this->registration instanceof TrackEnrollment ? route('tracks.show', $this->registration->track) : route('trainings.show', $this->registration->training);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->registration->isConfirmed()
            ? __('تم تأكيد حجزك في :t', ['t' => $this->title()])
            : __('لم يُؤكَّد دفعك لتدريب :t', ['t' => $this->title()]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-update', with: ['url' => $this->url(), 'title' => $this->title()]);
    }
}
