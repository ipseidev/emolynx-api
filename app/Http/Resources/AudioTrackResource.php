<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Sérialise un AudioTrack aux NOMS DE CHAMPS CLIENT (catalog.ts) — pas les noms de colonnes DB.
 * `voice_source`→`source`, `binaural_source`→`binauralSource` : sinon le client ne résout pas
 * l'asset et tombe sur le timer de repli (finding de revue). Cf. BACKEND_PLAN §4.2.
 */
class AudioTrackResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'type' => $this->type,
            'durationMin' => $this->duration_min,
            'durationLabel' => $this->duration_label,
            'format' => $this->format,
            'posture' => $this->posture,
            'description' => $this->description,
            'theme' => $this->theme,
            'resource' => $this->resource,
            'moments' => $this->moments,
            'sonKind' => $this->son_kind,
            'source' => $this->voice_source,
            'binauralSource' => $this->binaural_source,
            'downloadable' => $this->downloadable,
        ];
    }
}
