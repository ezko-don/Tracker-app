<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class MediaRequestController extends Controller
{
    public function __construct(
        private TicketService $ticketService
    ) {}

    /**
     * Show the form for creating a new media request.
     */
    public function create()
    {
        return Inertia::render('MediaRequests/Create', [
            'assetTypes' => ['Video', 'Photo', 'GIF', 'Audio', 'Live-stream', 'Other'],
            'platforms' => ['Instagram', 'TikTok', 'Facebook', 'YouTube', 'Website', 'Print', 'Other'],
            'aspectRatios' => ['1:1', '16:9', '9:16', '4:3', '3:4', '21:9', 'Custom'],
        ]);
    }

    /**
     * Store a newly created media request.
     */
    public function store(StoreMediaRequest $request)
    {
        try {
            $ticketData = $request->getTicketData();
            
            $ticket = $this->ticketService->createTicket($ticketData, Auth::user());

            return redirect()
                ->route('tickets.show', $ticket)
                ->with('success', 'Media request created successfully! Ticket number: ' . $ticket->getTicketNumber());
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Failed to create media request: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified media request.
     */
    public function show(Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        if ($ticket->ticket_type !== 'MEDIA') {
            abort(404);
        }

        $ticket->load([
            'customer',
            'agent',
            'mediaRequest.attachments',
            'threads.attachments',
            'attachments',
            'revisions'
        ]);

        return Inertia::render('MediaRequests/Show', [
            'ticket' => $ticket,
            'mediaRequest' => $ticket->mediaRequest,
            'canRevise' => $ticket->canBeRevised() && Auth::user()->isCustomer(),
            'canManage' => Auth::user()->canManageTickets(),
        ]);
    }

    /**
     * Show the form for editing the specified media request.
     */
    public function edit(Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        if ($ticket->ticket_type !== 'MEDIA') {
            abort(404);
        }

        $ticket->load('mediaRequest');

        return Inertia::render('MediaRequests/Edit', [
            'ticket' => $ticket,
            'mediaRequest' => $ticket->mediaRequest,
            'assetTypes' => ['Video', 'Photo', 'GIF', 'Audio', 'Live-stream', 'Other'],
            'platforms' => ['Instagram', 'TikTok', 'Facebook', 'YouTube', 'Website', 'Print', 'Other'],
            'aspectRatios' => ['1:1', '16:9', '9:16', '4:3', '3:4', '21:9', 'Custom'],
        ]);
    }

    /**
     * Update the specified media request.
     */
    public function update(StoreMediaRequest $request, Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        if ($ticket->ticket_type !== 'MEDIA') {
            abort(404);
        }

        try {
            $ticketData = $request->getTicketData();
            
            if (Auth::user()->isCustomer()) {
                // Customer revision
                $ticket = $this->ticketService->reviseTicket($ticket, $ticketData, Auth::user());
                $message = 'Media request revised successfully! Revision count: ' . $ticket->revision_count;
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
                
                $message = 'Media request updated successfully!';
            }

            return redirect()
                ->route('media-requests.show', $ticket)
                ->with('success', $message);
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Get media requests dashboard data.
     */
    public function dashboard()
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

        return Inertia::render('MediaRequests/Dashboard', [
            'tickets' => $mediaTickets,
            'metrics' => $metrics,
        ]);
    }
}
