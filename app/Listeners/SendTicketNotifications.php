<?php

namespace App\Listeners;

use App\Events\TicketCreated;
use App\Events\TicketRevised;
use App\Events\TicketStateChanged;
use App\Services\EmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTicketNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(
        private EmailService $emailService
    ) {}

    /**
     * Handle ticket created events.
     */
    public function handleTicketCreated(TicketCreated $event): void
    {
        $this->emailService->sendTicketCreatedNotification($event->ticket);
    }

    /**
     * Handle ticket revised events.
     */
    public function handleTicketRevised(TicketRevised $event): void
    {
        $this->emailService->sendTicketRevisedNotification($event->ticket);
    }

    /**
     * Handle ticket state changed events.
     */
    public function handleTicketStateChanged(TicketStateChanged $event): void
    {
        $this->emailService->sendTicketStateChangedNotification(
            $event->ticket,
            $event->oldState,
            $event->newState
        );
    }

    /**
     * Register the listeners for the subscriber.
     */
    public function subscribe($events): array
    {
        return [
            TicketCreated::class => 'handleTicketCreated',
            TicketRevised::class => 'handleTicketRevised',
            TicketStateChanged::class => 'handleTicketStateChanged',
        ];
    }
}
