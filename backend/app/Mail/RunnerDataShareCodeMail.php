<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RunnerDataShareCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $code, public readonly int $lifetimeMinutes = 10)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Confirm sharing your KFS Runners details'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.runner-data-share-code',
        );
    }
}
