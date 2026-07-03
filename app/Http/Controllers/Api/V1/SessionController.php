<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSessionRequest;
use App\Models\AudioTrack;
use App\Models\Session;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    /** POST /sessions — LE point de passage. Zéro texte libre (§5), idempotent, temps macro (G13). */
    public function store(StoreSessionRequest $request): JsonResponse
    {
        $account = $request->user();
        $data = $request->validated();

        // Idempotency-Key opaque OBLIGATOIRE (UUID) — lookup-then-return (rejeu offline → même id).
        $key = (string) $request->header('Idempotency-Key');
        if (! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $key)) {
            return response()->json(['message' => 'Idempotency-Key (UUID) requis.'], 422);
        }

        if ($existing = $this->findExisting($account->id, $key)) {
            return response()->json(['id' => $existing->id], 200);
        }

        $track = AudioTrack::find($data['trackId']);
        $audioType = $track?->type;                 // dérivé du track, JAMAIS du client
        $hasRitual = is_array($data['ritual'] ?? null);

        // Un 'son' (type null) n'a pas de rituel.
        if ($hasRitual && $audioType === null) {
            return response()->json(['message' => 'Ce contenu n’a pas de rituel.'], 422);
        }

        $occurredOn = $data['occurredOn']; // jour LOCAL fourni par le client (G13, pas de fuseau serveur)

        try {
            // audio_type = type du track (verbatim, jamais du client) ; null pour un 'son' — indépendant de la présence de rituel.
            $session = DB::transaction(fn () => $this->persist($account->id, $track?->id, $audioType, $data, $occurredOn, $key, $hasRitual));
        } catch (QueryException $e) {
            // Course sur l'unicité (account, key) → renvoyer l'existant (idempotence).
            if ($e->getCode() === '23505' && ($existing = $this->findExisting($account->id, $key))) {
                return response()->json(['id' => $existing->id], 200);
            }
            throw $e;
        }

        $account->touchActivity();

        return response()->json(['id' => $session->id], 201);
    }

    /** GET /sessions — « Mes séances » PERSO uniquement (G4/G12). */
    public function index(Request $request): JsonResponse
    {
        $sessions = Session::where('account_id', $request->user()->id)
            ->orderByDesc('occurred_on')
            ->limit(200)
            ->get(['id', 'track_id', 'audio_type', 'occurred_on', 'time_bucket']);

        return response()->json([
            'sessions' => $sessions->map(fn (Session $s) => [
                'id' => $s->id,
                'trackId' => $s->track_id,
                'audioType' => $s->audio_type,
                'occurredOn' => $s->occurred_on?->toDateString(),
                'timeBucket' => $s->time_bucket,
            ]),
        ]);
    }

    private function findExisting(string $accountId, string $key): ?Session
    {
        return Session::where('account_id', $accountId)->where('client_idempotency_key', $key)->first();
    }

    private function persist(string $accountId, ?string $trackId, ?string $audioType, array $data, string $occurredOn, string $key, bool $hasRitual): Session
    {
        $session = Session::create([
            'account_id' => $accountId,
            'track_id' => $trackId,
            'audio_type' => $audioType,
            'questionnaire_version' => $data['questionnaireVersion'] ?? 1,
            'occurred_on' => $occurredOn,
            'time_bucket' => $data['timeBucket'],
            'client_idempotency_key' => $key,
        ]);

        if (! $hasRitual) {
            return $session;
        }

        foreach ($data['ritual']['states'] ?? [] as $s) {
            $session->states()->create([
                'emotion_id' => $s['id'],
                'intensity_before' => $s['before'],
                'intensity_after' => $s['after'] ?? null,
            ]);
        }

        $seen = [];
        foreach ($data['ritual']['answers'] ?? [] as $a) {
            foreach (array_unique($a['options'] ?? []) as $opt) {
                $dedup = "{$a['phase']}|{$a['step']}|{$opt}";
                if (isset($seen[$dedup])) {
                    continue;
                }
                $seen[$dedup] = true;
                $session->answers()->create([
                    'phase' => $a['phase'],
                    'step_key' => $a['step'],
                    'option_key' => $opt,
                ]);
            }
        }

        return $session;
    }
}
