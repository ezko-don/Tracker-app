<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketStateChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Ticket $ticket;
    public string $oldState;
    public string $newState;

    /**
     * Create a new message instance.
     */
    public function __construct(Ticket $ticket, string $oldState, string $newState)
    {
        $this->ticket = $ticket;
        $this->oldState = $oldState;
        $this->newState = $newState;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $stateLabel = match ($this->newState) {
            'IN_PROGRESS' => 'In Progress',
            'WAITING_CUSTOMER' => 'Waiting for Customer',
            'RESOLVED' => 'Resolved',
            'CLOSED' => 'Closed',
            default => $this->newState,
        };

        $subject = "[{$this->ticket->getTicketNumber()}] Status changed to {$stateLabel}: {$this->ticket->subject}";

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
        return new Content(
            view: 'emails.tickets.state-changed',
            with: [
                'ticket' => $this->ticket,
                'oldState' => $this->oldState,
                'newState' => $this->newState,
                'ticketUrl' => route('tickets.show', $this->ticket),
                'stateLabel' => $this->getStateLabel($this->newState),
                'oldStateLabel' => $this->getStateLabel($this->oldState),
            ],
        );
    }

    /**
     * Get human-readable state label.
     */
    private function getStateLabel(string $state): string
    {
        return match ($state) {
            'OPEN' => 'Open',
            'IN_PROGRESS' => 'In Progress',
            'WAITING_CUSTOMER' => 'Waiting for Customer',
            'RESOLVED' => 'Resolved',
            'CLOSED' => 'Closed',
            default => $state,
        };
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
