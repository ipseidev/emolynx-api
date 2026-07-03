<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Preference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    /** Map champ client (camelCase) → colonne (snake_case). */
    private const MAP = [
        'binauralEnabled' => 'binaural_enabled',
        'binauralVolume' => 'binaural_volume',
        'notifProgramme' => 'notif_programme',
        'notifResume' => 'notif_resume',
        'notifMessages' => 'notif_messages',
    ];

    /** Défauts opt-in stricts (G9) — passés explicitement pour que le modèle en mémoire les porte aussi. */
    private const DEFAULTS = [
        'binaural_enabled' => false,
        'binaural_volume' => 5,
        'notif_programme' => false,
        'notif_resume' => false,
        'notif_messages' => false,
    ];

    private function forAccount(string $accountId): Preference
    {
        return Preference::firstOrCreate(['account_id' => $accountId], self::DEFAULTS);
    }

    /** GET /preferences — défauts opt-in stricts si le compte n'a rien réglé (G9). */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['preferences' => $this->resource($this->forAccount($request->user()->id))]);
    }

    /** PUT /preferences — mise à jour PARTIELLE. */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'binauralEnabled' => ['sometimes', 'boolean'],
            'binauralVolume' => ['sometimes', 'integer', 'between:0,10'],
            'notifProgramme' => ['sometimes', 'boolean'],
            'notifResume' => ['sometimes', 'boolean'],
            'notifMessages' => ['sometimes', 'boolean'],
        ]);

        $prefs = $this->forAccount($request->user()->id);
        foreach (self::MAP as $in => $col) {
            if (array_key_exists($in, $data)) {
                $prefs->{$col} = $data[$in];
            }
        }
        $prefs->save();

        return response()->json(['preferences' => $this->resource($prefs)]);
    }

    private function resource(Preference $p): array
    {
        return [
            'binauralEnabled' => $p->binaural_enabled,
            'binauralVolume' => $p->binaural_volume,
            'notifProgramme' => $p->notif_programme,
            'notifResume' => $p->notif_resume,
            'notifMessages' => $p->notif_messages,
        ];
    }
}
