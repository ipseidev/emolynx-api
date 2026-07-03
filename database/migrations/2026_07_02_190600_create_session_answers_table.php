<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Réponses génériques du rituel (tout sauf R) : une ligne par option sélectionnée.
// option_key est TOUJOURS un token de vocabulaire contrôlé — JAMAIS de texte libre (§5/G3).
// Steps contemplatifs (T/A) → aucune ligne. « Autre » → option_key='autre' (un token, pas du texte).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_answers', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id');
            $table->string('phase');        // before | after
            $table->string('step_key');     // state | breath | resource | resource-felt | seen | deposit
            $table->string('option_key');   // token de vocabulaire contrôlé

            $table->foreign('session_id')->references('id')->on('sessions_journal')->cascadeOnDelete();
            $table->unique(['session_id', 'phase', 'step_key', 'option_key']);
        });

        DB::statement("ALTER TABLE session_answers ADD CONSTRAINT session_answers_phase_chk CHECK (phase IN ('before','after'))");

        // Backstop DB (défense en profondeur, G3) : miroir de l'allow-list App\Support\QuestionnaireVocabulary.
        // Même si un futur writer contournait la validation applicative, la base refuse tout token hors vocabulaire.
        DB::statement("ALTER TABLE session_answers ADD CONSTRAINT session_answers_step_chk CHECK (step_key IN ('state','breath','resource','deposit','seen','resource-felt'))");
        DB::statement("ALTER TABLE session_answers ADD CONSTRAINT session_answers_option_chk CHECK (option_key IN (
            'autre','rapide','superficielle','bloquee','normale','calme','profonde',
            'confiance','patience','courage','lacher-prise','confiance-corporelle',
            'tension','inquietude','rumination','emotion-difficile','mauvaise-journee','conflit','charge-mentale','fatigue','attente',
            'plus-lente','plus-profonde','plus-reguliere','inchangee',
            'paysage','couleur','sensation','emotion','son',
            'serenite','legerete','energie','espoir'
        ))");
    }

    public function down(): void
    {
        Schema::dropIfExists('session_answers');
    }
};
