<?php

namespace Tests\Unit\Services;

use App\Events\TicketCreated;
use App\Events\TicketRevised;
use App\Events\TicketStateChanged;
use App\Models\Ticket;
use App\Models\User;
use App\Models\MediaRequest;
use App\Models\DesignRequest;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TicketServiceTest extends TestCase
{
    use RefreshDatabase;

    protected TicketService $ticketService;
    protected User $customer;
    protected User $agent;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->ticketService = app(TicketService::class);
        
        // Create test users
        $this->customer = User::factory()->create(['role' => 'CUSTOMER']);
        $this->agent = User::factory()->create(['role' => 'AGENT']);
        $this->admin = User::factory()->create(['role' => 'ADMIN']);
    }

    /** @test */
    public function it_can_create_a_general_ticket()
    {
        Event::fake();

        $ticketData = [
            'subject' => 'Test Ticket',
            'body' => 'This is a test ticket',
            'priority' => 'NORMAL',
            'category' => 'TECHNICAL',
            'ticket_type' => 'GENERAL',
        ];

        $ticket = $this->ticketService->createTicket($ticketData, $this->customer);

        $this->assertInstanceOf(Ticket::class, $ticket);
        $this->assertEquals('Test Ticket', $ticket->subject);
        $this->assertEquals('OPEN', $ticket->state);
        $this->assertEquals($this->customer->id, $ticket->customer_id);
        $this->assertEquals(0, $ticket->revision_count);
        $this->assertNotNull($ticket->uuid);

        Event::assertDispatched(TicketCreated::class, function ($event) use ($ticket) {
            return $event->ticket->id === $ticket->id;
        });
    }

    /** @test */
    public function it_can_create_a_media_request_ticket()
    {
        Event::fake();

        $ticketData = [
            'subject' => 'Media Request',
            'body' => 'Need campaign assets',
            'priority' => 'HIGH',
            'category' => 'MEDIA',
            'ticket_type' => 'MEDIA',
            'media_data' => [
                'campaign_name' => 'Summer Campaign',
                'assets_needed' => ['banner', 'social_post'],
                'platforms' => ['facebook', 'instagram'],
                'dimensions' => '1200x628',
                'deadline' => now()->addDays(7)->toDateString(),
                'budget' => 5000.00,
            ],
        ];

        $ticket = $this->ticketService->createTicket($ticketData, $this->customer);

        $this->assertInstanceOf(Ticket::class, $ticket);
        $this->assertEquals('MEDIA', $ticket->ticket_type);
        $this->assertInstanceOf(MediaRequest::class, $ticket->mediaRequest);
        $this->assertEquals('Summer Campaign', $ticket->mediaRequest->campaign_name);
        $this->assertEquals(['banner', 'social_post'], $ticket->mediaRequest->assets_needed);

        Event::assertDispatched(TicketCreated::class);
    }

    /** @test */
    public function it_can_create_a_design_request_ticket()
    {
        Event::fake();

        $ticketData = [
            'subject' => 'Design Request',
            'body' => 'Need logo design',
            'priority' => 'NORMAL',
            'category' => 'DESIGN',
            'ticket_type' => 'DESIGN',
            'design_data' => [
                'deliverable_type' => 'LOGO',
                'size_format' => 'Vector (SVG, AI)',
                'color_palette' => ['#FF0000', '#00FF00', '#0000FF'],
                'copy_text' => 'Company Name',
                'deadline' => now()->addDays(5)->toDateString(),
                'priority_override' => null,
            ],
        ];

        $ticket = $this->ticketService->createTicket($ticketData, $this->customer);

        $this->assertInstanceOf(Ticket::class, $ticket);
        $this->assertEquals('DESIGN', $ticket->ticket_type);
        $this->assertInstanceOf(DesignRequest::class, $ticket->designRequest);
        $this->assertEquals('LOGO', $ticket->designRequest->deliverable_type);
        $this->assertEquals(['#FF0000', '#00FF00', '#0000FF'], $ticket->designRequest->color_palette);

        Event::assertDispatched(TicketCreated::class);
    }

    /** @test */
    public function it_can_revise_a_ticket()
    {
        Event::fake();

        $ticket = Ticket::factory()->create([
            'customer_id' => $this->customer->id,
            'revision_count' => 1,
            'state' => 'WAITING_CUSTOMER',
        ]);

        $revisionData = [
            'subject' => 'Updated Subject',
            'body' => 'Updated body content',
            'priority' => 'HIGH',
        ];

        $revisedTicket = $this->ticketService->reviseTicket($ticket, $revisionData, $this->customer);

        $this->assertEquals('Updated Subject', $revisedTicket->subject);
        $this->assertEquals('Updated body content', $revisedTicket->body);
        $this->assertEquals('HIGH', $revisedTicket->priority);
        $this->assertEquals(2, $revisedTicket->revision_count);
        $this->assertEquals('IN_PROGRESS', $revisedTicket->state);

        Event::assertDispatched(TicketRevised::class, function ($event) use ($revisedTicket) {
            return $event->ticket->id === $revisedTicket->id;
        });
    }

    /** @test */
    public function it_cannot_revise_ticket_beyond_limit()
    {
        $ticket = Ticket::factory()->create([
            'customer_id' => $this->customer->id,
            'revision_count' => 3, // At max limit
            'state' => 'WAITING_CUSTOMER',
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Maximum revision limit reached');

        $this->ticketService->reviseTicket($ticket, ['subject' => 'New'], $this->customer);
    }

    /** @test */
    public function it_cannot_revise_closed_ticket()
    {
        $ticket = Ticket::factory()->create([
            'customer_id' => $this->customer->id,
            'revision_count' => 1,
            'state' => 'CLOSED',
        ]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot revise closed ticket');

        $this->ticketService->reviseTicket($ticket, ['subject' => 'New'], $this->customer);
    }

    /** @test */
    public function it_can_assign_ticket_to_agent()
    {
        $ticket = Ticket::factory()->create([
            'agent_id' => null,
            'state' => 'OPEN',
        ]);

        $assignedTicket = $this->ticketService->assignTicket($ticket, $this->agent);

        $this->assertEquals($this->agent->id, $assignedTicket->agent_id);
        $this->assertEquals('IN_PROGRESS', $assignedTicket->state);
    }

    /** @test */
    public function it_can_reassign_ticket_to_different_agent()
    {
        $agent2 = User::factory()->create(['role' => 'AGENT']);
        
        $ticket = Ticket::factory()->create([
            'agent_id' => $this->agent->id,
            'state' => 'IN_PROGRESS',
        ]);

        $reassignedTicket = $this->ticketService->assignTicket($ticket, $agent2);

        $this->assertEquals($agent2->id, $reassignedTicket->agent_id);
        $this->assertEquals('IN_PROGRESS', $reassignedTicket->state);
    }

    /** @test */
    public function it_can_change_ticket_state()
    {
        Event::fake();

        $ticket = Ticket::factory()->create([
            'state' => 'OPEN',
            'resolved_at' => null,
        ]);

        $updatedTicket = $this->ticketService->changeState($ticket, 'RESOLVED');

        $this->assertEquals('RESOLVED', $updatedTicket->state);
        $this->assertNotNull($updatedTicket->resolved_at);

        Event::assertDispatched(TicketStateChanged::class, function ($event) use ($ticket) {
            return $event->ticket->id === $ticket->id 
                && $event->oldState === 'OPEN' 
                && $event->newState === 'RESOLVED';
        });
    }

    /** @test */
    public function it_cannot_change_to_invalid_state()
    {
        $ticket = Ticket::factory()->create(['state' => 'OPEN']);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid state transition');

        $this->ticketService->changeState($ticket, 'WAITING_CUSTOMER');
    }

    /** @test */
    public function it_can_close_ticket()
    {
        Event::fake();

        $ticket = Ticket::factory()->create([
            'state' => 'RESOLVED',
            'closed_at' => null,
        ]);

        $closedTicket = $this->ticketService->closeTicket($ticket);

        $this->assertEquals('CLOSED', $closedTicket->state);
        $this->assertNotNull($closedTicket->closed_at);

        Event::assertDispatched(TicketStateChanged::class, function ($event) use ($ticket) {
            return $event->ticket->id === $ticket->id 
                && $event->oldState === 'RESOLVED' 
                && $event->newState === 'CLOSED';
        });
    }

    /** @test */
    public function it_can_auto_assign_ticket_to_available_agent()
    {
        // Create agents with different workloads
        $busyAgent = User::factory()->create(['role' => 'AGENT']);
        $availableAgent = User::factory()->create(['role' => 'AGENT']);

        // Give busy agent more tickets
        Ticket::factory()->count(3)->create([
            'agent_id' => $busyAgent->id,
            'state' => 'IN_PROGRESS',
        ]);

        // Give available agent fewer tickets
        Ticket::factory()->count(1)->create([
            'agent_id' => $availableAgent->id,
            'state' => 'IN_PROGRESS',
        ]);

        $ticket = Ticket::factory()->create([
            'agent_id' => null,
            'state' => 'OPEN',
        ]);

        $assignedTicket = $this->ticketService->autoAssignTicket($ticket);

        $this->assertEquals($availableAgent->id, $assignedTicket->agent_id);
        $this->assertEquals('IN_PROGRESS', $assignedTicket->state);
    }

    /** @test */
    public function it_returns_null_when_no_agents_available_for_auto_assignment()
    {
        // No agents in database
        $ticket = Ticket::factory()->create([
            'agent_id' => null,
            'state' => 'OPEN',
        ]);

        $result = $this->ticketService->autoAssignTicket($ticket);

        $this->assertNull($result);
        $this->assertNull($ticket->fresh()->agent_id);
    }

    /** @test */
    public function it_can_get_ticket_metrics()
    {
        // Create tickets with different states
        Ticket::factory()->create(['state' => 'OPEN']);
        Ticket::factory()->create(['state' => 'OPEN']);
        Ticket::factory()->create(['state' => 'IN_PROGRESS']);
        Ticket::factory()->create(['state' => 'RESOLVED']);
        Ticket::factory()->create(['state' => 'CLOSED']);

        $metrics = $this->ticketService->getTicketMetrics();

        $this->assertEquals(5, $metrics['total']);
        $this->assertEquals(2, $metrics['open']);
        $this->assertEquals(1, $metrics['in_progress']);
        $this->assertEquals(1, $metrics['resolved']);
        $this->assertEquals(1, $metrics['closed']);
    }

    /** @test */
    public function it_can_get_agent_workload()
    {
        // Create tickets for agent
        Ticket::factory()->count(2)->create([
            'agent_id' => $this->agent->id,
            'state' => 'IN_PROGRESS',
        ]);

        Ticket::factory()->create([
            'agent_id' => $this->agent->id,
            'state' => 'CLOSED',
        ]);

        $workload = $this->ticketService->getAgentWorkload($this->agent);

        $this->assertEquals(2, $workload['active_tickets']);
        $this->assertEquals(3, $workload['total_tickets']);
    }

    /** @test */
    public function it_can_get_customer_ticket_count()
    {
        Ticket::factory()->count(3)->create(['customer_id' => $this->customer->id]);
        Ticket::factory()->count(2)->create(); // Other customer tickets

        $count = $this->ticketService->getCustomerTicketCount($this->customer);

        $this->assertEquals(3, $count);
    }

    /** @test */
    public function it_marks_first_response_when_agent_responds()
    {
        $ticket = Ticket::factory()->create([
            'first_response_at' => null,
            'state' => 'OPEN',
        ]);

        $this->ticketService->markFirstResponse($ticket);

        $this->assertNotNull($ticket->fresh()->first_response_at);
    }

    /** @test */
    public function it_does_not_overwrite_existing_first_response()
    {
        $originalTime = now()->subHours(2);
        $ticket = Ticket::factory()->create([
            'first_response_at' => $originalTime,
            'state' => 'IN_PROGRESS',
        ]);

        $this->ticketService->markFirstResponse($ticket);

        $this->assertEquals(
            $originalTime->timestamp,
            $ticket->fresh()->first_response_at->timestamp
        );
    }
}
