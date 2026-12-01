<?php

namespace App\Mail\Maprevo;

use App\Models\Maprevo\Contact;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactReceived extends Mailable
{
    public function __construct(public Contact $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // "Reply" in the mailbox answers the visitor directly.
            replyTo: [new Address($this->contact->email, $this->contact->name)],
            subject: 'Nouveau message MAPREVO : '.str_replace(["\r", "\n"], ' ', $this->contact->name),
        );
    }

    public function content(): Content
    {
        $c = $this->contact;

        $lines = array_filter([
            'Nom : '.$c->name,
            'E-mail : '.$c->email,
            $c->phone ? 'Téléphone : '.$c->phone : null,
            $c->company ? 'Entreprise : '.$c->company : null,
            $c->source_url ? 'Page : '.$c->source_url : null,
            '',
            $c->message,
        ], fn ($line) => $line !== null);

        // Plain text only: nothing the visitor typed is ever rendered as HTML.
        return new Content(text: 'mail.revo-contact', with: ['body' => implode("\n", $lines)]);
    }
}
