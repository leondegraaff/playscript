<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\RecordingStatus;
use App\Jobs\ProcessRecording;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\User;
use App\Support\BlockContent;
use App\Support\RecordingLine;
use App\Support\RecordingTodo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Queue::fake();
    $this->production = Production::query()->sole();
    $this->scene = $this->production->scenes()->where('number', '1')->sole();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->member = $this->production->memberFor($this->player);
    $this->member->forceFill(['recording_consent_at' => now()])->save();
    $this->line = lineOf('Maria');
    $this->actingAs($this->player);
});

function lineOf(string $character, string $scene = '1'): Block
{
    return Block::query()
        ->whereRelation('scene', 'number', $scene)
        ->whereRelation('character', 'name', $character)
        ->orderBy('position')
        ->firstOrFail();
}

/** Judged by its content, which a fake file is not. */
function sentFile(string $content): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'voice');
    file_put_contents($path, $content);

    return new UploadedFile($path, 'recording', test: true);
}

function upload(Block $block, array $data = [])
{
    return test()->post(route('productions.recording.store', [test()->production, $block->scene_id, $block]), [
        'hash' => RecordingLine::hash(BlockContent::spoken($block->content)),
        'audio' => sentFile("\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm"),
        ...$data,
    ]);
}

/** A recording that is ready, with its file. */
function recorded(Block $block, ProductionMember $member, RecordingStatus $status = RecordingStatus::Ok): Recording
{
    $path = "productions/{$member->production_id}/recordings/".Str::random(10).'.m4a';
    Storage::put($path, 'sound');

    return Recording::query()->create([
        'block_id' => $block->id, 'block_uid' => $block->uid, 'production_member_id' => $member->id,
        'status' => $status, 'path' => $path, 'duration_ms' => 1200, 'text_hash' => 'x',
    ]);
}

/** Someone with an account and this part. */
function playerOf(string $character, string $generation = 'A'): User
{
    $member = Casting::query()
        ->whereRelation('character', 'name', $character)
        ->when($generation !== '', fn ($castings) => $castings->whereRelation('generation', 'letter', $generation))
        ->sole()->productionMember;
    $member->user()->associate($user = User::factory()->create())->save();

    return $user;
}

test('a player records an own line', function () {
    upload($this->line)->assertSessionHasNoErrors()->assertRedirect();

    $recording = Recording::query()->sole();
    expect($recording->status)->toBe(RecordingStatus::Processing)
        ->and($recording->production_member_id)->toBe($this->member->id);
    Storage::assertExists($recording->raw_path);
    Queue::assertPushed(ProcessRecording::class, fn ($job) => $job->rawPath === $recording->raw_path);
});

test('recording again takes the place of the old one, with its file', function () {
    $old = recorded($this->line, $this->member, RecordingStatus::Rejected);
    $old->update(['director_note' => 'Rustiger']);
    upload($this->line)->assertSessionHasNoErrors();

    Storage::assertMissing($old->path);
    expect(Recording::query()->sole()->only('id', 'path', 'director_note'))->toBe(['id' => $old->id, 'path' => null, 'director_note' => null]);
});

test('nobody records the line of someone else', function () {
    upload(lineOf('Antoon'))->assertForbidden();

    // The same character, but in the scene of the other generation.
    upload(lineOf('Maria', '2'))->assertForbidden();

    expect(Recording::query()->count())->toBe(0);
});

test('without consent there is no recording', function () {
    $this->member->forceFill(['recording_consent_at' => null])->save();
    upload($this->line)->assertForbidden();

    $this->put(route('productions.recording.consent', $this->production))->assertRedirect();
    upload($this->line)->assertSessionHasNoErrors();
    expect(Recording::query()->count())->toBe(1);
});

test('a text that changed meanwhile is not recorded', function () {
    upload($this->line, ['hash' => 'old'])->assertSessionHasErrors('hash');
    expect(Recording::query()->count())->toBe(0);
});

test('only sound is accepted', function () {
    upload($this->line, ['audio' => sentFile('<html><script>alert(1)</script></html>')])
        ->assertSessionHasErrors('audio');
});

test('the lines of a player fall in four groups', function () {
    $lines = RecordingTodo::of($this->member)->lines($this->scene);
    expect(count($lines))->toBeGreaterThanOrEqual(2);
    recorded($lines[0]->block, $this->member, RecordingStatus::Stale);
    recorded($lines[1]->block, $this->member, RecordingStatus::Rejected)->update(['director_note' => 'Iets rustiger.']);

    $this->get(route('productions.recording.index', $this->production))->assertInertia(fn ($page) => $page
        ->component('productions/recording/index')
        ->where('counts', ['done' => 0, 'todo' => count(RecordingTodo::of($this->member)->lines()) - 2, 'again' => 1, 'rejected' => 1])
        ->where('scenes.0.notes', ['Iets rustiger.'])
        ->where('roles', ['Maria A']));

    Recording::query()->update(['status' => RecordingStatus::Ok]);
    expect(RecordingTodo::of($this->member)->counts($this->scene)['done'])->toBe(2);
});

test('a line two generations could say waits for its generation', function () {
    $line = Block::factory()->create([
        'scene_id' => $this->production->scenes()->where('number', '3')->value('id'),
        'type' => 'dialogue',
        'character_id' => $this->line->character_id,
    ]);
    $has = fn () => RecordingTodo::of($this->member)->line($line) !== null;
    expect($has())->toBeFalse();

    $line->update(['generation_id' => $this->production->generations()->where('letter', 'A')->value('id')]);
    expect($has())->toBeTrue();

    $line->update(['generation_id' => $this->production->generations()->where('letter', 'B')->value('id')]);
    expect($has())->toBeFalse();
});

