<?php

use App\Models\AudioTrack;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

function catalogAuth(): array
{
    $token = postJson('/api/v1/auth/register', ['pseudonym' => 'Cat'])->json('token');

    return ['Authorization' => "Bearer {$token}"];
}

it('requires auth for the catalog', function () {
    getJson('/api/v1/catalog')->assertUnauthorized();
});

it('serves the catalog with CLIENT field names (source/binauralSource/durationMin/sonKind)', function () {
    $this->seed(CatalogSeeder::class);

    $track = collect(getJson('/api/v1/catalog', catalogAuth())->assertOk()->json('tracks'))
        ->firstWhere('id', 'court-decrocher-stress');

    expect($track)->not->toBeNull()
        ->and($track)->toHaveKeys(['durationMin', 'sonKind', 'source', 'binauralSource'])
        ->and($track)->not->toHaveKey('duration_min')
        ->and($track)->not->toHaveKey('voice_source')
        ->and($track['durationMin'])->toBe(12)
        ->and($track['source'])->toBeNull();
});

it('serves a programme both as a browsable track and in programmes[]', function () {
    $this->seed(CatalogSeeder::class);
    $res = getJson('/api/v1/catalog', catalogAuth())->assertOk();

    $asTrack = collect($res->json('tracks'))->firstWhere('id', 'prog-7j-stress');
    $asProgramme = collect($res->json('programmes'))->firstWhere('id', 'prog-7j-stress');

    expect($asTrack)->not->toBeNull()
        ->and($asTrack['category'])->toBe('programme')
        ->and($asProgramme)->not->toBeNull();
});

it('honours ETag / If-None-Match with a 304', function () {
    $this->seed(CatalogSeeder::class);
    $auth = catalogAuth();

    $etag = getJson('/api/v1/catalog', $auth)->assertOk()->headers->get('ETag');
    expect($etag)->not->toBeEmpty();

    getJson('/api/v1/catalog', $auth + ['If-None-Match' => $etag])->assertStatus(304);
});

it('enforces the red-list on write (G8)', function () {
    expect(fn () => AudioTrack::create([
        'id' => 'bad', 'title' => 'Booste ta performance', 'category' => 'court',
        'duration_min' => 5, 'format' => 'x', 'description' => 'x', 'theme' => ['stress'],
    ]))->toThrow(InvalidArgumentException::class);
});

it('returns an opaque signed asset URL with no account identifier (G6)', function () {
    $this->seed(CatalogSeeder::class);
    $track = AudioTrack::find('court-decrocher-stress');
    $track->voice_source = ['uri' => 'https://cdn.example.org/x.mp3'];
    $track->save();

    $auth = catalogAuth();
    $accountId = getJson('/api/v1/me', $auth)->json('account.id');

    $url = getJson('/api/v1/tracks/court-decrocher-stress/asset', $auth)->assertOk()->json('url');

    expect($url)->toContain('signature=')
        ->and($url)->not->toContain($accountId);
});

it('404s an asset with no source', function () {
    $this->seed(CatalogSeeder::class);
    getJson('/api/v1/tracks/son-pluie/asset', catalogAuth())->assertNotFound();
});
