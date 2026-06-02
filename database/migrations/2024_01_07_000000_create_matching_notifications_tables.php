<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matching_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_offer_id')->constrained()->cascadeOnDelete();
            $table->integer('total_score');
            $table->integer('skills_score')->nullable();
            $table->integer('experience_score')->nullable();
            $table->integer('location_score')->nullable();
            $table->integer('availability_score')->nullable();
            $table->integer('salary_score')->nullable();
            $table->jsonb('details')->nullable();
            $table->timestamp('computed_at');
            $table->timestamps();

            $table->unique(['candidate_id', 'job_offer_id']);
            $table->index('total_score');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gdpr_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['export', 'deletion', 'rectification'])->default('export');
            $table->enum('status', ['pending', 'processing', 'completed', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cv_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cv_id')->constrained()->cascadeOnDelete();
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('viewer_type')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('viewed_at');
            $table->timestamps();

            $table->index(['cv_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_views');
        Schema::dropIfExists('gdpr_requests');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('matching_scores');
    }
};
