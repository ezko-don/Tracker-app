<?php

namespace Tests\Unit\Models;

use App\Models\Ticket;
use App\Models\User;
use App\Models\MediaRequest;
use App\Models\DesignRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test users
        $this->customer = User::factory()->create(['role' => 'CUSTOMER']);
        $this->agent = User::factory()->create(['role' => 'AGENT']);
        $this->admin = User::factory()->create(['role' => 'ADMIN']);
    }

    /** @test */
    public function it_can_create_a_ticket_with_required_fields()
    {
        $ticket = Ticket::create([
            'uuid' => 'test-uuid-123',
            'subject' => 'Test Ticket',
            'body' => 'This is a test ticket',
            'state' => 'OPEN',
            'priority' => 'NORMAL',
            'ticket_type' => 'GENERAL',
            'category' => 'TECHNICAL',
            'customer_id' => $this->customer->id,
            'revision_count' => 0,
        ]);

        $this->assertDatabaseHas('tickets', [
            'uuid' => 'test-uuid-123',
            'subject' => 'Test Ticket',
            'state' => 'OPEN',
            'customer_id' => $this->customer->id,
        ]);
    }

    /** @test */
    public function it_generates_correct_ticket_number()
    {
        $ticket = Ticket::factory()->create(['id' => 123]);
        
        $this->assertEquals('TKT-000123', $ticket->getTicketNumber());
    }

    /** @test */
    public function it_can_check_if_ticket_can_be_revised()
    {
        // New ticket with 0 revisions
        $ticket = Ticket::factory()->create(['revision_count' => 0]);
        $this->assertTrue($ticket->canBeRevised());

        // Ticket with 2 revisions
        $ticket = Ticket::factory()->create(['revision_count' => 2]);
        $this->assertTrue($ticket->canBeRevised());

        // Ticket with 3 revisions (max limit)
        $ticket = Ticket::factory()->create(['revision_count' => 3]);
        $this->assertFalse($ticket->canBeRevised());

        // Closed ticket cannot be revised
        $ticket = Ticket::factory()->create([
            'revision_count' => 1,
            'state' => 'CLOSED'
        ]);
        $this->assertFalse($ticket->canBeRevised());
    }

    /** @test */
    public function it_can_transition_between_valid_states()
    {
        $ticket = Ticket::factory()->create(['state' => 'OPEN']);

        // Valid transitions from OPEN
        $this->assertTrue($ticket->canTransitionTo('IN_PROGRESS'));
        $this->assertTrue($ticket->canTransitionTo('RESOLVED'));
        $this->assertTrue($ticket->canTransitionTo('CLOSED'));
        $this->assertFalse($ticket->canTransitionTo('WAITING_CUSTOMER'));

        // Test IN_PROGRESS state
        $ticket->update(['state' => 'IN_PROGRESS']);
        $this->assertTrue($ticket->canTransitionTo('WAITING_CUSTOMER'));
        $this->assertTrue($ticket->canTransitionTo('RESOLVED'));
        $this->assertTrue($ticket->canTransitionTo('CLOSED'));
        $this->assertFalse($ticket->canTransitionTo('OPEN'));

        // Test WAITING_CUSTOMER state
        $ticket->update(['state' => 'WAITING_CUSTOMER']);
        $this->assertTrue($ticket->canTransitionTo('IN_PROGRESS'));
        $this->assertTrue($ticket->canTransitionTo('RESOLVED'));
        $this->assertTrue($ticket->canTransitionTo('CLOSED'));
        $this->assertFalse($ticket->canTransitionTo('OPEN'));

        // Test RESOLVED state
        $ticket->update(['state' => 'RESOLVED']);
        $this->assertTrue($ticket->canTransitionTo('CLOSED'));
        $this->assertTrue($ticket->canTransitionTo('IN_PROGRESS')); // Can reopen
        $this->assertFalse($ticket->canTransitionTo('OPEN'));
        $this->assertFalse($ticket->canTransitionTo('WAITING_CUSTOMER'));

        // Test CLOSED state (final state)
        $ticket->update(['state' => 'CLOSED']);
        $this->assertFalse($ticket->canTransitionTo('OPEN'));
        $this->assertFalse($ticket->canTransitionTo('IN_PROGRESS'));
        $this->assertFalse($ticket->canTransitionTo('WAITING_CUSTOMER'));
        $this->assertFalse($ticket->canTransitionTo('RESOLVED'));
    }

    /** @test */
    public function it_can_check_if_ticket_is_overdue()
    {
        // Recent ticket (not overdue)
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(2),
            'state' => 'OPEN'
        ]);
        $this->assertFalse($ticket->isOverdue());

        // Old ticket (overdue)
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(25),
            'state' => 'OPEN'
        ]);
        $this->assertTrue($ticket->isOverdue());

        // Closed ticket is not overdue
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(25),
            'state' => 'CLOSED'
        ]);
        $this->assertFalse($ticket->isOverdue());
    }

    /** @test */
    public function it_can_check_sla_breach_for_first_response()
    {
        // Ticket without first response (breached)
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => null
        ]);
        $this->assertTrue($ticket->isFirstResponseBreached());

        // Ticket with timely first response
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(5),
            'first_response_at' => now()->subHours(3)
        ]);
        $this->assertFalse($ticket->isFirstResponseBreached());

        // Ticket with late first response
        $ticket = Ticket::factory()->create([
            'created_at' => now()->subHours(6),
            'first_response_at' => now()->subHours(1)
        ]);
        $this->assertTrue($ticket->isFirstResponseBreached());
    }

    /** @test */
    public function it_has_correct_relationships()
    {
        $ticket = Ticket::factory()->create([
            'customer_id' => $this->customer->id,
            'agent_id' => $this->agent->id,
        ]);

        // Test customer relationship
        $this->assertInstanceOf(User::class, $ticket->customer);
        $this->assertEquals($this->customer->id, $ticket->customer->id);

        // Test agent relationship
        $this->assertInstanceOf(User::class, $ticket->agent);
        $this->assertEquals($this->agent->id, $ticket->agent->id);
    }

    /** @test */
    public function it_can_have_media_request_relationship()
    {
        $ticket = Ticket::factory()->create(['ticket_type' => 'MEDIA']);
        $mediaRequest = MediaRequest::factory()->create(['ticket_id' => $ticket->id]);

        $this->assertInstanceOf(MediaRequest::class, $ticket->mediaRequest);
        $this->assertEquals($mediaRequest->id, $ticket->mediaRequest->id);
    }

    /** @test */
    public function it_can_have_design_request_relationship()
    {
        $ticket = Ticket::factory()->create(['ticket_type' => 'DESIGN']);
        $designRequest = DesignRequest::factory()->create(['ticket_id' => $ticket->id]);

        $this->assertInstanceOf(DesignRequest::class, $ticket->designRequest);
        $this->assertEquals($designRequest->id, $ticket->designRequest->id);
    }

    /** @test */
    public function it_can_scope_by_state()
    {
        Ticket::factory()->create(['state' => 'OPEN']);
        Ticket::factory()->create(['state' => 'OPEN']);
        Ticket::factory()->create(['state' => 'CLOSED']);

        $openTickets = Ticket::open()->get();
        $closedTickets = Ticket::closed()->get();

        $this->assertCount(2, $openTickets);
        $this->assertCount(1, $closedTickets);
    }

    /** @test */
    public function it_can_scope_by_priority()
    {
        Ticket::factory()->create(['priority' => 'HIGH']);
        Ticket::factory()->create(['priority' => 'HIGH']);
        Ticket::factory()->create(['priority' => 'NORMAL']);

        $highPriorityTickets = Ticket::highPriority()->get();
        $this->assertCount(2, $highPriorityTickets);
    }

    /** @test */
    public function it_can_scope_overdue_tickets()
    {
        // Create overdue ticket
        Ticket::factory()->create([
            'created_at' => now()->subHours(25),
            'state' => 'OPEN'
        ]);

        // Create recent ticket
        Ticket::factory()->create([
            'created_at' => now()->subHours(2),
            'state' => 'OPEN'
        ]);

        $overdueTickets = Ticket::overdue()->get();
        $this->assertCount(1, $overdueTickets);
    }

    /** @test */
    public function it_can_scope_by_customer()
    {
        $customer1 = User::factory()->create(['role' => 'CUSTOMER']);
        $customer2 = User::factory()->create(['role' => 'CUSTOMER']);

        Ticket::factory()->create(['customer_id' => $customer1->id]);
        Ticket::factory()->create(['customer_id' => $customer1->id]);
        Ticket::factory()->create(['customer_id' => $customer2->id]);

        $customer1Tickets = Ticket::forCustomer($customer1->id)->get();
        $this->assertCount(2, $customer1Tickets);
    }

    /** @test */
    public function it_can_scope_by_agent()
    {
        $agent1 = User::factory()->create(['role' => 'AGENT']);
        $agent2 = User::factory()->create(['role' => 'AGENT']);

        Ticket::factory()->create(['agent_id' => $agent1->id]);
        Ticket::factory()->create(['agent_id' => $agent1->id]);
        Ticket::factory()->create(['agent_id' => $agent2->id]);

        $agent1Tickets = Ticket::forAgent($agent1->id)->get();
        $this->assertCount(2, $agent1Tickets);
    }

    /** @test */
    public function it_can_scope_unassigned_tickets()
    {
        Ticket::factory()->create(['agent_id' => null]);
        Ticket::factory()->create(['agent_id' => null]);
        Ticket::factory()->create(['agent_id' => $this->agent->id]);

        $unassignedTickets = Ticket::unassigned()->get();
        $this->assertCount(2, $unassignedTickets);
    }

    /** @test */
    public function it_can_increment_revision_count()
    {
        $ticket = Ticket::factory()->create(['revision_count' => 0]);
        
        $ticket->incrementRevisionCount();
        
        $this->assertEquals(1, $ticket->fresh()->revision_count);
    }

    /** @test */
    public function it_can_mark_first_response()
    {
        $ticket = Ticket::factory()->create(['first_response_at' => null]);
        
        $ticket->markFirstResponse();
        
        $this->assertNotNull($ticket->fresh()->first_response_at);
    }

    /** @test */
    public function it_can_resolve_ticket()
    {
        $ticket = Ticket::factory()->create([
            'state' => 'IN_PROGRESS',
            'resolved_at' => null
        ]);
        
        $ticket->resolve();
        
        $freshTicket = $ticket->fresh();
        $this->assertEquals('RESOLVED', $freshTicket->state);
        $this->assertNotNull($freshTicket->resolved_at);
    }

    /** @test */
    public function it_can_close_ticket()
    {
        $ticket = Ticket::factory()->create([
            'state' => 'RESOLVED',
            'closed_at' => null
        ]);
        
        $ticket->close();
        
        $freshTicket = $ticket->fresh();
        $this->assertEquals('CLOSED', $freshTicket->state);
        $this->assertNotNull($freshTicket->closed_at);
    }
}
