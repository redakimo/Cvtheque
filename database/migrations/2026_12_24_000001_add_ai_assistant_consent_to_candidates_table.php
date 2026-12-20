<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            // Accord du candidat pour que l'assistant des recruteurs analyse son profil
            $table->boolean('ai_assistant_consent')->default(false)->after('privacy_level');
            $table->timestamp('ai_assistant_consent_at')->nullable()->after('ai_assistant_consent');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn(['ai_assistant_consent', 'ai_assistant_consent_at']);
        });
    }
};
