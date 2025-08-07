<?php

namespace Tests\Unit\Services;

use App\Events\TicketEscalated;
use App\Events\TicketStateChanged;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaEnforcementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SlaEnforcementServiceTest extends TestCase
{
    use RefreshDatabase;

    protected SlaEnforcementService $slaService;
    protected User $customer;
    protected User $agent;
    protected User $seniorAgent;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->slaService = app(SlaEnforcementService::class);
        
        // Create test users
        $this->customer = User::factory()->create(['role' => 'CUSTOMER']);
        $this->agent = User::factory()->create(['role' => 'AGENT']);
        $this->seniorAgent = User::factory()->create([
            'role' => 'AGENT',
            'is_senior' => true,
        ]);
        $this->admin = User::factory()->create(['role' => 'ADMIN']);
    }

    /** @test */
    public function it_can_find_tickets_approaching_first_response_sla()
    {
        // Create ticket approaching SLA (3.5 hours old, SLA is 4 hours)
        $approachingTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(3.5),
            'first_response_at' => null,
            'state' => 'OPEN',
        ]);

        // Create ticket not approaching SLA (1 hour old)
        $recentTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(1),
            'first_response_at' => null,
            'state' => 'OPEN',
        ]);

        // Create ticket already responded to
        $respondedTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => now()->subHours(2),
            'state' => 'IN_PROGRESS',
        ]);

        $approachingTickets = $this->slaService->getTicketsApproachingFirstResponseSla();

        $this->assertCount(1, $approachingTickets);
        $this->assertEquals($approachingTicket->id, $approachingTickets->first()->id);
    }

    /** @test */
    public function it_can_find_tickets_breaching_first_response_sla()
    {
        // Create ticket breaching SLA (5 hours old, SLA is 4 hours)
        $breachedTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => null,
            'state' => 'OPEN',
        ]);

        // Create ticket within SLA
        $withinSlaTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(2),
            'first_response_at' => null,
            'state' => 'OPEN',
        ]);

        $breachedTickets = $this->slaService->getTicketsBreachingFirstResponseSla();

        $this->assertCount(1, $breachedTickets);
        $this->assertEquals($breachedTicket->id, $breachedTickets->first()->id);
    }

    /** @test */
    public function it_can_find_tickets_approaching_resolution_sla()
    {
        // Create ticket approaching resolution SLA (22 hours old, SLA is 24 hours)
        $approachingTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(22),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
        ]);

        // Create recent ticket
        $recentTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
        ]);

        $approachingTickets = $this->slaService->getTicketsApproachingResolutionSla();

        $this->assertCount(1, $approachingTickets);
        $this->assertEquals($approachingTicket->id, $approachingTickets->first()->id);
    }

    /** @test */
    public function it_can_find_tickets_breaching_resolution_sla()
    {
        // Create ticket breaching resolution SLA (26 hours old, SLA is 24 hours)
        $breachedTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(26),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
        ]);

        // Create ticket within SLA
        $withinSlaTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(10),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
        ]);

        $breachedTickets = $this->slaService->getTicketsBreachingResolutionSla();

        $this->assertCount(1, $breachedTickets);
        $this->assertEquals($breachedTicket->id, $breachedTickets->first()->id);
    }

    /** @test */
    public function it_can_escalate_ticket_priority()
    {
        Event::fake();

        $ticket = Ticket::factory()->create([
            'priority' => 'NORMAL',
            'state' => 'OPEN',
        ]);

        $result = $this->slaService->escalateTicketPriority($ticket);

        $this->assertTrue($result);
        $this->assertEquals('HIGH', $ticket->fresh()->priority);

        Event::assertDispatched(TicketEscalated::class, function ($event) use ($ticket) {
            return $event->ticket->id === $ticket->id;
        });
    }

    /** @test */
    public function it_cannot_escalate_rush_priority_tickets()
    {
        $ticket = Ticket::factory()->create([
            'priority' => 'RUSH',
            'state' => 'OPEN',
        ]);

        $result = $this->slaService->escalateTicketPriority($ticket);

        $this->assertFalse($result);
        $this->assertEquals('RUSH', $ticket->fresh()->priority);
    }

    /** @test */
    public function it_can_auto_assign_escalated_ticket_to_senior_agent()
    {
        $ticket = Ticket::factory()->create([
            'agent_id' => null,
            'priority' => 'HIGH',
            'state' => 'OPEN',
        ]);

        $result = $this->slaService->autoAssignToSeniorAgent($ticket);

        $this->assertTrue($result);
        $this->assertEquals($this->seniorAgent->id, $ticket->fresh()->agent_id);
        $this->assertEquals('IN_PROGRESS', $ticket->fresh()->state);
    }

    /** @test */
    public function it_returns_false_when_no_senior_agents_available()
    {
        // Delete the senior agent
        $this->seniorAgent->delete();

        $ticket = Ticket::factory()->create([
            'agent_id' => null,
            'priority' => 'HIGH',
            'state' => 'OPEN',
        ]);

        $result = $this->slaService->autoAssignToSeniorAgent($ticket);

        $this->assertFalse($result);
        $this->assertNull($ticket->fresh()->agent_id);
    }

    /** @test */
    public function it_can_auto_close_inactive_tickets()
    {
        Event::fake();

        // Create ticket that should be auto-closed (resolved 8 days ago)
        $oldResolvedTicket = Ticket::factory()->create([
            'state' => 'RESOLVED',
            'resolved_at' => now()->subDays(8),
        ]);

        // Create recently resolved ticket (should not be closed)
        $recentResolvedTicket = Ticket::factory()->create([
            'state' => 'RESOLVED',
            'resolved_at' => now()->subDays(2),
        ]);

        $result = $this->slaService->autoCloseInactiveTickets();

        $this->assertEquals(1, $result);
        $this->assertEquals('CLOSED', $oldResolvedTicket->fresh()->state);
        $this->assertNotNull($oldResolvedTicket->fresh()->closed_at);
        $this->assertEquals('RESOLVED', $recentResolvedTicket->fresh()->state);

        Event::assertDispatched(TicketStateChanged::class, function ($event) use ($oldResolvedTicket) {
            return $event->ticket->id === $oldResolvedTicket->id 
                && $event->newState === 'CLOSED';
        });
    }

    /** @test */
    public function it_can_send_sla_warning_notifications()
    {
        Mail::fake();

        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(3.5),
            'first_response_at' => null,
            'state' => 'OPEN',
            'customer_id' => $this->customer->id,
            'agent_id' => $this->agent->id,
        ]);

        $result = $this->slaService->sendSlaWarningNotification($ticket, 'first_response');

        $this->assertTrue($result);
        
        // Should send emails to customer, agent, and admin
        Mail::assertQueued(\App\Mail\SlaWarningNotification::class, 3);
    }

    /** @test */
    public function it_can_run_full_sla_enforcement()
    {
        Event::fake();
        Mail::fake();

        // Create various tickets for testing
        $breachedTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => null,
            'state' => 'OPEN',
            'priority' => 'NORMAL',
        ]);

        $oldResolvedTicket = Ticket::factory()->create([
            'state' => 'RESOLVED',
            'resolved_at' => now()->subDays(8),
        ]);

        $approachingTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(3.5),
            'first_response_at' => null,
            'state' => 'OPEN',
            'customer_id' => $this->customer->id,
        ]);

        $results = $this->slaService->enforceAllSlaRules();

        // Check escalations
        $this->assertGreaterThan(0, $results['escalations']);
        $this->assertEquals('HIGH', $breachedTicket->fresh()->priority);

        // Check auto-closures
        $this->assertGreaterThan(0, $results['auto_closures']);
        $this->assertEquals('CLOSED', $oldResolvedTicket->fresh()->state);

        // Check warnings
        $this->assertGreaterThan(0, $results['warnings']);

        // Verify events were dispatched
        Event::assertDispatched(TicketEscalated::class);
        Event::assertDispatched(TicketStateChanged::class);
    }

    /** @test */
    public function it_handles_rush_priority_tickets_with_shorter_sla()
    {
        // Create rush ticket approaching SLA (3.5 hours old, rush SLA is 4 hours)
        $rushTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(3.5),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
            'priority' => 'RUSH',
        ]);

        // Create normal ticket (same age but different SLA)
        $normalTicket = Ticket::factory()->create([
            'created_at' => now()->subHours(3.5),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
            'priority' => 'NORMAL',
        ]);

        $approachingTickets = $this->slaService->getTicketsApproachingResolutionSla();

        // Rush ticket should be approaching SLA, normal ticket should not
        $this->assertCount(1, $approachingTickets);
        $this->assertEquals($rushTicket->id, $approachingTickets->first()->id);
    }

    /** @test */
    public function it_logs_sla_enforcement_actions()
    {
        $ticket = Ticket::factory()->create([
            'priority' => 'NORMAL',
            'state' => 'OPEN',
        ]);

        // Mock the logger to verify logging
        $this->mock(\Psr\Log\LoggerInterface::class, function ($mock) {
            $mock->shouldReceive('info')
                ->once()
                ->with('SLA: Escalated ticket priority', \Mockery::type('array'));
        });

        $this->slaService->escalateTicketPriority($ticket);
    }

    /** @test */
    public function it_can_get_sla_metrics()
    {
        // Create tickets with different SLA statuses
        Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => null,
            'state' => 'OPEN',
        ]);

        Ticket::factory()->create([
            'created_at' => now()->subHours(2),
            'first_response_at' => now()->subHours(1),
            'state' => 'IN_PROGRESS',
        ]);

        $metrics = $this->slaService->getSlaMetrics();

        $this->assertArrayHasKey('first_response_breached', $metrics);
        $this->assertArrayHasKey('resolution_breached', $metrics);
        $this->assertArrayHasKey('first_response_approaching', $metrics);
        $this->assertArrayHasKey('resolution_approaching', $metrics);
        
        $this->assertGreaterThan(0, $metrics['first_response_breached']);
    }

    /** @test */
    public function it_respects_dry_run_mode()
    {
        Event::fake();

        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => null,
            'state' => 'OPEN',
            'priority' => 'NORMAL',
        ]);

        $results = $this->slaService->enforceAllSlaRules(true); // Dry run mode

        // Should return what would be done but not actually do it
        $this->assertGreaterThan(0, $results['escalations']);
        $this->assertEquals('NORMAL', $ticket->fresh()->priority); // Should not change

        // No events should be dispatched in dry run
        Event::assertNotDispatched(TicketEscalated::class);
    }

    /** @test */
    public function it_handles_tickets_with_custom_sla_hours()
    {
        // Create media request with custom SLA
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(10),
            'resolved_at' => null,
            'state' => 'IN_PROGRESS',
            'ticket_type' => 'MEDIA',
        ]);

        $mediaRequest = \App\Models\MediaRequest::factory()->create([
            'ticket_id' => $ticket->id,
            'sla_hours' => 8, // Custom 8-hour SLA
        ]);

        $breachedTickets = $this->slaService->getTicketsBreachingResolutionSla();

        $this->assertCount(1, $breachedTickets);
        $this->assertEquals($ticket->id, $breachedTickets->first()->id);
    }
}
