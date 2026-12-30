<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RunnerResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $resetUrl, public readonly int $expireMinutes = 60)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Reset your KFS Runners password'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.runner-reset-password',
        );
    }
}
