<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDesignRequest;
use App\Models\Ticket;
use App\Services\AttachmentService;
use App\Services\TicketService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DesignRequestController extends Controller
{
    public function __construct(
        private TicketService $ticketService,
        private AttachmentService $attachmentService
    ) {}

    /**
     * Show the form for creating a new design request.
     */
    public function create()
    {
        return Inertia::render('DesignRequests/Create', [
            'deliverableTypes' => ['Logo', 'Flyer', 'Banner', 'Infographic', 'UI Mock-up', 'Slide-deck', 'Other'],
            'priorityOptions' => ['STANDARD', 'RUSH'],
        ]);
    }

    /**
     * Store a newly created design request.
     */
    public function store(StoreDesignRequest $request)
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

            return redirect()
                ->route('tickets.show', $ticket)
                ->with('success', 'Design request created successfully! Ticket number: ' . $ticket->getTicketNumber());
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Failed to create design request: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified design request.
     */
    public function show(Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        if ($ticket->ticket_type !== 'DESIGN') {
            abort(404);
        }

        $ticket->load([
            'customer',
            'agent',
            'designRequest.attachments',
            'threads.attachments',
            'attachments',
            'revisions'
        ]);

        return Inertia::render('DesignRequests/Show', [
            'ticket' => $ticket,
            'designRequest' => $ticket->designRequest,
            'canRevise' => $ticket->canBeRevised() && Auth::user()->isCustomer(),
            'canManage' => Auth::user()->canManageTickets(),
            'slaHours' => $ticket->designRequest?->getSlaHours() ?? 4,
        ]);
    }

    /**
     * Show the form for editing the specified design request.
     */
    public function edit(Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        if ($ticket->ticket_type !== 'DESIGN') {
            abort(404);
        }

        $ticket->load('designRequest');

        return Inertia::render('DesignRequests/Edit', [
            'ticket' => $ticket,
            'designRequest' => $ticket->designRequest,
            'deliverableTypes' => ['Logo', 'Flyer', 'Banner', 'Infographic', 'UI Mock-up', 'Slide-deck', 'Other'],
            'priorityOptions' => ['STANDARD', 'RUSH'],
        ]);
    }

    /**
     * Update the specified design request.
     */
    public function update(StoreDesignRequest $request, Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        if ($ticket->ticket_type !== 'DESIGN') {
            abort(404);
        }

        try {
            $ticketData = $request->getTicketData();
            
            if (Auth::user()->isCustomer()) {
                // Customer revision
                $ticket = $this->ticketService->reviseTicket($ticket, $ticketData, Auth::user());
                $message = 'Design request revised successfully! Revision count: ' . $ticket->revision_count;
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
                
                $message = 'Design request updated successfully!';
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

            return redirect()
                ->route('design-requests.show', $ticket)
                ->with('success', $message);
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Get design requests dashboard data.
     */
    public function dashboard()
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

        return Inertia::render('DesignRequests/Dashboard', [
            'tickets' => $designTickets,
            'metrics' => $metrics,
        ]);
    }
}
