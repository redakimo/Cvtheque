<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attributs complémentaires du parcours du candidat, saisis depuis son profil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('educations', function (Blueprint $table) {
            // Niveau du diplôme (bac, bac+2… doctorat), comparable au niveau demandé par les offres
            $table->string('level', 20)->nullable()->after('degree');
        });

        Schema::table('experiences', function (Blueprint $table) {
            $table->string('sector', 100)->nullable()->after('company_name');
        });

        Schema::table('certifications', function (Blueprint $table) {
            // certification (examen, accréditation) ou formation (cours, stage de formation continue)
            $table->string('kind', 20)->default('certification')->after('candidate_id');
            $table->unsignedInteger('duration_hours')->nullable()->after('expires_at');
            $table->text('description')->nullable()->after('credential_url');
        });
    }

    public function down(): void
    {
        Schema::table('educations', fn (Blueprint $table) => $table->dropColumn('level'));
        Schema::table('experiences', fn (Blueprint $table) => $table->dropColumn('sector'));
        Schema::table('certifications', fn (Blueprint $table) => $table->dropColumn(['kind', 'duration_hours', 'description']));
    }
};
