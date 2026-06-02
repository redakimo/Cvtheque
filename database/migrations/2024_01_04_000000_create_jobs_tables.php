<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $table->integer('order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('job_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recruiter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->text('benefits')->nullable();
            $table->string('location')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->default('Maroc');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('remote')->default(false);
            $table->enum('remote_type', ['full_remote', 'hybrid', 'on_site'])->default('on_site');
            $table->enum('contract_type', ['cdi', 'cdd', 'freelance', 'stage', 'alternance'])->default('cdi');
            $table->enum('experience_level', ['junior', 'mid', 'senior', 'lead', 'any'])->default('any');
            $table->integer('experience_years_min')->nullable();
            $table->integer('experience_years_max')->nullable();
            $table->string('education_level')->nullable();
            $table->decimal('salary_min', 10, 2)->nullable();
            $table->decimal('salary_max', 10, 2)->nullable();
            $table->string('salary_currency', 3)->default('MAD');
            $table->enum('salary_period', ['monthly', 'yearly'])->default('monthly');
            $table->boolean('salary_visible')->default(false);
            $table->enum('status', ['draft', 'pending', 'published', 'expired', 'archived'])->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->integer('positions')->default(1);
            $table->integer('views')->default(0);
            $table->integer('applications_count')->default(0);
            $table->boolean('is_urgent')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->jsonb('languages_required')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('contract_type');
            $table->index('city');
            $table->index('published_at');
        });

        Schema::create('job_offer_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->boolean('required')->default(true);
            $table->timestamps();

            $table->unique(['job_offer_id', 'skill_id']);
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_offer_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['candidate_id', 'job_offer_id']);
        });

        Schema::create('saved_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recruiter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['recruiter_id', 'candidate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_candidates');
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('job_offer_skills');
        Schema::dropIfExists('job_offers');
        Schema::dropIfExists('job_categories');
    }
};
