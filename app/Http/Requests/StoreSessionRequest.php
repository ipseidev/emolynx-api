<?php

namespace App\Http\Requests;

use App\Support\QuestionnaireVocabulary as Vocab;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Le point de passage privé (§5, G3). Allow-list stricte : chaque réponse doit être un token
 * connu pour un (phase, step) connu — sinon 422. On ne persiste que $this->validated() côté contrôleur,
 * donc AUCUNE clé texte inconnue ne peut être stockée, même si elle passe par le body.
 */
class StoreSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route derrière auth:sanctum
    }

    public function rules(): array
    {
        return [
            'trackId' => ['required', 'string', 'exists:audio_tracks,id'],
            // Le client envoie SON jour local (pas un instant absolu) → pas de décalage de fuseau, et G13
            // (temps macro) : aucun horodatage fin ne traverse. `tomorrow` = +1j de marge de fuseau.
            'occurredOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:2024-01-01', 'before_or_equal:tomorrow'],
            'timeBucket' => ['required', Rule::in(['matin', 'apresmidi', 'soir', 'nuit'])],
            'questionnaireVersion' => ['nullable', 'integer', 'min:1', 'max:255'],

            'ritual' => ['nullable', 'array'],
            'ritual.states' => ['array', 'max:10'],
            'ritual.states.*.id' => ['required', 'distinct', Rule::in(Vocab::EMOTIONS)], // 5 seulement, sans doublon
            'ritual.states.*.before' => ['required', 'integer', 'between:0,10'],
            'ritual.states.*.after' => ['nullable', 'integer', 'between:0,10'],

            'ritual.answers' => ['array', 'max:30'],
            'ritual.answers.*.phase' => ['required', Rule::in(['before', 'after'])],
            'ritual.answers.*.step' => ['required', 'string'],
            'ritual.answers.*.options' => ['array', 'max:15'],
            'ritual.answers.*.options.*' => ['string'], // le contenu est vérifié contre le vocabulaire ci-dessous
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $grouped = []; // "phase|step" => [options...] agrégé sur TOUTES les entrées

            foreach ((array) $this->input('ritual.answers', []) as $i => $ans) {
                $phase = $ans['phase'] ?? null;
                $step = $ans['step'] ?? null;
                $allowed = ($phase && $step) ? Vocab::optionsFor($phase, $step) : null;

                if ($allowed === null) {
                    $v->errors()->add("ritual.answers.$i.step", 'Step inconnu pour cette phase.');

                    continue;
                }

                foreach ((array) ($ans['options'] ?? []) as $opt) {
                    if (! is_string($opt) || ! in_array($opt, $allowed, true)) {
                        // G3 : tout token hors vocabulaire (donc tout texte libre) est rejeté.
                        $v->errors()->add("ritual.answers.$i.options", 'Option non autorisée.');
                    } else {
                        $grouped["{$phase}|{$step}"][] = $opt;
                    }
                }
            }

            // Sélection unique agrégée sur toutes les entrées d'un même (phase, step) — évite le contournement
            // par entrées multiples (ex. deux `after.breath` en deux objets réponse séparés).
            foreach ($grouped as $ps => $opts) {
                [$phase, $step] = explode('|', $ps, 2);
                if (Vocab::isSingle($phase, $step) && count(array_unique($opts)) > 1) {
                    $v->errors()->add('ritual.answers', "Sélection unique attendue pour « {$step} ».");
                }
            }
        });
    }
}