test('a direction within a line is shown, but not spoken', function () {
    $content = [
        ['type' => 'text', 'text' => 'Kom maar.  '],
        ['type' => 'text', 'text' => 'Loopt weg.', 'marks' => [['type' => 'direction']]],
        ['type' => 'hardBreak'],
        ['type' => 'text', 'text' => ' Of niet?', 'marks' => [['type' => 'bold']]],
    ];

    expect(BlockContent::spoken($content))->toBe('Kom maar. Of niet?')
        ->and(BlockContent::parts($content))->toBe([
            ['text' => 'Kom maar.  ', 'is_direction' => false],
            ['text' => 'Loopt weg.', 'is_direction' => true],
            ['text' => "\n Of niet?", 'is_direction' => false],
        ]);
});

test('who may hear a recording', function () {
    $url = fn (Recording $recording) => route('productions.recording.audio', [$this->production, $recording]);
    $good = recorded($this->line, $this->member);
    $director = User::query()->where('email', 'regie@example.com')->sole();
    $antoon = playerOf('Antoon');
    $crew = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Tech)->create()->user;

    $this->get($url($good))->assertOk()->assertHeader('Content-Type', 'audio/mp4');
    expect($this->get($url($good))->headers->get('Cache-Control'))->toContain('no-store');
    // A phone asks for a piece at a time.
    $this->get($url($good), ['Range' => 'bytes=0-1'])->assertStatus(206);
    $this->actingAs($antoon)->get($url($good))->assertOk();
    $this->actingAs($director)->get($url($good))->assertOk();
    $this->actingAs($crew)->get($url($good))->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url($good))->assertNotFound();
    auth()->logout();
    $this->get($url($good))->assertRedirect(route('login'));

    $good->update(['status' => RecordingStatus::Rejected]);
    $this->actingAs($antoon)->get($url($good))->assertForbidden();
    $this->actingAs($this->player)->get($url($good))->assertOk();
    $this->actingAs($director)->get($url($good))->assertOk();
});

test('someone without a part has nothing to record', function () {
    $crew = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Band)->create()->user;

    $this->actingAs($crew)->get(route('productions.recording.index', $this->production))->assertForbidden();
    $this->get(route('productions.show', $this->production))->assertInertia(fn ($page) => $page->where('currentProduction.can.record', false));
});

test('a player deletes a recording, or all of them, with the files', function () {
    $mine = recorded($this->line, $this->member);
    $other = recorded(lineOf('Antoon'), ProductionMember::query()->where('display_name', 'Hidde')->sole());

    $this->delete(route('productions.recording.destroy', [$this->production, $other]))->assertForbidden();
    $this->actingAs(User::query()->where('email', 'regie@example.com')->sole())
        ->delete(route('productions.recording.destroy', [$this->production, $mine]))->assertForbidden();

    $this->actingAs($this->player)->delete(route('productions.recording.destroy', [$this->production, $mine]))->assertRedirect();
    Storage::assertMissing($mine->path);
    expect($mine->fresh())->toBeNull();

    $mine = recorded($this->line, $this->member);
    $this->delete(route('productions.recording.destroy-all', $this->production))->assertRedirect();
    Storage::assertMissing($mine->path);
    Storage::assertExists($other->path);
    expect(Recording::query()->pluck('id')->all())->toBe([$other->id]);
});

test('the voice goes with the player', function (Closure $leave) {
    $recording = recorded($this->line, $this->member);
    $leave->call($this);

    Storage::assertMissing($recording->path);
    expect($recording->fresh())->toBeNull();
})->with([
    'removed from the production' => [fn () => $this->actingAs(User::query()->where('email', 'regie@example.com')->sole())
        ->delete(route('productions.members.destroy', [$this->production, $this->member]))],
    'account deleted' => [fn () => $this->delete(route('profile.destroy'), ['password' => 'password'])],
]);

test('a cut line that comes back with undo is still recorded', function () {
    $recording = recorded($this->line, $this->member);
    $this->actingAs(User::query()->where('email', 'regie@example.com')->sole());
    $sync = fn (array $changes) => $this->postJson(route('productions.scenes.sync', [$this->production, $this->scene]), [
        'client' => (string) Str::uuid(), 'since' => 0, 'focus' => null, ...$changes,
    ])->assertOk()->assertJsonPath('refused', []);

    $sync(['deletes' => [['uid' => $this->line->uid, 'base' => $this->line->version]]]);
    expect($recording->fresh()->block_id)->toBeNull();

    $sync(['upserts' => [[
        'uid' => $this->line->uid, 'base' => null, 'type' => 'dialogue', 'character_id' => $this->line->character_id,
        'speaker' => $this->line->speaker, 'literal' => false, 'part_id' => null, 'content' => $this->line->content,
    ]]]);
    expect($recording->fresh()->block_id)->toBe(Block::query()->where('uid', $this->line->uid)->value('id'));
});

test('at night the recordings nobody can reach are cleared', function () {
    $kept = recorded($this->line, $this->member);
    $cut = recorded(lineOf('Antoon'), $this->member);
    $cut->update(['block_id' => null]);
    $folder = dirname($kept->path);
    Storage::put("{$folder}/loose.webm", 'x');
    Storage::put("{$folder}/new.webm", 'x');

    foreach ([$kept->path, "{$folder}/loose.webm"] as $path) {
        touch(Storage::path($path), now()->subDays(2)->getTimestamp());
    }

    $this->artisan('recordings:clean')->assertSuccessful();

    Storage::assertExists([$kept->path, "{$folder}/new.webm"]);
    Storage::assertMissing([$cut->path, "{$folder}/loose.webm"]);
    expect($cut->fresh())->toBeNull();
});
