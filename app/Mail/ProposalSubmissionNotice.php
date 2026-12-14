<?php

namespace App\Mail;

use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ProposalSubmissionNotice extends Mailable
{
    public function __construct(
        public array $proposal,
        private UploadedFile $proposalFile,
    ) {}

    public function envelope(): Envelope
    {
        $title = preg_replace('/[\r\n]+/', ' ', $this->proposal['book_title']);

        return new Envelope(subject: "New Book Proposal: {$title}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.proposal-submission',
            with: ['proposal' => $this->proposal],
        );
    }

    public function attachments(): array
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($this->proposalFile->getClientOriginalName()));

        return [
            Attachment::fromPath($this->proposalFile->getPathname())
                ->as($filename ?: 'book-proposal')
                ->withMime($this->proposalFile->getMimeType() ?: 'application/octet-stream'),
        ];
    }
}
