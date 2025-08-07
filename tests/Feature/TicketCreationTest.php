<?php

namespace Tests\Feature;

use App\Events\TicketCreated;
use App\Models\Ticket;
use App\Models\User;
use App\Models\MediaRequest;
use App\Models\DesignRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketCreationTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $agent;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test users
        $this->customer = User::factory()->create(['role' => 'CUSTOMER']);
        $this->agent = User::factory()->create(['role' => 'AGENT']);
        $this->admin = User::factory()->create(['role' => 'ADMIN']);
        
        Storage::fake('public');
    }

    /** @test */
    public function customer_can_create_general_ticket_via_web()
    {
        Event::fake();

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Test Support Request',
                'body' => 'I need help with my account',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
            ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('tickets', [
            'subject' => 'Test Support Request',
            'body' => 'I need help with my account',
            'priority' => 'NORMAL',
            'category' => 'TECHNICAL',
            'ticket_type' => 'GENERAL',
            'customer_id' => $this->customer->id,
            'state' => 'OPEN',
            'revision_count' => 0,
        ]);

        Event::assertDispatched(TicketCreated::class);
    }

    /** @test */
    public function customer_can_create_media_request_via_web()
    {
        Event::fake();

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Campaign Assets Needed',
                'body' => 'Need social media assets for summer campaign',
                'priority' => 'HIGH',
                'category' => 'MEDIA',
                'ticket_type' => 'MEDIA',
                'campaign_name' => 'Summer Sale 2024',
                'assets_needed' => ['banner', 'social_post'],
                'platforms' => ['facebook', 'instagram'],
                'dimensions' => '1200x628',
                'deadline' => now()->addDays(7)->toDateString(),
                'budget' => 5000.00,
            ]);

        $response->assertRedirect();
        
        $ticket = Ticket::where('subject', 'Campaign Assets Needed')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('MEDIA', $ticket->ticket_type);
        
        $this->assertDatabaseHas('media_requests', [
            'ticket_id' => $ticket->id,
            'campaign_name' => 'Summer Sale 2024',
            'budget' => 5000.00,
        ]);

        Event::assertDispatched(TicketCreated::class);
    }

    /** @test */
    public function customer_can_create_design_request_via_web()
    {
        Event::fake();

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Logo Design Request',
                'body' => 'Need a new company logo',
                'priority' => 'NORMAL',
                'category' => 'DESIGN',
                'ticket_type' => 'DESIGN',
                'deliverable_type' => 'LOGO',
                'size_format' => 'Vector (SVG, AI)',
                'color_palette' => ['#FF0000', '#00FF00', '#0000FF'],
                'copy_text' => 'Acme Corp',
                'deadline' => now()->addDays(5)->toDateString(),
            ]);

        $response->assertRedirect();
        
        $ticket = Ticket::where('subject', 'Logo Design Request')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('DESIGN', $ticket->ticket_type);
        
        $this->assertDatabaseHas('design_requests', [
            'ticket_id' => $ticket->id,
            'deliverable_type' => 'LOGO',
            'copy_text' => 'Acme Corp',
        ]);

        Event::assertDispatched(TicketCreated::class);
    }

    /** @test */
    public function customer_can_create_ticket_with_file_attachments()
    {
        $file = UploadedFile::fake()->image('screenshot.jpg', 800, 600);

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Bug Report with Screenshot',
                'body' => 'Found a bug, see attached screenshot',
                'priority' => 'HIGH',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
                'attachments' => [$file],
            ]);

        $response->assertRedirect();
        
        $ticket = Ticket::where('subject', 'Bug Report with Screenshot')->first();
        $this->assertNotNull($ticket);
        
        $this->assertDatabaseHas('attachments', [
            'attachable_type' => Ticket::class,
            'attachable_id' => $ticket->id,
            'original_filename' => 'screenshot.jpg',
        ]);

        Storage::disk('public')->assertExists('attachments/' . $file->hashName());
    }

    /** @test */
    public function ticket_creation_validates_required_fields()
    {
        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'body' => 'Missing subject',
                'priority' => 'NORMAL',
            ]);

        $response->assertSessionHasErrors(['subject', 'category', 'ticket_type']);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function ticket_creation_validates_priority_values()
    {
        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Test Ticket',
                'body' => 'Test body',
                'priority' => 'INVALID_PRIORITY',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
            ]);

        $response->assertSessionHasErrors(['priority']);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function media_request_validates_required_fields()
    {
        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Media Request',
                'body' => 'Need assets',
                'priority' => 'NORMAL',
                'category' => 'MEDIA',
                'ticket_type' => 'MEDIA',
                // Missing required media fields
            ]);

        $response->assertSessionHasErrors(['campaign_name', 'assets_needed']);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function design_request_validates_required_fields()
    {
        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Design Request',
                'body' => 'Need design',
                'priority' => 'NORMAL',
                'category' => 'DESIGN',
                'ticket_type' => 'DESIGN',
                // Missing required design fields
            ]);

        $response->assertSessionHasErrors(['deliverable_type', 'size_format']);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function guest_cannot_create_ticket()
    {
        $response = $this->post('/tickets', [
            'subject' => 'Test Ticket',
            'body' => 'Test body',
            'priority' => 'NORMAL',
            'category' => 'TECHNICAL',
            'ticket_type' => 'GENERAL',
        ]);

        $response->assertRedirect('/login');
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function customer_can_create_ticket_via_api()
    {
        Event::fake();
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/tickets', [
            'subject' => 'API Test Ticket',
            'body' => 'Created via API',
            'priority' => 'NORMAL',
            'category' => 'TECHNICAL',
            'ticket_type' => 'GENERAL',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'uuid',
                    'subject',
                    'body',
                    'state',
                    'priority',
                    'ticket_number',
                    'created_at',
                ]
            ]);

        $this->assertDatabaseHas('tickets', [
            'subject' => 'API Test Ticket',
            'customer_id' => $this->customer->id,
        ]);

        Event::assertDispatched(TicketCreated::class);
    }

    /** @test */
    public function api_validates_ticket_creation_data()
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/tickets', [
            'body' => 'Missing subject',
            'priority' => 'INVALID',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['subject', 'priority', 'category', 'ticket_type']);
    }

    /** @test */
    public function api_requires_authentication_for_ticket_creation()
    {
        $response = $this->postJson('/api/v1/tickets', [
            'subject' => 'Test Ticket',
            'body' => 'Test body',
            'priority' => 'NORMAL',
            'category' => 'TECHNICAL',
            'ticket_type' => 'GENERAL',
        ]);

        $response->assertStatus(401);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function agent_cannot_create_ticket_on_behalf_of_customer_without_permission()
    {
        $response = $this->actingAs($this->agent)
            ->post('/tickets', [
                'subject' => 'Agent Created Ticket',
                'body' => 'Created by agent',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
                'customer_id' => $this->customer->id,
            ]);

        // Should create ticket for the agent themselves, not the specified customer
        $ticket = Ticket::where('subject', 'Agent Created Ticket')->first();
        $this->assertNotNull($ticket);
        $this->assertEquals($this->agent->id, $ticket->customer_id);
    }

    /** @test */
    public function admin_can_create_ticket_on_behalf_of_customer()
    {
        $response = $this->actingAs($this->admin)
            ->post('/tickets', [
                'subject' => 'Admin Created Ticket',
                'body' => 'Created by admin for customer',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
                'customer_id' => $this->customer->id,
            ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('tickets', [
            'subject' => 'Admin Created Ticket',
            'customer_id' => $this->customer->id,
        ]);
    }

    /** @test */
    public function ticket_creation_generates_unique_uuid()
    {
        $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'First Ticket',
                'body' => 'First ticket body',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
            ]);

        $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Second Ticket',
                'body' => 'Second ticket body',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
            ]);

        $tickets = Ticket::all();
        $this->assertCount(2, $tickets);
        $this->assertNotEquals($tickets[0]->uuid, $tickets[1]->uuid);
        $this->assertNotNull($tickets[0]->uuid);
        $this->assertNotNull($tickets[1]->uuid);
    }

    /** @test */
    public function ticket_creation_sets_correct_initial_state()
    {
        $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'New Ticket',
                'body' => 'New ticket body',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
            ]);

        $ticket = Ticket::where('subject', 'New Ticket')->first();
        
        $this->assertEquals('OPEN', $ticket->state);
        $this->assertEquals(0, $ticket->revision_count);
        $this->assertNull($ticket->agent_id);
        $this->assertNull($ticket->first_response_at);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);
    }

    /** @test */
    public function ticket_creation_handles_file_upload_errors_gracefully()
    {
        $invalidFile = UploadedFile::fake()->create('document.exe', 1000); // Executable file

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Ticket with Invalid File',
                'body' => 'Trying to upload invalid file',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
                'attachments' => [$invalidFile],
            ]);

        $response->assertSessionHasErrors(['attachments.0']);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function ticket_creation_respects_file_size_limits()
    {
        $largeFile = UploadedFile::fake()->create('large.pdf', 11000); // 11MB file

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Ticket with Large File',
                'body' => 'Trying to upload large file',
                'priority' => 'NORMAL',
                'category' => 'TECHNICAL',
                'ticket_type' => 'GENERAL',
                'attachments' => [$largeFile],
            ]);

        $response->assertSessionHasErrors(['attachments.0']);
        $this->assertEquals(0, Ticket::count());
    }

    /** @test */
    public function rush_priority_tickets_get_special_handling()
    {
        Event::fake();

        $response = $this->actingAs($this->customer)
            ->post('/tickets', [
                'subject' => 'Rush Design Request',
                'body' => 'Need this ASAP',
                'priority' => 'RUSH',
                'category' => 'DESIGN',
                'ticket_type' => 'DESIGN',
                'deliverable_type' => 'BANNER',
                'size_format' => '1200x628',
                'deadline' => now()->addHours(4)->toDateString(),
            ]);

        $response->assertRedirect();
        
        $ticket = Ticket::where('priority', 'RUSH')->first();
        $this->assertNotNull($ticket);
        
        // Rush tickets should trigger immediate notification
        Event::assertDispatched(TicketCreated::class, function ($event) use ($ticket) {
            return $event->ticket->id === $ticket->id && $event->ticket->priority === 'RUSH';
        });
    }
}
