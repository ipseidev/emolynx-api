<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Cohort;
use App\Models\DashboardPeriod;
use App\Models\EffectivenessFact;
use App\Models\JoinCode;
use App\Models\Org;
use App\Models\OrgAdmin;
use App\Models\OrgSeatUsage;
use App\Models\Session;
use App\Models\SessionAnswer;
use App\Models\SessionState;
use App\Models\Structure;
use App\Models\UsageFact;
use App\Services\Aggregation\AggregationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Données de DÉMO pour visualiser la console Filament « plein » (dev only — jamais en prod).
 *   ./vendor/bin/sail artisan db:seed --class=DemoSeeder
 *
 * Crée une org réaliste avec assez de comptes/séances pour franchir TOUS les seuils d'anonymat
 * (min_n, plancher de population, n_eff/min_pairs) → aucun widget ne tombe en « données insuffisantes ».
 * Tout est daté dans le MOIS COURANT pour être la dernière période calculée (celle qu'affichent les widgets).
 */
class DemoSeeder extends Seeder
{
    private const ADMIN_EMAIL = 'demo@emolynx.test';

    private const ADMIN_PASSWORD = 'password';

    private const ORG_NAME = 'Résidence Les Tilleuls (démo)';

    private const N_ACCOUNTS = 50;

    /** @var string[] Émotions R (miroir QuestionnaireVocabulary::EMOTIONS). */
    private const EMOTIONS = ['stresse', 'fatigue', 'agite', 'triste', 'anxieux'];

    private const AUDIO_TYPES = ['hypnose', 'voyage-therapeutique'];

    // Buckets pondérés vers l'après-midi / soir, un peu de matin, rarement la nuit (réaliste).
    private const TIME_BUCKETS = ['matin', 'matin', 'apresmidi', 'apresmidi', 'apresmidi', 'soir', 'soir', 'soir', 'nuit'];

    private const RESOURCES = ['calme', 'confiance', 'patience', 'courage', 'lacher-prise'];

    private const DEPOSITS = ['tension', 'inquietude', 'rumination', 'charge-mentale', 'fatigue', 'mauvaise-journee'];

    private const RESOURCE_FELT = ['calme', 'serenite', 'legerete', 'confiance', 'energie', 'espoir'];

    private const AFTER_BREATH = ['plus-lente', 'plus-profonde', 'plus-reguliere', 'inchangee'];

    public function run(): void
    {
        mt_srand(42); // reproductible

        $this->purgePrevious();

        $org = Org::forceCreate([
            'legal_name' => self::ORG_NAME,
            'billing_email' => 'direction@tilleuls.example',
            'licensed_seats' => 60,
            'plan' => 'active',
            'active_window_days' => 60,
            'declared_headcount' => 120,
        ]);

        $sites = collect(['Unité Les Chênes', 'Unité Les Érables', 'Unité Les Peupliers'])
            ->map(fn ($name) => Structure::forceCreate(['org_id' => $org->id, 'display_name' => $name]))
            ->values();

        $cohorts = collect(['Équipe de jour', 'Équipe de nuit'])
            ->map(fn ($label) => Cohort::forceCreate([
                'org_id' => $org->id, 'structure_id' => $sites[0]->id, 'label' => $label,
            ]))
            ->values();

        $admin = OrgAdmin::forceCreate([
            'org_id' => $org->id,
            'email' => self::ADMIN_EMAIL,
            'name' => 'Directrice (démo)',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make(self::ADMIN_PASSWORD),
        ]);

        JoinCode::forceCreate([
            'org_id' => $org->id, 'structure_id' => $sites[0]->id,
            'code' => 'TILLEULS', 'label' => 'Affiche accueil', 'status' => 'active',
        ]);

        // Fenêtre du mois COURANT (borne haute = aujourd'hui) → période « dernière » et cohérente avec l'horloge.
        $monthStart = now()->startOfMonth();
        $maxOffset = max(0, now()->day - 1);

        $sessionCount = 0;
        for ($i = 0; $i < self::N_ACCOUNTS; $i++) {
            $site = $sites[$i % $sites->count()];
            $emotion = self::EMOTIONS[$i % count(self::EMOTIONS)]; // 10 comptes/émotion → chaque cellule publie
            $cohortId = ($site->id === $sites[0]->id) ? $cohorts[$i % 2]->id : null;

            $account = Account::forceCreate([
                'pseudonym' => 'demo-'.($i + 1),
                'org_id' => $org->id,
                'structure_id' => $site->id,
                'cohort_id' => $cohortId,
                'status' => 'active',
                'last_active_on' => now()->toDateString(), // dans la fenêtre de sièges quelle que soit l'horloge
            ]);

            $nSessions = mt_rand(2, 6);
            for ($j = 0; $j < $nSessions; $j++) {
                $occurredOn = $monthStart->copy()->addDays(mt_rand(0, $maxOffset))->toDateString();

                $session = Session::forceCreate([
                    'account_id' => $account->id,
                    'audio_type' => self::AUDIO_TYPES[mt_rand(0, 1)],
                    'questionnaire_version' => 1,
                    'occurred_on' => $occurredOn,
                    'time_bucket' => self::TIME_BUCKETS[array_rand(self::TIME_BUCKETS)],
                ]);

                [$before, $after] = $this->intensities();
                SessionState::create([
                    'session_id' => $session->id,
                    'emotion_id' => $emotion,
                    'intensity_before' => $before,
                    'intensity_after' => $after,
                ]);

                $this->answers($session->id);
                $sessionCount++;
            }
        }

        // Agrégats du mois courant (rôle app → écrit les faits) + compteur de sièges honnête.
        $period = (new AggregationService)->recompute('month', $monthStart);

        OrgSeatUsage::updateOrCreate(
            ['org_id' => $org->id],
            ['as_of' => now()->toDateString(), 'seats_used' => self::N_ACCOUNTS, 'licensed_seats' => $org->licensed_seats],
        );

        $this->command?->info('— Démo Emolynx prête —');
        $this->command?->line("Org        : {$org->legal_name}");
        $this->command?->line('Comptes    : '.self::N_ACCOUNTS." · Séances : {$sessionCount} · Période : {$period->period_start}");
        $this->command?->line('Console    : http://localhost/org');
        $this->command?->line('Login      : '.self::ADMIN_EMAIL.' / '.self::ADMIN_PASSWORD);
    }

    /** Avant élevé, après globalement plus bas (≈78 % mieux, 15 % pareil, 7 % moins bien). */
    private function intensities(): array
    {
        $before = mt_rand(5, 9);
        $roll = mt_rand(1, 100);
        if ($roll <= 15) {
            return [$before, $before];                       // pareil
        }
        if ($roll <= 22) {
            return [$before, min(10, $before + mt_rand(1, 2))]; // moins bien
        }

        return [$before, mt_rand(1, $before - 1)];           // mieux
    }

    private function answers(string $sessionId): void
    {
        $rows = [
            ['before', 'resource', self::RESOURCES[array_rand(self::RESOURCES)]],
            ['before', 'deposit', self::DEPOSITS[array_rand(self::DEPOSITS)]],
            ['after', 'resource-felt', self::RESOURCE_FELT[array_rand(self::RESOURCE_FELT)]],
            ['after', 'breath', self::AFTER_BREATH[array_rand(self::AFTER_BREATH)]],
        ];
        foreach ($rows as [$phase, $step, $option]) {
            SessionAnswer::create([
                'session_id' => $sessionId, 'phase' => $phase, 'step_key' => $step, 'option_key' => $option,
            ]);
        }
    }

    private function purgePrevious(): void
    {
        foreach (Org::where('legal_name', self::ORG_NAME)->get() as $org) {
            // Cascade : supprimer les comptes emporte sessions_journal → session_states/answers (FK cascade).
            Account::where('org_id', $org->id)->get()->each->delete();
            OrgAdmin::where('org_id', $org->id)->delete();
            OrgSeatUsage::where('org_id', $org->id)->delete();
            $org->delete(); // cascade join_codes / cohorts / structures
        }

        // Repartir propre côté faits pour que la période démo soit bien la dernière (dev only).
        UsageFact::query()->delete();
        EffectivenessFact::query()->delete();
        DashboardPeriod::query()->delete();
    }
}
