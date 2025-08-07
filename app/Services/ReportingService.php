<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    /**
     * Get resolution time metrics.
     */
    public function getResolutionTimeMetrics(array $filters = []): array
    {
        $query = Ticket::whereNotNull('resolved_at');

        // Apply filters
        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        if (isset($filters['ticket_type'])) {
            $query->where('ticket_type', $filters['ticket_type']);
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        $tickets = $query->get();

        $resolutionTimes = $tickets->map(function ($ticket) {
            return $ticket->created_at->diffInHours($ticket->resolved_at);
        });

        return [
            'total_resolved' => $tickets->count(),
            'average_hours' => $resolutionTimes->avg(),
            'median_hours' => $resolutionTimes->median(),
            'min_hours' => $resolutionTimes->min(),
            'max_hours' => $resolutionTimes->max(),
            'percentiles' => [
                '25th' => $resolutionTimes->percentile(25),
                '75th' => $resolutionTimes->percentile(75),
                '90th' => $resolutionTimes->percentile(90),
                '95th' => $resolutionTimes->percentile(95),
            ],
            'by_priority' => $this->getResolutionTimeByPriority($filters),
            'by_type' => $this->getResolutionTimeByType($filters),
        ];
    }

    /**
     * Get SLA breach metrics.
     */
    public function getSlaBreachMetrics(array $filters = []): array
    {
        $query = Ticket::query();

        // Apply filters
        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        $tickets = $query->with(['mediaRequest', 'designRequest'])->get();

        $slaBreaches = [];
        $firstResponseBreaches = 0;
        $resolutionBreaches = 0;

        foreach ($tickets as $ticket) {
            $slaHours = $this->getTicketSlaHours($ticket);
            $firstResponseSla = 4; // Default first response SLA

            // Check first response SLA
            if ($ticket->first_response_at) {
                $firstResponseTime = $ticket->created_at->diffInHours($ticket->first_response_at);
                if ($firstResponseTime > $firstResponseSla) {
                    $firstResponseBreaches++;
                    $slaBreaches[] = [
                        'ticket_id' => $ticket->id,
                        'type' => 'first_response',
                        'sla_hours' => $firstResponseSla,
                        'actual_hours' => $firstResponseTime,
                        'breach_hours' => $firstResponseTime - $firstResponseSla,
                    ];
                }
            } elseif ($ticket->created_at->diffInHours(now()) > $firstResponseSla && $ticket->state !== 'CLOSED') {
                $firstResponseBreaches++;
                $slaBreaches[] = [
                    'ticket_id' => $ticket->id,
                    'type' => 'first_response',
                    'sla_hours' => $firstResponseSla,
                    'actual_hours' => $ticket->created_at->diffInHours(now()),
                    'breach_hours' => $ticket->created_at->diffInHours(now()) - $firstResponseSla,
                ];
            }

            // Check resolution SLA
            if ($ticket->resolved_at) {
                $resolutionTime = $ticket->created_at->diffInHours($ticket->resolved_at);
                if ($resolutionTime > $slaHours) {
                    $resolutionBreaches++;
                    $slaBreaches[] = [
                        'ticket_id' => $ticket->id,
                        'type' => 'resolution',
                        'sla_hours' => $slaHours,
                        'actual_hours' => $resolutionTime,
                        'breach_hours' => $resolutionTime - $slaHours,
                    ];
                }
            } elseif ($ticket->created_at->diffInHours(now()) > $slaHours && $ticket->state !== 'CLOSED') {
                $resolutionBreaches++;
                $slaBreaches[] = [
                    'ticket_id' => $ticket->id,
                    'type' => 'resolution',
                    'sla_hours' => $slaHours,
                    'actual_hours' => $ticket->created_at->diffInHours(now()),
                    'breach_hours' => $ticket->created_at->diffInHours(now()) - $slaHours,
                ];
            }
        }

        return [
            'total_tickets' => $tickets->count(),
            'first_response_breaches' => $firstResponseBreaches,
            'resolution_breaches' => $resolutionBreaches,
            'total_breaches' => count($slaBreaches),
            'breach_rate' => $tickets->count() > 0 ? (count($slaBreaches) / $tickets->count()) * 100 : 0,
            'breaches' => $slaBreaches,
        ];
    }

    /**
     * Get revision histogram.
     */
    public function getRevisionHistogram(array $filters = []): array
    {
        $query = Ticket::query();

        // Apply filters
        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        if (isset($filters['ticket_type'])) {
            $query->where('ticket_type', $filters['ticket_type']);
        }

        $revisionCounts = $query->selectRaw('revision_count, COUNT(*) as count')
            ->groupBy('revision_count')
            ->orderBy('revision_count')
            ->pluck('count', 'revision_count')
            ->toArray();

        // Ensure we have data for 0-3 revisions
        $histogram = [];
        for ($i = 0; $i <= 3; $i++) {
            $histogram[$i] = $revisionCounts[$i] ?? 0;
        }

        $totalTickets = array_sum($histogram);

        return [
            'histogram' => $histogram,
            'total_tickets' => $totalTickets,
            'percentages' => $totalTickets > 0 ? array_map(fn($count) => ($count / $totalTickets) * 100, $histogram) : [],
            'average_revisions' => $totalTickets > 0 ? array_sum(array_map(fn($revisions, $count) => $revisions * $count, array_keys($histogram), $histogram)) / $totalTickets : 0,
        ];
    }

    /**
     * Get agent workload metrics.
     */
    public function getAgentWorkloadMetrics(): array
    {
        $agents = User::where('role', 'AGENT')->get();
        $workload = [];

        foreach ($agents as $agent) {
            $openTickets = Ticket::where('agent_id', $agent->id)
                ->whereIn('state', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER'])
                ->count();

            $resolvedThisMonth = Ticket::where('agent_id', $agent->id)
                ->where('resolved_at', '>=', now()->startOfMonth())
                ->count();

            $avgResolutionTime = Ticket::where('agent_id', $agent->id)
                ->whereNotNull('resolved_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                ->value('avg_hours');

            $workload[] = [
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'agent_email' => $agent->email,
                'open_tickets' => $openTickets,
                'resolved_this_month' => $resolvedThisMonth,
                'avg_resolution_hours' => round($avgResolutionTime ?? 0, 2),
            ];
        }

        return [
            'agents' => $workload,
            'total_agents' => count($workload),
            'total_open_tickets' => array_sum(array_column($workload, 'open_tickets')),
            'avg_tickets_per_agent' => count($workload) > 0 ? array_sum(array_column($workload, 'open_tickets')) / count($workload) : 0,
        ];
    }

    /**
     * Get dashboard metrics summary.
     */
    public function getDashboardMetrics(): array
    {
        $today = now()->startOfDay();
        $thisWeek = now()->startOfWeek();
        $thisMonth = now()->startOfMonth();

        return [
            'tickets' => [
                'total' => Ticket::count(),
                'open' => Ticket::where('state', 'OPEN')->count(),
                'in_progress' => Ticket::where('state', 'IN_PROGRESS')->count(),
                'waiting_customer' => Ticket::where('state', 'WAITING_CUSTOMER')->count(),
                'resolved' => Ticket::where('state', 'RESOLVED')->count(),
                'closed' => Ticket::where('state', 'CLOSED')->count(),
                'created_today' => Ticket::where('created_at', '>=', $today)->count(),
                'created_this_week' => Ticket::where('created_at', '>=', $thisWeek)->count(),
                'created_this_month' => Ticket::where('created_at', '>=', $thisMonth)->count(),
            ],
            'by_type' => [
                'general' => Ticket::where('ticket_type', 'GENERAL')->count(),
                'media' => Ticket::where('ticket_type', 'MEDIA')->count(),
                'design' => Ticket::where('ticket_type', 'DESIGN')->count(),
            ],
            'by_priority' => [
                'low' => Ticket::where('priority', 'LOW')->count(),
                'normal' => Ticket::where('priority', 'NORMAL')->count(),
                'high' => Ticket::where('priority', 'HIGH')->count(),
                'urgent' => Ticket::where('priority', 'URGENT')->count(),
            ],
            'sla_status' => $this->getSlaStatusSummary(),
            'recent_activity' => $this->getRecentActivity(),
        ];
    }

    /**
     * Get resolution time by priority.
     */
    private function getResolutionTimeByPriority(array $filters): array
    {
        $priorities = ['LOW', 'NORMAL', 'HIGH', 'URGENT'];
        $result = [];

        foreach ($priorities as $priority) {
            $tickets = Ticket::whereNotNull('resolved_at')
                ->where('priority', $priority);

            if (isset($filters['start_date'])) {
                $tickets->where('created_at', '>=', $filters['start_date']);
            }

            if (isset($filters['end_date'])) {
                $tickets->where('created_at', '<=', $filters['end_date']);
            }

            $resolutionTimes = $tickets->get()->map(function ($ticket) {
                return $ticket->created_at->diffInHours($ticket->resolved_at);
            });

            $result[$priority] = [
                'count' => $resolutionTimes->count(),
                'average_hours' => $resolutionTimes->avg(),
                'median_hours' => $resolutionTimes->median(),
            ];
        }

        return $result;
    }

    /**
     * Get resolution time by ticket type.
     */
    private function getResolutionTimeByType(array $filters): array
    {
        $types = ['GENERAL', 'MEDIA', 'DESIGN'];
        $result = [];

        foreach ($types as $type) {
            $tickets = Ticket::whereNotNull('resolved_at')
                ->where('ticket_type', $type);

            if (isset($filters['start_date'])) {
                $tickets->where('created_at', '>=', $filters['start_date']);
            }

            if (isset($filters['end_date'])) {
                $tickets->where('created_at', '<=', $filters['end_date']);
            }

            $resolutionTimes = $tickets->get()->map(function ($ticket) {
                return $ticket->created_at->diffInHours($ticket->resolved_at);
            });

            $result[$type] = [
                'count' => $resolutionTimes->count(),
                'average_hours' => $resolutionTimes->avg(),
                'median_hours' => $resolutionTimes->median(),
            ];
        }

        return $result;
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

        return 24; // Default SLA
    }

    /**
     * Get SLA status summary.
     */
    private function getSlaStatusSummary(): array
    {
        $openTickets = Ticket::whereIn('state', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER'])->get();
        $breaching = 0;
        $atRisk = 0;

        foreach ($openTickets as $ticket) {
            $slaHours = $this->getTicketSlaHours($ticket);
            $hoursOpen = $ticket->created_at->diffInHours(now());

            if ($hoursOpen > $slaHours) {
                $breaching++;
            } elseif ($hoursOpen > ($slaHours * 0.8)) {
                $atRisk++;
            }
        }

        return [
            'total_open' => $openTickets->count(),
            'breaching' => $breaching,
            'at_risk' => $atRisk,
            'on_track' => $openTickets->count() - $breaching - $atRisk,
        ];
    }

    /**
     * Get recent activity.
     */
    private function getRecentActivity(): array
    {
        return [
            'recent_tickets' => Ticket::with('customer')
                ->latest()
                ->take(5)
                ->get()
                ->map(fn($ticket) => [
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'customer' => $ticket->customer->name,
                    'state' => $ticket->state,
                    'created_at' => $ticket->created_at,
                ]),
            'recent_resolutions' => Ticket::with('customer')
                ->whereNotNull('resolved_at')
                ->latest('resolved_at')
                ->take(5)
                ->get()
                ->map(fn($ticket) => [
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'customer' => $ticket->customer->name,
                    'resolved_at' => $ticket->resolved_at,
                ]),
        ];
    }
}
