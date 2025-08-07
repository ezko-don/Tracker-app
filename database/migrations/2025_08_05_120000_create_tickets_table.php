<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->string('subject');
            $table->text('body');
            $table->enum('status', ['OPEN', 'IN_PROGRESS', 'WAITING_CUSTOMER', 'RESOLVED', 'CLOSED'])->default('OPEN');
            $table->enum('priority', ['LOW', 'NORMAL', 'HIGH', 'URGENT'])->default('NORMAL');
            $table->enum('category', ['GENERAL', 'TECHNICAL', 'MEDIA', 'DESIGN'])->default('GENERAL');
            $table->enum('ticket_type', ['GENERAL', 'MEDIA', 'DESIGN'])->default('GENERAL');
            
            // User relationships
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('agent_id')->nullable()->constrained('users')->onDelete('set null');
            
            // SLA tracking
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->boolean('sla_breached')->default(false);
            $table->timestamp('sla_breach_at')->nullable();
            
            // Revision tracking
            $table->integer('revision_count')->default(0);
            $table->boolean('revisions_exceeded')->default(false);
            
            // Rush handling
            $table->boolean('is_rush')->default(false);
            $table->text('rush_reason')->nullable();
            
            // Email tracking
            $table->string('email_thread_id')->nullable();
            $table->json('email_metadata')->nullable();
            
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['status', 'priority']);
            $table->index(['customer_id', 'status']);
            $table->index(['agent_id', 'status']);
            $table->index(['created_at', 'status']);
            $table->index('ticket_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
