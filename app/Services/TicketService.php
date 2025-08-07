<?php

namespace App\Services;

use App\Events\TicketCreated;
use App\Events\TicketRevised;
use App\Models\Ticket;
use App\Models\TicketRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketService
{
    public function createTicket(array $data, User $customer): Ticket
    {
        return DB::transaction(function () use ($data, $customer) {
            $ticket = Ticket::create([
                'uuid' => (string) Str::uuid(),
                'subject' => $data['subject'],
                'body' => $data['body'],
                'state' => 'OPEN',
                'priority' => $data['priority'] ?? 'NORMAL',
                'ticket_type' => $data['ticket_type'] ?? 'GENERAL',
                'category' => $data['category'] ?? null,
                'customer_id' => $customer->id,
                'revision_count' => 0,
            ]);

            // Create type-specific request data
            if ($ticket->ticket_type === 'MEDIA' && isset($data['media_data'])) {
                $ticket->mediaRequest()->create($data['media_data']);
            } elseif ($ticket->ticket_type === 'DESIGN' && isset($data['design_data'])) {
                $ticket->designRequest()->create($data['design_data']);
            }

            // Handle file attachments
            if (isset($data['attachments']) && is_array($data['attachments'])) {
                $this->attachFiles($ticket, $data['attachments']);
            }

            // Auto-assign to appropriate team
            $this->autoAssignTicket($ticket);

            // Dispatch events
            event(new TicketCreated($ticket));

            return $ticket;
        });
    }

    public function reviseTicket(Ticket $ticket, array $data, User $customer): Ticket
    {
        if (!$ticket->canBeRevised()) {
            throw new \Exception('Ticket cannot be revised. Maximum revisions reached or ticket is not in a revisable state.');
        }

        if ($ticket->customer_id !== $customer->id) {
            throw new \Exception('You can only revise your own tickets.');
        }

        return DB::transaction(function () use ($ticket, $data, $customer) {
            // Store current state as revision
            TicketRevision::create([
                'ticket_id' => $ticket->id,
                'subject' => $ticket->subject,
                'body' => $ticket->body,
                'meta' => [
                    'changed_fields' => array_keys($data),
                    'revision_number' => $ticket->revision_count + 1,
                    'revised_by' => $customer->id,
                ],
            ]);

            // Update ticket
            $ticket->update([
                'subject' => $data['subject'] ?? $ticket->subject,
                'body' => $data['body'] ?? $ticket->body,
                'priority' => $data['priority'] ?? $ticket->priority,
                'category' => $data['category'] ?? $ticket->category,
            ]);

            // Increment revision count
            $ticket->incrementRevisionCount();

            // Update type-specific data
            if ($ticket->ticket_type === 'MEDIA' && isset($data['media_data'])) {
                $ticket->mediaRequest()->update($data['media_data']);
            } elseif ($ticket->ticket_type === 'DESIGN' && isset($data['design_data'])) {
                $ticket->designRequest()->update($data['design_data']);
            }

            // Change state to waiting for customer response
            $ticket->changeState('WAITING_CUSTOMER');

            // Handle new attachments
            if (isset($data['attachments']) && is_array($data['attachments'])) {
                $this->attachFiles($ticket, $data['attachments']);
            }

            // Dispatch events
            event(new TicketRevised($ticket));

            return $ticket;
        });
    }

    public function assignTicket(Ticket $ticket, User $agent): Ticket
    {
        $ticket->update(['agent_id' => $agent->id]);
        
        if ($ticket->state === 'OPEN') {
            $ticket->changeState('IN_PROGRESS');
        }

        return $ticket;
    }

    public function closeTicket(Ticket $ticket, string $reason = null): Ticket
    {
        $ticket->changeState('CLOSED');
        
        // Add internal note about closure
        $ticket->threads()->create([
            'sender_email' => 'system@' . config('app.domain', 'localhost'),
            'body_text' => 'Ticket closed' . ($reason ? ': ' . $reason : ''),
            'body_html' => '<p>Ticket closed' . ($reason ? ': ' . $reason : '') . '</p>',
            'is_internal' => true,
        ]);

        return $ticket;
    }

    private function attachFiles(Ticket $ticket, array $files): void
    {
        foreach ($files as $file) {
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                app(AttachmentService::class)->store($file, $ticket);
            }
        }
    }

    private function autoAssignTicket(Ticket $ticket): void
    {
        $agents = match ($ticket->ticket_type) {
            'MEDIA' => User::agents()->where('name', 'LIKE', '%media%')->get(),
            'DESIGN' => User::agents()->where('name', 'LIKE', '%design%')->get(),
            default => User::agents()->get(),
        };

        if ($agents->isNotEmpty()) {
            // Simple round-robin assignment - could be enhanced with workload balancing
            $agent = $agents->random();
            $this->assignTicket($ticket, $agent);
        }
    }

    public function getTicketMetrics(): array
    {
        return [
            'total_tickets' => Ticket::count(),
            'open_tickets' => Ticket::byState('OPEN')->count(),
            'in_progress_tickets' => Ticket::byState('IN_PROGRESS')->count(),
            'overdue_tickets' => Ticket::overdue()->count(),
            'avg_resolution_time' => $this->getAverageResolutionTime(),
            'revision_histogram' => $this->getRevisionHistogram(),
        ];
    }

    private function getAverageResolutionTime(): float
    {
        $resolvedTickets = Ticket::whereNotNull('resolved_at')->get();
        
        if ($resolvedTickets->isEmpty()) {
            return 0;
        }

        $totalHours = $resolvedTickets->sum(function ($ticket) {
            return $ticket->created_at->diffInHours($ticket->resolved_at);
        });

        return round($totalHours / $resolvedTickets->count(), 2);
    }

    private function getRevisionHistogram(): array
    {
        return Ticket::selectRaw('revision_count, COUNT(*) as count')
            ->groupBy('revision_count')
            ->orderBy('revision_count')
            ->pluck('count', 'revision_count')
            ->toArray();
    }
}
