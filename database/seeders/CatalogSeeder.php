<?php

namespace Database\Seeders;

use App\Models\AudioTrack;
use App\Models\Programme;
use Illuminate\Database\Seeder;

/**
 * Seed du catalogue depuis catalog.ts (§3.2). Métadonnées PRÉ-PRODUITES, sans sources (les
 * assets CDN viennent plus tard). Les SÉQUENCES de programme (programme_days) sont du contenu
 * NET-NEW à produire (2 des 3 programmes n'existent pas encore) — non seedées ici.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tracks = [
            ['id' => 'court-decrocher-stress', 'type' => 'hypnose', 'title' => 'Décrocher du stress', 'category' => 'court', 'duration_min' => 12, 'format' => 'Hypnose brève', 'posture' => 'Assis ou allongé', 'description' => "Une courte séance pour faire baisser d’un cran ce qui pèse, idéalement après le travail.", 'theme' => ['stress'], 'resource' => ['calme', 'lacher-prise'], 'moments' => ['apresmidi', 'soir']],
            ['id' => 'court-relacher-journee', 'type' => 'relaxation', 'title' => 'Relâcher la journée', 'category' => 'court', 'duration_min' => 14, 'format' => 'Relaxation guidée', 'posture' => 'Allongé', 'description' => "Déposer ce que la journée a laissé, doucement, avant de passer à autre chose.", 'theme' => ['stress', 'recuperation'], 'resource' => ['lacher-prise'], 'moments' => ['soir', 'nuit']],
            ['id' => 'court-apaiser-surcharge', 'type' => 'hypnose', 'title' => 'Apaiser la surcharge', 'category' => 'court', 'duration_min' => 11, 'format' => 'Hypnose brève', 'posture' => 'Assis', 'description' => "Quand tout arrive en même temps : revenir à un rythme tenable.", 'theme' => ['surcharge'], 'resource' => ['calme'], 'moments' => ['matin', 'apresmidi']],
            ['id' => 'court-recuperer', 'type' => 'relaxation', 'title' => 'Récupérer un peu', 'category' => 'court', 'duration_min' => 10, 'format' => 'Relaxation', 'posture' => 'Assis ou allongé', 'description' => "Une pause courte pour retrouver un peu d’énergie au creux de la journée.", 'theme' => ['recuperation', 'fatigue'], 'resource' => ['calme'], 'moments' => ['apresmidi']],
            ['id' => 'court-sommeil-leger', 'type' => 'hypnose', 'title' => 'Sommeil léger', 'category' => 'court', 'duration_min' => 15, 'format' => 'Hypnose', 'posture' => 'Allongé', 'description' => "Accompagner l’endormissement, sans forcer, en relâchant le corps.", 'theme' => ['sommeil'], 'resource' => ['lacher-prise'], 'moments' => ['nuit']],
            ['id' => 'court-matin-doux', 'type' => 'relaxation', 'title' => 'Un matin doux', 'category' => 'court', 'duration_min' => 9, 'format' => 'Respiration guidée', 'posture' => 'Assis', 'description' => "Commencer la journée en douceur, à ton rythme.", 'theme' => ['confiance', 'recuperation'], 'resource' => ['confiance', 'calme'], 'moments' => ['matin']],
            ['id' => 'long-rumination', 'type' => 'hypnose', 'title' => 'Sortir de la rumination', 'category' => 'long', 'duration_min' => 42, 'duration_label' => '40–45 min', 'format' => 'Séance profonde', 'posture' => 'Allongé', 'description' => "Une séance longue pour dénouer les pensées qui tournent et retrouver de l’espace.", 'theme' => ['stress', 'surcharge'], 'resource' => ['lacher-prise', 'calme'], 'moments' => ['soir', 'nuit']],
            ['id' => 'long-sommeil-profond', 'type' => 'hypnose', 'title' => 'Vers un sommeil profond', 'category' => 'long', 'duration_min' => 45, 'duration_label' => '40–45 min', 'format' => 'Séance profonde', 'posture' => 'Allongé', 'description' => "Un long apaisement pour glisser vers un sommeil réparateur.", 'theme' => ['sommeil'], 'resource' => ['calme', 'lacher-prise'], 'moments' => ['nuit']],
            ['id' => 'prog-7j-stress', 'type' => 'relaxation', 'title' => '7 jours pour apaiser le stress', 'category' => 'programme', 'duration_min' => 18, 'duration_label' => '1 audio / jour', 'format' => 'Programme · 7 jours', 'description' => "Une séquence fixe, un audio par jour, pour installer le calme dans la durée.", 'theme' => ['stress'], 'resource' => ['calme', 'confiance']],
            ['id' => 'son-pluie', 'title' => 'Pluie fine', 'category' => 'son', 'son_kind' => 'nature', 'duration_min' => 60, 'duration_label' => 'En continu', 'format' => 'Son nature', 'description' => "Une pluie douce et régulière, à laisser tourner aussi longtemps que tu veux.", 'theme' => ['sommeil', 'recuperation']],
            ['id' => 'son-vent-arbres', 'title' => 'Vent dans les arbres', 'category' => 'son', 'son_kind' => 'nature', 'duration_min' => 60, 'duration_label' => 'En continu', 'format' => 'Son nature', 'description' => "Le souffle léger du vent dans les feuilles, pour poser le mental.", 'theme' => ['recuperation']],
            ['id' => 'son-binaural-calme', 'title' => 'Vague binaurale', 'category' => 'son', 'son_kind' => 'binaural', 'duration_min' => 60, 'duration_label' => 'En continu', 'format' => 'Musique binaurale', 'description' => "Une nappe binaurale pour t’envelopper et te laisser porter.", 'theme' => ['stress', 'sommeil']],
            ['id' => 'son-bols', 'title' => 'Bols chantants', 'category' => 'son', 'son_kind' => 'sonotherapie', 'duration_min' => 60, 'duration_label' => 'En continu', 'format' => 'Sonothérapie', 'description' => "Les résonances longues de bols tibétains, pour laisser le corps se détendre.", 'theme' => ['recuperation']],
            ['id' => 'son-carillon', 'title' => 'Carillon cristallin', 'category' => 'son', 'son_kind' => 'sonotherapie', 'duration_min' => 60, 'duration_label' => 'En continu', 'format' => 'Sonothérapie', 'description' => "Des timbres clairs et espacés, comme une respiration sonore.", 'theme' => ['sommeil']],
        ];

        foreach ($tracks as $i => $t) {
            AudioTrack::updateOrCreate(['id' => $t['id']], $t + ['sort_order' => $i]);
        }

        // Le programme est AUSSI un audio_track browsable (ci-dessus) ET une séquence ici.
        // programme_days = contenu NET-NEW non encore produit → séquence vide en V1.
        Programme::updateOrCreate(
            ['id' => 'prog-7j-stress'],
            ['title' => '7 jours pour apaiser le stress', 'description' => "Une séquence fixe, un audio par jour, pour installer le calme dans la durée."]
        );
    }
}
