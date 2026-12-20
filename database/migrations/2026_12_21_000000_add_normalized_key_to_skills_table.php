<?php

use App\Support\SkillCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clé normalisée des compétences et fusion des doublons
 * (« TailwindCSS » / « Tailwind CSS », « Postgres » / « PostgreSQL »…).
 * Les liens des doublons vers les candidats et les offres sont reportés sur la
 * compétence conservée, sans créer de doublon dans les tables pivot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table) {
            $table->string('normalized_key')->nullable()->after('name');
        });

        DB::transaction(function () {
            $groups = [];
            foreach (DB::table('skills')->orderBy('id')->get(['id', 'name']) as $skill) {
                $canonical = SkillCatalog::canonicalName($skill->name);
                $groups[SkillCatalog::key($canonical)][] = ['id' => $skill->id, 'name' => $skill->name, 'canonical' => $canonical];
            }

            foreach ($groups as $key => $skills) {
                // On garde la ligne qui porte déjà le nom canonique, sinon la plus ancienne
                $keep = collect($skills)->firstWhere(fn ($s) => $s['name'] === $s['canonical']) ?? $skills[0];

                foreach ($skills as $duplicate) {
                    if ($duplicate['id'] === $keep['id']) {
                        continue;
                    }
                    foreach (['candidate_skills' => 'candidate_id', 'job_offer_skills' => 'job_offer_id'] as $pivot => $owner) {
                        // Le propriétaire a déjà la compétence conservée : on supprime le lien en double
                        DB::table($pivot)->where('skill_id', $duplicate['id'])
                            ->whereIn($owner, DB::table($pivot)->where('skill_id', $keep['id'])->select($owner))
                            ->delete();
                        DB::table($pivot)->where('skill_id', $duplicate['id'])->update(['skill_id' => $keep['id']]);
                    }
                    DB::table('skills')->where('id', $duplicate['id'])->delete();
                }

                DB::table('skills')->where('id', $keep['id'])->update([
                    'name' => $keep['canonical'],
                    'normalized_key' => $key,
                ]);
            }
        });

        Schema::table('skills', function (Blueprint $table) {
            $table->unique('normalized_key');
        });
    }

    public function down(): void
    {
        // Les doublons fusionnés ne sont pas recréés
        Schema::table('skills', function (Blueprint $table) {
            $table->dropUnique(['normalized_key']);
            $table->dropColumn('normalized_key');
        });
    }
};
