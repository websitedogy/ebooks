<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ProposalSubmissionReceipt extends Mailable
{
    public function __construct(
        public string $authorName,
        public string $bookTitle,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'RASA Ebooks Proposal Submission Receipt');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.proposal-receipt',
            with: [
                'authorName' => $this->authorName,
                'bookTitle' => $this->bookTitle,
            ],
        );
    }
}
