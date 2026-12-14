<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactInquiryNotice extends Mailable
{
    public function __construct(public array $inquiry) {}

    public function envelope(): Envelope
    {
        $subject = preg_replace('/[\r\n]+/', ' ', $this->inquiry['subject']);

        return new Envelope(subject: "RASA Ebooks Contact: {$subject}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-inquiry',
            with: ['inquiry' => $this->inquiry],
        );
    }
}
