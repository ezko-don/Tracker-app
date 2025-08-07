<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TicketController extends Controller
{
    public function __construct(
        private TicketService $ticketService
    ) {}

    /**
     * Display a listing of tickets.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        $query = Ticket::with(['customer', 'agent', 'mediaRequest', 'designRequest'])
            ->latest();

        // Apply role-based filtering
        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        } elseif ($user->isAgent()) {
            $query->where(function ($q) use ($user) {
                $q->where('agent_id', $user->id)
                  ->orWhereNull('agent_id');
            });
        }

        // Apply filters
        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }

        if ($request->filled('type')) {
            $query->where('ticket_type', $request->type);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $tickets = $query->paginate(15);

        return Inertia::render('Tickets/Index', [
            'tickets' => $tickets,
            'filters' => $request->only(['state', 'type', 'priority']),
            'metrics' => $user->canViewAllTickets() ? $this->ticketService->getTicketMetrics() : null,
        ]);
    }

    /**
     * Show the form for creating a new ticket.
     */
    public function create()
    {
        return Inertia::render('Tickets/Create');
    }

    /**
     * Store a newly created ticket.
     */
    public function store(StoreTicketRequest $request)
    {
        try {
            $ticket = $this->ticketService->createTicket(
                $request->validated(),
                Auth::user()
            );

            return redirect()
                ->route('tickets.show', $ticket)
                ->with('success', 'Ticket created successfully! Ticket number: ' . $ticket->getTicketNumber());
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => 'Failed to create ticket: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Display the specified ticket.
     */
    public function show(Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'customer',
            'agent',
            'revisions',
            'threads.attachments',
            'attachments',
            'mediaRequest',
            'designRequest'
        ]);

        return Inertia::render('Tickets/Show', [
            'ticket' => $ticket,
            'canRevise' => $ticket->canBeRevised() && Auth::user()->isCustomer(),
            'canManage' => Auth::user()->canManageTickets(),
        ]);
    }

    /**
     * Show the form for editing the specified ticket.
     */
    public function edit(Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        return Inertia::render('Tickets/Edit', [
            'ticket' => $ticket->load(['mediaRequest', 'designRequest']),
        ]);
    }

    /**
     * Update the specified ticket.
     */
    public function update(Request $request, Ticket $ticket)
    {
        $this->authorize('update', $ticket);

        $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'priority' => 'sometimes|in:LOW,NORMAL,HIGH,URGENT',
            'category' => 'nullable|string|max:100',
        ]);

        try {
            if (Auth::user()->isCustomer()) {
                // Customer revision
                $ticket = $this->ticketService->reviseTicket(
                    $ticket,
                    $request->only(['subject', 'body', 'priority', 'category']),
                    Auth::user()
                );
                $message = 'Ticket revised successfully! Revision count: ' . $ticket->revision_count;
            } else {
                // Agent/Admin update (doesn't count as revision)
                $ticket->update($request->only(['subject', 'body', 'priority', 'category']));
                $message = 'Ticket updated successfully!';
            }

            return redirect()
                ->route('tickets.show', $ticket)
                ->with('success', $message);
        } catch (\Exception $e) {
            return back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Remove the specified ticket from storage.
     */
    public function destroy(Ticket $ticket)
    {
        $this->authorize('delete', $ticket);

        $ticket->delete();

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Ticket deleted successfully!');
    }

    /**
     * Assign ticket to an agent.
     */
    public function assign(Request $request, Ticket $ticket)
    {
        $this->authorize('assign', $ticket);

        $request->validate([
            'agent_id' => 'required|exists:users,id',
        ]);

        $agent = \App\Models\User::findOrFail($request->agent_id);
        
        if (!$agent->canManageTickets()) {
            return back()->withErrors(['error' => 'Selected user is not an agent.']);
        }

        $this->ticketService->assignTicket($ticket, $agent);

        return back()->with('success', 'Ticket assigned to ' . $agent->name);
    }

    /**
     * Change ticket state.
     */
    public function changeState(Request $request, Ticket $ticket)
    {
        $this->authorize('manage', $ticket);

        $request->validate([
            'state' => 'required|in:OPEN,IN_PROGRESS,WAITING_CUSTOMER,RESOLVED,CLOSED',
            'reason' => 'nullable|string|max:500',
        ]);

        $ticket->changeState($request->state);

        if ($request->state === 'CLOSED' && $request->filled('reason')) {
            $this->ticketService->closeTicket($ticket, $request->reason);
        }

        return back()->with('success', 'Ticket state changed to ' . $request->state);
    }

    /**
     * Add a thread/comment to the ticket.
     */
    public function addThread(Request $request, Ticket $ticket)
    {
        $this->authorize('view', $ticket);

        $request->validate([
            'body' => 'required|string|max:5000',
            'is_internal' => 'boolean',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'file|max:30720',
        ]);

        $thread = $ticket->threads()->create([
            'sender_email' => Auth::user()->email,
            'body_text' => $request->body,
            'body_html' => nl2br(e($request->body)),
            'is_internal' => $request->boolean('is_internal') && Auth::user()->canManageTickets(),
        ]);

        // Handle attachments
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                app(\App\Services\AttachmentService::class)->store($file, $thread);
            }
        }

        return back()->with('success', 'Comment added successfully!');
    }
}
