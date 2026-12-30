<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RunnerVerifyEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $verificationUrl, public readonly string $runnerName = '')
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Verify your KFS Runners email address'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.runner-verify-email',
        );
    }
}
