<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ResetSandiMail extends Mailable
{
    public function __construct(public string $nama, public string $tautan, public int $menit)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Atur ulang kata sandi SIMPASAR');
    }

    public function content(): Content
    {
        return new Content(view: 'auth::emails.reset-sandi');
    }
}
