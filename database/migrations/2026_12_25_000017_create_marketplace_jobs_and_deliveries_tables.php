<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feature 14 (part 1): designer marketplace jobs and deliverables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('designer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 150);
            $table->string('category', 60)->default('Logo & Identity');
            $table->text('description');
            $table->unsignedInteger('budget')->default(1000); // BDT
            $table->date('deadline')->nullable();
            $table->string('reference_path')->nullable();
            $table->string('status', 30)->default('open'); // open|in_progress|delivered|revision_requested|approved|disputed|cancelled
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('job_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('marketplace_jobs')->cascadeOnDelete();
            $table->foreignId('designer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->string('file_path')->nullable();
            $table->text('revision_note')->nullable();
            $table->string('status', 30)->default('submitted'); // submitted|approved|revision_requested
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_deliveries');
        Schema::dropIfExists('marketplace_jobs');
    }
};
