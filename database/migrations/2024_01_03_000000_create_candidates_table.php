<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline')->nullable();
            $table->text('summary')->nullable();
            $table->string('photo')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->default('Maroc');
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('github_url')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->enum('availability', ['immediate', '1_month', '2_months', '3_months', 'not_available'])->default('immediate');
            $table->date('available_from')->nullable();
            $table->enum('contract_type', ['cdi', 'cdd', 'freelance', 'stage', 'alternance', 'any'])->default('any');
            $table->decimal('salary_min', 10, 2)->nullable();
            $table->decimal('salary_max', 10, 2)->nullable();
            $table->string('salary_currency', 3)->default('MAD');
            $table->enum('salary_period', ['monthly', 'yearly'])->default('monthly');
            $table->boolean('salary_negotiable')->default(true);
            $table->boolean('open_to_relocation')->default(false);
            $table->boolean('remote_work')->default(false);
            $table->enum('privacy_level', ['public', 'restricted', 'hidden', 'anonymous'])->default('public');
            $table->boolean('profile_completed')->default(false);
            $table->integer('profile_completion')->default(0);
            $table->integer('cv_views')->default(0);
            $table->integer('profile_views')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->jsonb('desired_locations')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('availability');
            $table->index('privacy_level');
            $table->index('contract_type');
        });

        Schema::create('cvs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->enum('template', ['modern', 'classic', 'professional'])->default('modern');
            $table->enum('language', ['fr', 'en', 'ar'])->default('fr');
            $table->string('file_path')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_public')->default(true);
            $table->integer('views')->default(0);
            $table->integer('downloads')->default(0);
            $table->timestamp('generated_at')->nullable();
            $table->jsonb('custom_data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('school');
            $table->string('degree')->nullable();
            $table->string('field_of_study')->nullable();
            $table->string('description')->nullable();
            $table->integer('start_year');
            $table->integer('end_year')->nullable();
            $table->boolean('current')->default(false);
            $table->string('grade')->nullable();
            $table->string('location')->nullable();
            $table->timestamps();
        });

        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('company_name');
            $table->string('position');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('current')->default(false);
            $table->string('employment_type')->nullable();
            $table->jsonb('achievements')->nullable();
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->enum('level', ['beginner', 'intermediate', 'advanced', 'expert'])->default('intermediate');
            $table->integer('years')->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'skill_id']);
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->enum('level', ['a1', 'a2', 'b1', 'b2', 'c1', 'c2', 'native'])->default('b2');
            $table->timestamps();
        });

        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('issuer')->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('credential_id')->nullable();
            $table->string('credential_url')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('url')->nullable();
            $table->string('github_url')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('current')->default(false);
            $table->jsonb('technologies')->nullable();
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->nullable();
            $table->string('file_path');
            $table->string('disk')->default('minio');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('certifications');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('candidate_skills');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('experiences');
        Schema::dropIfExists('educations');
        Schema::dropIfExists('cvs');
        Schema::dropIfExists('candidates');
    }
};
