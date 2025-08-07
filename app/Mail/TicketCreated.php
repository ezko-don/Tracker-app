<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketCreated extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public string $recipient;

    /**
     * Create a new message instance.
     */
    public function __construct(Ticket $ticket, string $recipient = 'customer')
    {
        $this->ticket = $ticket;
        $this->recipient = $recipient;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = match ($this->ticket->ticket_type) {
            'MEDIA' => "[MEDIA {$this->ticket->getTicketNumber()}] New media request: {$this->ticket->subject}",
            'DESIGN' => "[DESIGN {$this->ticket->getTicketNumber()}] New design request: {$this->ticket->subject}",
            default => "[{$this->ticket->getTicketNumber()}] New ticket: {$this->ticket->subject}",
        };

        return new Envelope(
            subject: $subject,
            replyTo: ["ticket-{$this->ticket->id}@" . config('app.domain', 'localhost')],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $template = match ($this->ticket->ticket_type) {
            'MEDIA' => 'emails.tickets.media-created',
            'DESIGN' => 'emails.tickets.design-created',
            default => 'emails.tickets.created',
        };

        return new Content(
            view: $template,
            with: [
                'ticket' => $this->ticket,
                'recipient' => $this->recipient,
                'ticketUrl' => route('tickets.show', $this->ticket),
                'isCustomer' => $this->recipient === 'customer',
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
