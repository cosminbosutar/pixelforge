<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Create the generation and webhook event records. */
    public function up(): void
    {
        Schema::create('generations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider_id')->nullable()->unique();
            $table->text('prompt');
            $table->string('size');
            $table->string('quality');
            $table->json('reference_images');
            $table->string('status')->default('queued');
            $table->unsignedBigInteger('estimated_nanos');
            $table->unsignedBigInteger('provider_nanos')->nullable();
            $table->unsignedBigInteger('charged_nanos')->nullable();
            $table->json('usage')->nullable();
            $table->json('rates')->nullable();
            $table->text('image_url')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pixelforge_events', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->timestamps();
        });
    }

    /** Drop the generation and event tables. */
    public function down(): void
    {
        Schema::dropIfExists('pixelforge_events');
        Schema::dropIfExists('generations');
    }
};
