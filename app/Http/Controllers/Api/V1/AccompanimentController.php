<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AccompanimentPhrase;
use App\Models\Preference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// §8/§9 — le serveur ne fait que SERVIR du contenu éditorial. Le client planifie/affiche
// LOCALEMENT (aucun trigger serveur, aucune trace de délivrance : anti-surveillance).
class AccompanimentController extends Controller
{
    private const REGISTERS = ['validation', 'reconnaissance', 'apaisement', 'autorisation'];

    /** GET /accompaniment-phrases — opt-in strict (G9) : rien tant que notifMessages n'est pas activé. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'register' => ['sometimes', Rule::in(self::REGISTERS)],
        ]);

        // Garde opt-in côté serveur : pas de préférence ou flag off ⇒ aucune phrase.
        $prefs = Preference::find($request->user()->id);
        if (! $prefs || ! $prefs->notif_messages) {
            return response()->json(['phrases' => []]);
        }

        $query = AccompanimentPhrase::query()->where('active', true);
        if (isset($data['register'])) {
            $query->where('register', $data['register']);
        }

        $phrases = $query->inRandomOrder()
            ->limit(20)
            ->get(['id', 'register', 'text'])
            ->map(fn (AccompanimentPhrase $p) => [
                'id' => $p->id,
                'register' => $p->register,
                'text' => $p->text,
            ]);

        return response()->json(['phrases' => $phrases]);
    }
}
