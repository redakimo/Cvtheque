<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Import de CV en attente de validation par le candidat.
        // Données temporaires : supprimées après confirmation ou au bout de 24 h.
        Schema::create('cv_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['pending', 'processing', 'done', 'failed'])->default('pending');
            $table->enum('parser', ['ai', 'keywords'])->nullable();
            $table->boolean('ai_consent')->default(false);
            $table->string('original_filename');
            $table->string('mime_type', 120);
            $table->string('file_path')->nullable();
            $table->jsonb('result')->nullable();
            $table->string('notice')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_imports');
    }
};
