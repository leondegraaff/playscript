<?php

use App\Enums\RecordingStatus;
use App\Models\Production;
use App\Models\Recording;
use App\Models\TtsClip;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Carbon::setTestNow('2026-12-23 22:00');
    $this->production = Production::query()->sole();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->block = $this->production->scenes()->where('number', '1')->sole()->blocks()->whereRelation('character', 'name', 'Maria')->firstOrFail();
    $this->member = $this->production->memberFor($this->player);
    $this->url = route('productions.closure.store', $this->production);
});

function voiceOf(Production $production): Recording
{
    $path = "productions/{$production->id}/recordings/voice.m4a";
    Storage::put($path, 'sound');

    return Recording::query()->create([
        'block_id' => test()->block->id, 'block_uid' => test()->block->uid, 'production_member_id' => test()->member->id,
        'status' => RecordingStatus::Ok, 'path' => $path, 'duration_ms' => 1200, 'text_hash' => 'x',
    ]);
}

function theNightOf(string $day): void
{
    Carbon::setTestNow("{$day} 04:00");
    test()->artisan('recordings:clean')->assertSuccessful();
}

test('closing removes no recording, however long ago it was', function () {
    $voice = voiceOf($this->production);
    $music = $this->production->musicItems()->firstOrFail();
    Storage::put('productions/1/music/band.m4a', 'sound');
    $music->forceFill(['recording_path' => 'productions/1/music/band.m4a'])->save();
    Storage::put('productions/1/voices/said.m4a', 'sound');
    $clip = TtsClip::query()->forceCreate(['block_id' => $this->block->id, 'kind' => 'line', 'voice' => 'x', 'text_hash' => 'x', 'path' => 'productions/1/voices/said.m4a', 'duration_ms' => 1]);

    $this->actingAs($this->director)->post($this->url)->assertRedirect();
    $this->travel(3)->days();
    $this->post($this->url);
    $this->get(route('productions.show', $this->production))->assertInertia(fn ($page) => $page
        ->where('currentProduction.closed_on', '2026-12-23'));

    theNightOf('2028-12-23');
    expect(Recording::query()->count())->toBe(1);
    Storage::assertExists([$voice->path, 'productions/1/music/band.m4a', $clip->path]);
});

test('who opens it again can record again', function () {
    $this->member->forceFill(['recording_consent_at' => now()])->save();
    $this->actingAs($this->director)->post($this->url);
    $this->delete(route('productions.closure.destroy', $this->production))->assertRedirect();

    $this->actingAs($this->player)
        ->get(route('productions.recording.scene', [$this->production, $this->block->scene]))->assertOk();
});

test('after closing nobody records, and a player can still remove', function () {
    $voice = voiceOf($this->production);
    $this->member->forceFill(['recording_consent_at' => now()])->save();
    $this->actingAs($this->director)->post($this->url);
    $this->get(route('productions.audio.index', $this->production))->assertInertia(fn ($page) => $page->where('toRemind', 0));

    $this->actingAs($this->player);
    $this->get(route('productions.recording.index', $this->production))->assertOk();
    $this->get(route('productions.recording.scene', [$this->production, $this->block->scene]))->assertRedirect(route('productions.recording.index', $this->production));
    $this->post(route('productions.recording.store', [$this->production, $this->block->scene, $this->block]), ['hash' => 'x', 'audio' => UploadedFile::fake()->create('a.webm')])->assertForbidden();
    $this->delete(route('productions.recording.destroy', [$this->production, $voice]))->assertRedirect();
    Storage::assertMissing($voice->path);
});

test('only the director closes', function () {
    foreach (['speler', 'techniek'] as $name) {
        $this->actingAs(User::query()->where('email', "{$name}@example.com")->sole())->post($this->url)->assertForbidden();
        $this->delete($this->url)->assertForbidden();
    }

    expect($this->production->fresh()->closed_at)->toBeNull();
});
