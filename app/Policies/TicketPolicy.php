<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Determine whether the user can view any tickets.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users can view tickets (filtered by role in controller)
    }

    /**
     * Determine whether the user can view the ticket.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        // Customers can only view their own tickets
        if ($user->isCustomer()) {
            return $ticket->customer_id === $user->id;
        }

        // Agents can view tickets assigned to them or unassigned tickets
        if ($user->isAgent()) {
            return $ticket->agent_id === $user->id || $ticket->agent_id === null;
        }

        // Admins can view all tickets
        if ($user->isAdmin()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create tickets.
     */
    public function create(User $user): bool
    {
        return true; // All authenticated users can create tickets
    }

    /**
     * Determine whether the user can update the ticket.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        // Customers can only update their own tickets if they can be revised
        if ($user->isCustomer()) {
            return $ticket->customer_id === $user->id && $ticket->canBeRevised();
        }

        // Agents can update tickets assigned to them
        if ($user->isAgent()) {
            return $ticket->agent_id === $user->id;
        }

        // Admins can update all tickets
        if ($user->isAdmin()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the ticket.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        // Only admins can delete tickets
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can assign tickets.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        // Only admins can assign tickets
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can manage ticket state.
     */
    public function manage(User $user, Ticket $ticket): bool
    {
        // Agents can manage tickets assigned to them
        if ($user->isAgent()) {
            return $ticket->agent_id === $user->id;
        }

        // Admins can manage all tickets
        if ($user->isAdmin()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can view internal threads.
     */
    public function viewInternalThreads(User $user, Ticket $ticket): bool
    {
        // Only agents and admins can view internal threads
        return $user->canManageTickets();
    }

    /**
     * Determine whether the user can create internal threads.
     */
    public function createInternalThreads(User $user, Ticket $ticket): bool
    {
        // Only agents and admins can create internal threads
        return $user->canManageTickets();
    }

    /**
     * Determine whether the user can export ticket data.
     */
    public function export(User $user): bool
    {
        // Only admins can export ticket data
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view ticket metrics.
     */
    public function viewMetrics(User $user): bool
    {
        // Agents and admins can view metrics
        return $user->canManageTickets();
    }
}
