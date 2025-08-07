<?php

namespace App\Services;

use App\Mail\TicketCreated;
use App\Mail\TicketRevised;
use App\Mail\TicketStateChanged;
use App\Models\Ticket;
use App\Models\TicketThread;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EmailService
{
    /**
     * Send ticket created notification.
     */
    public function sendTicketCreatedNotification(Ticket $ticket): void
    {
        // Send to customer
        Mail::to($ticket->customer->email)
            ->send(new TicketCreated($ticket, 'customer'));

        // Send to admin/agents
        $agents = \App\Models\User::agents()->get();
        foreach ($agents as $agent) {
            Mail::to($agent->email)
                ->send(new TicketCreated($ticket, 'agent'));
        }

        // Log email sent
        $this->logEmailSent($ticket, 'ticket_created');
    }

    /**
     * Send ticket revised notification.
     */
    public function sendTicketRevisedNotification(Ticket $ticket): void
    {
        // Notify assigned agent
        if ($ticket->agent) {
            Mail::to($ticket->agent->email)
                ->send(new TicketRevised($ticket));
        }

        // Notify admins
        $admins = \App\Models\User::admins()->get();
        foreach ($admins as $admin) {
            Mail::to($admin->email)
                ->send(new TicketRevised($ticket));
        }

        $this->logEmailSent($ticket, 'ticket_revised');
    }

    /**
     * Send ticket state changed notification.
     */
    public function sendTicketStateChangedNotification(Ticket $ticket, string $oldState, string $newState): void
    {
        // Always notify customer
        Mail::to($ticket->customer->email)
            ->send(new TicketStateChanged($ticket, $oldState, $newState));

        // Notify agent if assigned
        if ($ticket->agent && $ticket->agent->email !== $ticket->customer->email) {
            Mail::to($ticket->agent->email)
                ->send(new TicketStateChanged($ticket, $oldState, $newState));
        }

        $this->logEmailSent($ticket, 'state_changed', [
            'old_state' => $oldState,
            'new_state' => $newState,
        ]);
    }

    /**
     * Parse incoming email and create thread or ticket.
     */
    public function parseIncomingEmail(array $emailData): ?Ticket
    {
        $subject = $emailData['subject'] ?? '';
        $body = $emailData['body'] ?? '';
        $senderEmail = $emailData['from'] ?? '';
        $headers = $emailData['headers'] ?? [];

        // Extract ticket ID from subject or headers
        $ticketId = $this->extractTicketId($subject, $headers);

        if ($ticketId) {
            // Append to existing ticket thread
            return $this->appendToTicketThread($ticketId, $senderEmail, $body, $headers);
        } else {
            // Create new ticket from email
            return $this->createTicketFromEmail($senderEmail, $subject, $body, $headers);
        }
    }

    /**
     * Extract ticket ID from email subject or headers.
     */
    private function extractTicketId(string $subject, array $headers): ?int
    {
        // Look for #TID-12345 pattern in subject
        if (preg_match('/\#TID-(\d+)/', $subject, $matches)) {
            return (int) $matches[1];
        }

        // Look for In-Reply-To header
        if (isset($headers['In-Reply-To'])) {
            if (preg_match('/ticket-(\d+)@/', $headers['In-Reply-To'], $matches)) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    /**
     * Append email to existing ticket thread.
     */
    private function appendToTicketThread(int $ticketId, string $senderEmail, string $body, array $headers): ?Ticket
    {
        $ticket = Ticket::find($ticketId);
        if (!$ticket) {
            return null;
        }

        // Parse email commands
        $commands = $this->parseEmailCommands($body);
        $cleanBody = $this->removeEmailCommands($body);

        // Create thread entry
        $thread = $ticket->threads()->create([
            'sender_email' => $senderEmail,
            'body_text' => $cleanBody,
            'body_html' => nl2br(e($cleanBody)),
            'is_internal' => false,
            'headers' => $headers,
        ]);

        // Process commands (only for agents/admins)
        $sender = \App\Models\User::where('email', $senderEmail)->first();
        if ($sender && $sender->canManageTickets()) {
            $this->processEmailCommands($ticket, $commands);
        }

        return $ticket;
    }

    /**
     * Create new ticket from email.
     */
    private function createTicketFromEmail(string $senderEmail, string $subject, string $body, array $headers): ?Ticket
    {
        $customer = \App\Models\User::where('email', $senderEmail)->first();
        
        if (!$customer) {
            // Create new customer user
            $customer = \App\Models\User::create([
                'name' => $this->extractNameFromEmail($senderEmail),
                'email' => $senderEmail,
                'password' => bcrypt(Str::random(32)),
                'role' => 'CUSTOMER',
            ]);
        }

        $ticket = app(TicketService::class)->createTicket([
            'subject' => $subject,
            'body' => $body,
            'ticket_type' => 'GENERAL',
            'priority' => 'NORMAL',
        ], $customer);

        // Send auto-responder
        $this->sendAutoResponder($ticket);

        return $ticket;
    }

    /**
     * Parse email commands from body.
     */
    private function parseEmailCommands(string $body): array
    {
        $commands = [];
        
        if (preg_match_all('/!(priority|close|assign)\s+(.+)/i', $body, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $commands[$match[1]] = trim($match[2]);
            }
        }

        return $commands;
    }

    /**
     * Remove email commands from body.
     */
    private function removeEmailCommands(string $body): string
    {
        return preg_replace('/!(priority|close|assign)\s+.+/i', '', $body);
    }

    /**
     * Process email commands.
     */
    private function processEmailCommands(Ticket $ticket, array $commands): void
    {
        foreach ($commands as $command => $value) {
            switch (strtolower($command)) {
                case 'priority':
                    if (in_array(strtoupper($value), ['LOW', 'NORMAL', 'HIGH', 'URGENT'])) {
                        $ticket->update(['priority' => strtoupper($value)]);
                    }
                    break;
                
                case 'close':
                    $ticket->changeState('CLOSED');
                    break;
                
                case 'assign':
                    $agent = \App\Models\User::where('email', $value)->first();
                    if ($agent && $agent->canManageTickets()) {
                        app(TicketService::class)->assignTicket($ticket, $agent);
                    }
                    break;
            }
        }
    }

    /**
     * Send auto-responder for new tickets.
     */
    private function sendAutoResponder(Ticket $ticket): void
    {
        $message = "Ticket {$ticket->getTicketNumber()} accepted. Reply above this line to add to the conversation.";
        
        Mail::raw($message, function ($mail) use ($ticket) {
            $mail->to($ticket->customer->email)
                 ->subject("Re: {$ticket->subject} [{$ticket->getTicketNumber()}]")
                 ->from(config('mail.from.address'), config('mail.from.name'))
                 ->replyTo("ticket-{$ticket->id}@" . config('app.domain', 'localhost'));
        });
    }

    /**
     * Extract name from email address.
     */
    private function extractNameFromEmail(string $email): string
    {
        $localPart = explode('@', $email)[0];
        return ucwords(str_replace(['.', '_', '-'], ' ', $localPart));
    }

    /**
     * Log email sent for tracking.
     */
    private function logEmailSent(Ticket $ticket, string $type, array $meta = []): void
    {
        // In a real implementation, you might want to create an emails_log table
        // For now, we'll just log to Laravel's log
        \Log::info("Email sent for ticket {$ticket->id}", [
            'ticket_id' => $ticket->id,
            'type' => $type,
            'meta' => $meta,
        ]);
    }
}
