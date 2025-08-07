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
        Schema::create('design_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->string('deliverable_type'); // Logo, Flyer, Banner, Infographic, UI Mock-up, Slide-deck, Other
            $table->string('size_format')->nullable();
            $table->string('style_guide_path')->nullable();
            $table->json('color_palette_json')->nullable();
            $table->longText('copy_text')->nullable();
            $table->boolean('stock_license_needed')->default(false);
            $table->date('deadline');
            $table->enum('priority_override', ['STANDARD', 'RUSH'])->default('STANDARD');
            $table->timestamps();
            
            $table->index(['deadline', 'created_at']);
            $table->index(['deliverable_type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('design_requests');
    }
};
