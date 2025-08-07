<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDesignRequest;
use App\Models\Ticket;
use App\Services\AttachmentService;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DesignRequestController extends Controller
{
    public function __construct(
        private TicketService $ticketService,
        private AttachmentService $attachmentService
    ) {
        $this->middleware('auth:sanctum');
    }

    /**
     * Store a newly created design request.
     */
    public function store(StoreDesignRequest $request): JsonResponse
    {
        try {
            $ticketData = $request->getTicketData();
            
            $ticket = $this->ticketService->createTicket($ticketData, Auth::user());

            // Handle style guide file upload
            if ($request->hasStyleGuide()) {
                $styleGuideFile = $request->getStyleGuideFile();
                $attachment = $this->attachmentService->store($styleGuideFile, $ticket->designRequest);
                
                // Update the design request with the style guide path
                $ticket->designRequest->update([
                    'style_guide_path' => $attachment->path
                ]);
            }

            $ticket->load(['customer', 'agent', 'designRequest']);

            return response()->json([
                'success' => true,
                'message' => 'Design request created successfully',
                'data' => $ticket,
                'ticket_number' => $ticket->getTicketNumber(),
                'design_data' => $ticket->designRequest,
                'sla_hours' => $ticket->designRequest?->getSlaHours() ?? 4,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create design request',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Display the specified design request.
     */
    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        if ($ticket->ticket_type !== 'DESIGN') {
            return response()->json([
                'success' => false,
                'message' => 'Ticket is not a design request',
            ], 404);
        }

        $ticket->load([
            'customer',
            'agent',
            'designRequest.attachments',
            'threads' => function ($query) {
                $user = Auth::user();
                if (!$user->canManageTickets()) {
                    $query->where('is_internal', false);
                }
            },
            'threads.attachments',
            'attachments',
            'revisions'
        ]);

        return response()->json([
            'success' => true,
            'data' => $ticket,
            'design_data' => $ticket->designRequest,
            'meta' => [
                'can_revise' => $ticket->canBeRevised() && Auth::user()->isCustomer(),
                'can_manage' => Auth::user()->canManageTickets(),
                'is_rush' => $ticket->designRequest?->isRush() ?? false,
                'is_rush_deadline' => $ticket->designRequest?->isRushDeadline() ?? false,
                'sla_hours' => $ticket->designRequest?->getSlaHours() ?? 4,
            ],
        ]);
    }

    /**
     * Update the specified design request.
     */
    public function update(StoreDesignRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('update', $ticket);

        if ($ticket->ticket_type !== 'DESIGN') {
            return response()->json([
                'success' => false,
                'message' => 'Ticket is not a design request',
            ], 404);
        }

        try {
            $ticketData = $request->getTicketData();
            
            if (Auth::user()->isCustomer()) {
                // Customer revision
                $ticket = $this->ticketService->reviseTicket($ticket, $ticketData, Auth::user());
                $message = 'Design request revised successfully';
            } else {
                // Agent/Admin update (doesn't count as revision)
                $ticket->update([
                    'subject' => $ticketData['subject'],
                    'body' => $ticketData['body'],
                    'priority' => $ticketData['priority'],
                    'category' => $ticketData['category'],
                ]);
                
                if (isset($ticketData['design_data'])) {
                    $ticket->designRequest()->update($ticketData['design_data']);
                }
                
                $message = 'Design request updated successfully';
            }

            // Handle new style guide file upload
            if ($request->hasStyleGuide()) {
                $styleGuideFile = $request->getStyleGuideFile();
                $attachment = $this->attachmentService->store($styleGuideFile, $ticket->designRequest);
                
                // Update the design request with the new style guide path
                $ticket->designRequest->update([
                    'style_guide_path' => $attachment->path
                ]);
            }

            $ticket->load(['customer', 'agent', 'designRequest']);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $ticket,
                'design_data' => $ticket->designRequest,
                'revision_count' => $ticket->revision_count,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update design request',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get design requests dashboard data.
     */
    public function dashboard(): JsonResponse
    {
        $this->authorize('viewAny', Ticket::class);

        $designTickets = Ticket::with(['customer', 'agent', 'designRequest'])
            ->where('ticket_type', 'DESIGN')
            ->latest()
            ->paginate(10);

        $metrics = [
            'total_design_requests' => Ticket::where('ticket_type', 'DESIGN')->count(),
            'pending_design_requests' => Ticket::where('ticket_type', 'DESIGN')
                ->whereIn('state', ['OPEN', 'IN_PROGRESS'])->count(),
            'rush_requests' => Ticket::where('ticket_type', 'DESIGN')
                ->whereHas('designRequest', function ($query) {
                    $query->where('priority_override', 'RUSH');
                })->count(),
            'deliverable_breakdown' => Ticket::where('ticket_type', 'DESIGN')
                ->join('design_requests', 'tickets.id', '=', 'design_requests.ticket_id')
                ->selectRaw('design_requests.deliverable_type, COUNT(*) as count')
                ->groupBy('design_requests.deliverable_type')
                ->pluck('count', 'deliverable_type')
                ->toArray(),
        ];

        return response()->json([
            'success' => true,
            'data' => $designTickets,
            'metrics' => $metrics,
        ]);
    }
}
