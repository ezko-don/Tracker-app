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
        Schema::create('ticket_threads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->string('sender_email');
            $table->longText('body_html')->nullable();
            $table->longText('body_text');
            $table->boolean('is_internal')->default(false);
            $table->json('headers')->nullable(); // Email headers for parsing
            $table->timestamps();
            
            $table->index(['ticket_id', 'created_at']);
            $table->index(['sender_email', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_threads');
    }
};
