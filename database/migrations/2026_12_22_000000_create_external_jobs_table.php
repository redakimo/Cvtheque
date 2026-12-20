<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30);
            $table->string('external_id', 100);
            $table->string('title');
            $table->string('company')->nullable();
            $table->string('location')->nullable();
            $table->boolean('remote')->default(false);
            $table->string('contract_type', 50)->nullable();
            $table->string('salary', 100)->nullable();
            // Extrait court en texte brut : l'annonce complète reste sur le site d'origine
            $table->text('excerpt')->nullable();
            $table->string('url', 1000);
            // Clés normalisées des compétences repérées dans l'annonce
            $table->json('skill_keys')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index('published_at');
            $table->index('fetched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_jobs');
    }
};
