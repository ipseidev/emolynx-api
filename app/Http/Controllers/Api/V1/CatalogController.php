<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AudioTrackResource;
use App\Models\AudioTrack;
use App\Models\Programme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

class CatalogController extends Controller
{
    /** GET /catalog — remplace le seed catalog.ts. ETag/If-None-Match pour le cache client. */
    public function index(Request $request): Response
    {
        $tracks = AudioTrack::where('active', true)->orderBy('category')->orderBy('sort_order')->get();
        $programmes = Programme::where('active', true)->orderBy('id')->get();

        $payload = [
            // Un programme apparaît DEUX fois : entrée AudioTrack (category=programme, grille client)
            // ET séquence dans programmes[] (§4.2).
            'tracks' => $tracks->map(fn ($t) => (new AudioTrackResource($t))->resolve($request))->all(),
            'programmes' => $programmes->map(fn ($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'description' => $p->description,
            ])->all(),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $etag = '"'.sha1($json).'"';

        if (trim($request->headers->get('If-None-Match', '')) === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response($json, 200)
            ->header('ETag', $etag)
            ->header('Content-Type', 'application/json');
    }

    /** GET /tracks/{id} */
    public function showTrack(Request $request, string $id): JsonResponse
    {
        $track = AudioTrack::where('active', true)->findOrFail($id);

        return response()->json(['track' => (new AudioTrackResource($track))->resolve($request)]);
    }

    /** GET /programmes/{id} — séquence de jours (§10). */
    public function showProgramme(Request $request, string $id): JsonResponse
    {
        $programme = Programme::where('active', true)->with('days.track')->findOrFail($id);

        return response()->json([
            'programme' => [
                'id' => $programme->id,
                'title' => $programme->title,
                'description' => $programme->description,
            ],
            'days' => $programme->days->map(fn ($d) => [
                'dayIndex' => $d->day_index,
                'track' => $d->track ? (new AudioTrackResource($d->track))->resolve($request) : null,
            ])->all(),
        ]);
    }

    /**
     * GET /tracks/{id}/asset — grant OPAQUE court, NON clé sur le compte (G6, §4.2) :
     * URL signée + expiration, aucun identifiant compte/pseudo dans le path ou la query.
     */
    public function asset(string $id): JsonResponse
    {
        $track = AudioTrack::where('active', true)->findOrFail($id);

        if (blank($track->voice_source)) {
            abort(404, 'Aucun asset disponible pour cette piste.');
        }

        $url = URL::temporarySignedRoute('catalog.asset.stream', now()->addMinutes(5), ['track' => $track->id]);

        return response()->json(['url' => $url]);
    }

    /** GET /assets/{track}/stream — route SIGNÉE (l'auth est la signature, pas le compte). 302 vers l'asset. */
    public function stream(string $track): RedirectResponse
    {
        $model = AudioTrack::where('active', true)->findOrFail($track);
        $uri = $model->voice_source['uri'] ?? null;
        abort_if(blank($uri), 404);

        return redirect()->away($uri);
    }
}
