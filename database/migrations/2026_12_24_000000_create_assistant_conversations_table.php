<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assistant_conversations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('audience', 20); // candidate | recruiter
            $table->string('title')->nullable();
            // Historique complet au format de l'API (blocs de réflexion et d'outils
            // compris), renvoyé à l'identique à chaque appel : on n'y fait qu'ajouter.
            $table->json('api_messages');
            // Ce qui est affiché à l'utilisateur
            $table->json('transcript');
            $table->string('status', 20)->default('idle'); // idle | processing | failed
            $table->string('error')->nullable();
            $table->timestamp('consent_at');
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'audience']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_conversations');
    }
};
