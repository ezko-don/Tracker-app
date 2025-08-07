<?php

namespace App\Services;

use App\Events\TicketStateChanged;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SlaEnforcementService
{
    public function __construct(
        private EmailService $emailService
    ) {}

    /**
     * Check and enforce SLA rules for all active tickets.
     */
    public function enforceAllSlaRules(): array
    {
        $results = [
            'escalated' => 0,
            'auto_closed' => 0,
            'warnings_sent' => 0,
            'errors' => [],
        ];

        $activeTickets = Ticket::whereIn('state', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER'])
            ->with(['customer', 'agent', 'mediaRequest', 'designRequest'])
            ->get();

        foreach ($activeTickets as $ticket) {
            try {
                // Check for first response SLA breach
                if ($this->shouldEscalateFirstResponse($ticket)) {
                    $this->escalateTicket($ticket, 'first_response_breach');
                    $results['escalated']++;
                }

                // Check for resolution SLA breach
                if ($this->shouldEscalateResolution($ticket)) {
                    $this->escalateTicket($ticket, 'resolution_breach');
                    $results['escalated']++;
                }

                // Check for auto-close (waiting customer too long)
                if ($this->shouldAutoClose($ticket)) {
                    $this->autoCloseTicket($ticket);
                    $results['auto_closed']++;
                }

                // Send SLA warning notifications
                if ($this->shouldSendSlaWarning($ticket)) {
                    $this->sendSlaWarning($ticket);
                    $results['warnings_sent']++;
                }

            } catch (\Exception $e) {
                $results['errors'][] = [
                    'ticket_id' => $ticket->id,
                    'error' => $e->getMessage(),
                ];
                
                Log::error('SLA enforcement error', [
                    'ticket_id' => $ticket->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        Log::info('SLA enforcement completed', $results);

        return $results;
    }

    /**
     * Check if ticket should be escalated due to first response SLA breach.
     */
    public function shouldEscalateFirstResponse(Ticket $ticket): bool
    {
        // Skip if already has first response
        if ($ticket->first_response_at) {
            return false;
        }

        // Skip if already escalated for first response
        if ($ticket->priority === 'URGENT') {
            return false;
        }

        $firstResponseSla = 4; // 4 hours default
        $hoursOpen = $ticket->created_at->diffInHours(now());

        return $hoursOpen > $firstResponseSla;
    }

    /**
     * Check if ticket should be escalated due to resolution SLA breach.
     */
    public function shouldEscalateResolution(Ticket $ticket): bool
    {
        // Skip if already resolved
        if ($ticket->resolved_at) {
            return false;
        }

        // Skip if already at highest priority
        if ($ticket->priority === 'URGENT') {
            return false;
        }

        $resolutionSla = $this->getTicketSlaHours($ticket);
        $hoursOpen = $ticket->created_at->diffInHours(now());

        return $hoursOpen > $resolutionSla;
    }

    /**
     * Check if ticket should be auto-closed.
     */
    public function shouldAutoClose(Ticket $ticket): bool
    {
        // Only auto-close tickets waiting for customer response
        if ($ticket->state !== 'WAITING_CUSTOMER') {
            return false;
        }

        // Check if waiting too long (48 hours default)
        $autoCloseHours = 48;
        $lastUpdate = $ticket->updated_at;

        return $lastUpdate->diffInHours(now()) > $autoCloseHours;
    }

    /**
     * Check if SLA warning should be sent.
     */
    public function shouldSendSlaWarning(Ticket $ticket): bool
    {
        $slaHours = $this->getTicketSlaHours($ticket);
        $hoursOpen = $ticket->created_at->diffInHours(now());
        $warningThreshold = $slaHours * 0.8; // 80% of SLA time

        // Send warning when 80% of SLA time has passed
        return $hoursOpen > $warningThreshold && $hoursOpen < $slaHours && !$ticket->resolved_at;
    }

    /**
     * Escalate a ticket by increasing priority and notifying agents.
     */
    public function escalateTicket(Ticket $ticket, string $reason): void
    {
        $oldPriority = $ticket->priority;
        $newPriority = $this->getNextPriorityLevel($ticket->priority);

        $ticket->update([
            'priority' => $newPriority,
        ]);

        // Log the escalation
        Log::info('Ticket escalated', [
            'ticket_id' => $ticket->id,
            'reason' => $reason,
            'old_priority' => $oldPriority,
            'new_priority' => $newPriority,
        ]);

        // Send escalation notification
        $this->emailService->sendEscalationNotification($ticket, $reason);

        // Auto-assign to senior agent if unassigned
        if (!$ticket->agent_id) {
            $seniorAgent = $this->findSeniorAgent();
            if ($seniorAgent) {
                $ticket->update(['agent_id' => $seniorAgent->id]);
                $this->emailService->sendAssignmentNotification($ticket, $seniorAgent);
            }
        }

        // Fire state changed event
        event(new TicketStateChanged($ticket, $ticket->state, $ticket->state));
    }

    /**
     * Auto-close a ticket that has been waiting for customer too long.
     */
    public function autoCloseTicket(Ticket $ticket): void
    {
        $oldState = $ticket->state;

        $ticket->update([
            'state' => 'CLOSED',
            'closed_at' => now(),
        ]);

        // Add internal note about auto-closure
        $ticket->threads()->create([
            'sender_email' => 'system@' . config('app.domain', 'localhost'),
            'body_text' => 'Ticket automatically closed due to no customer response for 48 hours.',
            'body_html' => '<p>Ticket automatically closed due to no customer response for 48 hours.</p>',
            'is_internal' => true,
            'headers' => json_encode(['Auto-Generated' => 'true']),
        ]);

        Log::info('Ticket auto-closed', [
            'ticket_id' => $ticket->id,
            'old_state' => $oldState,
        ]);

        // Send auto-close notification
        $this->emailService->sendAutoCloseNotification($ticket);

        // Fire state changed event
        event(new TicketStateChanged($ticket, $oldState, 'CLOSED'));
    }

    /**
     * Send SLA warning notification.
     */
    public function sendSlaWarning(Ticket $ticket): void
    {
        $slaHours = $this->getTicketSlaHours($ticket);
        $hoursOpen = $ticket->created_at->diffInHours(now());
        $hoursRemaining = $slaHours - $hoursOpen;

        Log::info('SLA warning sent', [
            'ticket_id' => $ticket->id,
            'sla_hours' => $slaHours,
            'hours_open' => $hoursOpen,
            'hours_remaining' => $hoursRemaining,
        ]);

        $this->emailService->sendSlaWarningNotification($ticket, $hoursRemaining);
    }

    /**
     * Get SLA hours for a ticket.
     */
    private function getTicketSlaHours(Ticket $ticket): int
    {
        if ($ticket->ticket_type === 'MEDIA' && $ticket->mediaRequest) {
            return $ticket->mediaRequest->getSlaHours();
        }

        if ($ticket->ticket_type === 'DESIGN' && $ticket->designRequest) {
            return $ticket->designRequest->getSlaHours();
        }

        // Default SLA based on priority
        return match ($ticket->priority) {
            'URGENT' => 4,
            'HIGH' => 8,
            'NORMAL' => 24,
            'LOW' => 48,
            default => 24,
        };
    }

    /**
     * Get the next priority level for escalation.
     */
    private function getNextPriorityLevel(string $currentPriority): string
    {
        return match ($currentPriority) {
            'LOW' => 'NORMAL',
            'NORMAL' => 'HIGH',
            'HIGH' => 'URGENT',
            'URGENT' => 'URGENT', // Already at highest level
            default => 'NORMAL',
        };
    }

    /**
     * Find a senior agent for escalated tickets.
     */
    private function findSeniorAgent(): ?User
    {
        // Find agent with least open tickets (simple load balancing)
        return User::where('role', 'AGENT')
            ->withCount(['assignedTickets' => function ($query) {
                $query->whereIn('state', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER']);
            }])
            ->orderBy('assigned_tickets_count')
            ->first();
    }

    /**
     * Get tickets approaching SLA breach.
     */
    public function getTicketsApproachingSla(): array
    {
        $activeTickets = Ticket::whereIn('state', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER'])
            ->with(['customer', 'agent', 'mediaRequest', 'designRequest'])
            ->get();

        $approachingSla = [];

        foreach ($activeTickets as $ticket) {
            $slaHours = $this->getTicketSlaHours($ticket);
            $hoursOpen = $ticket->created_at->diffInHours(now());
            $percentageUsed = ($hoursOpen / $slaHours) * 100;

            if ($percentageUsed >= 80 && $percentageUsed < 100) {
                $approachingSla[] = [
                    'ticket' => $ticket,
                    'sla_hours' => $slaHours,
                    'hours_open' => $hoursOpen,
                    'hours_remaining' => $slaHours - $hoursOpen,
                    'percentage_used' => $percentageUsed,
                ];
            }
        }

        return $approachingSla;
    }

    /**
     * Get tickets that have breached SLA.
     */
    public function getSlaBreach(): array
    {
        $activeTickets = Ticket::whereIn('state', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER'])
            ->with(['customer', 'agent', 'mediaRequest', 'designRequest'])
            ->get();

        $breachedSla = [];

        foreach ($activeTickets as $ticket) {
            $slaHours = $this->getTicketSlaHours($ticket);
            $hoursOpen = $ticket->created_at->diffInHours(now());

            if ($hoursOpen > $slaHours) {
                $breachedSla[] = [
                    'ticket' => $ticket,
                    'sla_hours' => $slaHours,
                    'hours_open' => $hoursOpen,
                    'hours_breached' => $hoursOpen - $slaHours,
                    'breach_percentage' => (($hoursOpen - $slaHours) / $slaHours) * 100,
                ];
            }
        }

        return $breachedSla;
    }
}
