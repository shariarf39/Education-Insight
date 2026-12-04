<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class NewsletterDigest extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $subjectLine, public Collection $posts, public Subscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.route('newsletter.unsubscribe', $this->subscriber->token).'>']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.digest');
    }
}
