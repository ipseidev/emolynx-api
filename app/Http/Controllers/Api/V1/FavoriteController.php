<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AudioTrack;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    /** GET /favorites — PRIVÉ (G12) : uniquement ceux du compte appelant. */
    public function index(Request $request): JsonResponse
    {
        $ids = DB::table('favorites')
            ->where('account_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->pluck('track_id');

        return response()->json(['favorites' => $ids]);
    }

    /** PUT /favorites/{trackId} — idempotent (insertOrIgnore). */
    public function store(Request $request, string $trackId): JsonResponse
    {
        abort_unless(AudioTrack::whereKey($trackId)->exists(), 404);

        DB::table('favorites')->insertOrIgnore([
            'account_id' => $request->user()->id,
            'track_id' => $trackId,
            'created_at' => now(),
        ]);

        return response()->json(status: 204);
    }

    /** DELETE /favorites/{trackId} — scopé au compte (ne peut pas toucher un autre compte). */
    public function destroy(Request $request, string $trackId): JsonResponse
    {
        DB::table('favorites')
            ->where('account_id', $request->user()->id)
            ->where('track_id', $trackId)
            ->delete();

        return response()->json(status: 204);
    }
}
