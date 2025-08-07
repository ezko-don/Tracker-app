<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class MediaRequestController extends Controller
{
    public function __construct(
        private TicketService $ticketService
    ) {
        $this->middleware('auth:sanctum');
    }

    /**
     * Store a newly created media request.
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        try {
            $ticketData = $request->getTicketData();
            
            $ticket = $this->ticketService->createTicket($ticketData, Auth::user());
            $ticket->load(['customer', 'agent', 'mediaRequest']);

            return response()->json([
                'success' => true,
                'message' => 'Media request created successfully',
                'data' => $ticket,
                'ticket_number' => $ticket->getTicketNumber(),
                'media_data' => $ticket->mediaRequest,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create media request',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Display the specified media request.
     */
    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        if ($ticket->ticket_type !== 'MEDIA') {
            return response()->json([
                'success' => false,
                'message' => 'Ticket is not a media request',
            ], 404);
        }

        $ticket->load([
            'customer',
            'agent',
            'mediaRequest.attachments',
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
            'media_data' => $ticket->mediaRequest,
            'meta' => [
                'can_revise' => $ticket->canBeRevised() && Auth::user()->isCustomer(),
                'can_manage' => Auth::user()->canManageTickets(),
                'is_rush_deadline' => $ticket->mediaRequest?->isRushDeadline() ?? false,
            ],
        ]);
    }

    /**
     * Update the specified media request.
     */
    public function update(StoreMediaRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('update', $ticket);

        if ($ticket->ticket_type !== 'MEDIA') {
            return response()->json([
                'success' => false,
                'message' => 'Ticket is not a media request',
            ], 404);
        }

        try {
            $ticketData = $request->getTicketData();
            
            if (Auth::user()->isCustomer()) {
                // Customer revision
                $ticket = $this->ticketService->reviseTicket($ticket, $ticketData, Auth::user());
                $message = 'Media request revised successfully';
            } else {
                // Agent/Admin update (doesn't count as revision)
                $ticket->update([
                    'subject' => $ticketData['subject'],
                    'body' => $ticketData['body'],
                    'priority' => $ticketData['priority'],
                    'category' => $ticketData['category'],
                ]);
                
                if (isset($ticketData['media_data'])) {
                    $ticket->mediaRequest()->update($ticketData['media_data']);
                }
                
                $message = 'Media request updated successfully';
            }

            $ticket->load(['customer', 'agent', 'mediaRequest']);

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $ticket,
                'media_data' => $ticket->mediaRequest,
                'revision_count' => $ticket->revision_count,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update media request',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get media requests dashboard data.
     */
    public function dashboard(): JsonResponse
    {
        $this->authorize('viewAny', Ticket::class);

        $mediaTickets = Ticket::with(['customer', 'agent', 'mediaRequest'])
            ->where('ticket_type', 'MEDIA')
            ->latest()
            ->paginate(10);

        $metrics = [
            'total_media_requests' => Ticket::where('ticket_type', 'MEDIA')->count(),
            'pending_media_requests' => Ticket::where('ticket_type', 'MEDIA')
                ->whereIn('state', ['OPEN', 'IN_PROGRESS'])->count(),
            'rush_deadlines' => Ticket::where('ticket_type', 'MEDIA')
                ->whereHas('mediaRequest', function ($query) {
                    $query->where('deadline', '<=', now()->addBusinessDays(1));
                })->count(),
            'avg_budget' => Ticket::where('ticket_type', 'MEDIA')
                ->whereHas('mediaRequest', function ($query) {
                    $query->whereNotNull('budget');
                })
                ->join('media_requests', 'tickets.id', '=', 'media_requests.ticket_id')
                ->avg('media_requests.budget'),
        ];

        return response()->json([
            'success' => true,
            'data' => $mediaTickets,
            'metrics' => $metrics,
        ]);
    }
}
