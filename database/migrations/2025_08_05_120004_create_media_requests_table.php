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
        Schema::create('media_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->onDelete('cascade');
            $table->string('campaign_name', 120);
            $table->json('assets_json'); // Video, Photo, GIF, Audio, Live-stream, Other
            $table->json('platforms_json'); // Instagram, TikTok, Facebook, YouTube, Website, Print, Other
            $table->text('dimensions')->nullable();
            $table->string('aspect_ratio')->nullable();
            $table->integer('duration')->nullable(); // seconds
            $table->string('guidelines_url')->nullable();
            $table->date('deadline');
            $table->decimal('budget', 10, 2)->nullable();
            $table->timestamps();
            
            $table->index(['deadline', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_requests');
    }
};
