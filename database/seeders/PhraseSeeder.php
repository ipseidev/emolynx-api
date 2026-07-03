<?php

namespace Database\Seeders;

use App\Models\AccompanimentPhrase;
use Illuminate\Database\Seeder;

// Phrases d'accompagnement V1 — FR, tutoiement, sobres, sans red-list ni impératif culpabilisant.
class PhraseSeeder extends Seeder
{
    public function run(): void
    {
        $phrases = [
            ['validation', "Ce que tu traverses a le droit d'exister."],
            ['validation', "Tu n'as rien à prouver ici."],
            ['reconnaissance', 'Ce que tu portes pour les autres a de la valeur.'],
            ['reconnaissance', 'Ton travail compte, même quand personne ne le voit.'],
            ['apaisement', 'Rien à faire là, juste être là.'],
            ['apaisement', 'Tu peux poser les choses un instant.'],
            ['autorisation', 'Tu as le droit de souffler.'],
            ['autorisation', "C'est permis de ralentir."],
        ];

        foreach ($phrases as [$register, $text]) {
            AccompanimentPhrase::firstOrCreate(['text' => $text], ['register' => $register]);
        }
    }
}
