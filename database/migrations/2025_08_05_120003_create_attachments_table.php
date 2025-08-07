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
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('filename');
            $table->string('original_filename');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('path');
            $table->string('disk')->default('local');
            $table->morphs('attachable'); // polymorphic relation (automatically creates index)
            $table->boolean('is_quarantined')->default(false);
            $table->timestamp('scanned_at')->nullable();
            $table->timestamps();
            
            // Only add additional indexes that aren't automatically created
            $table->index(['mime_type', 'created_at']);
            $table->index(['is_quarantined', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
