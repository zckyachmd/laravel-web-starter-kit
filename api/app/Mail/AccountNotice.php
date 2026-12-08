<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AccountNotice extends Mailable
{
    public function __construct(
        private readonly string $subjectLine,
        private readonly string $heading,
        private readonly string $messageText,
        private readonly ?string $actionLabel = null,
        private readonly ?string $actionUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.account-notice',
            with: [
                'heading' => $this->heading,
                'messageText' => $this->messageText,
                'actionLabel' => $this->actionLabel,
                'actionUrl' => $this->actionUrl,
            ],
        );
    }
}
