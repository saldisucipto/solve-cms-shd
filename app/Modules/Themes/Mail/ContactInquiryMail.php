<?php

namespace App\Modules\Themes\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Konsultasi baru dari '.$this->inquiry['full_name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'themes::mail.contact-inquiry',
            with: ['inquiry' => $this->inquiry],
        );
    }
}
