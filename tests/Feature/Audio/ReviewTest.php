<?php

use App\Enums\MemberRole;
use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Enums\RecordingStatus;
use App\Jobs\ProcessRecording;
use App\Jobs\SendRejections;
use App\Models\Block;
use App\Models\PracticeStat;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\User;
use App\Notifications\RecordAgain;
use App\Notifications\RecordingRejected;
use App\Notifications\RecordingReminder;
use App\Notifications\ScriptUpdated;
use App\Support\AudioProcessor;
use App\Support\RecordingLine;
use App\Support\RecordingTodo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Queue::fake();
    Notification::fake();
    $this->production = Production::query()->sole();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->member = $this->production->memberFor($this->player);
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->actingAs($this->director);
    // One more than the demo has.
    $extra = ownLines()[0]->replicate(['uid'])->fill(['uid' => (string) Str::uuid(), 'position' => 999]);
    $extra->save();
    reword($extra, 'Nog een regel.');
    revise();
    $this->lines = ownLines();
});

function audioPage(string $name, mixed ...$more): string
{
    return route("productions.audio.{$name}", [test()->production, ...$more]);
}

function revise(): void
{
    test()->post(route('productions.revisions.store', test()->production), ['summary' => 'Kortere dialoog'])->assertSessionHasNoErrors();
}

/** @return list<Block> */
function ownLines(): array
{
    return array_map(fn (RecordingLine $line) => $line->block, RecordingTodo::of(test()->member->fresh())->lines());
}

/** Spoken as the line is now. */
function spoken(Block $block, RecordingStatus $status = RecordingStatus::Ok): Recording
{
    $path = 'productions/1/recordings/'.Str::random(10).'.m4a';
    Storage::put($path, 'sound');

    return Recording::query()->create([
        'block_id' => $block->id, 'block_uid' => $block->uid, 'production_member_id' => test()->member->id, 'status' => $status,
        'path' => $path, 'duration_ms' => 1200, 'text_hash' => RecordingLine::hash($block->plain_text), 'block_revision' => $block->changed_in_revision ?? 0,
    ]);
}

function reword(Block $block, string $text, bool $isMinor = false): void
{
    $block->update(['content' => [['type' => 'text', 'text' => $text]], 'plain_text' => $text, 'minor_change' => $isMinor]);
}

function judge(Recording $recording, array $data)
{
    return test()->actingAs(test()->director)->put(audioPage('review', $recording), ['tag' => $recording->fresh()->tag(), ...$data]);
}

test('after a revision a changed line has to be recorded again', function () {
    [$changed, $same] = $this->lines;
    $stale = spoken($changed);
    $kept = spoken($same);
    reword($changed, 'Heel andere woorden.');
    expect($stale->fresh()->status)->toBe(RecordingStatus::Ok);
    revise();

    expect($stale->fresh()->status)->toBe(RecordingStatus::Stale)
        ->and($kept->fresh()->status)->toBe(RecordingStatus::Ok);
    Storage::assertExists($stale->path);

    $this->actingAs($this->player)->get(route('productions.recording.index', $this->production))
        ->assertInertia(fn ($page) => $page->where('counts.again', 1)->where('counts.done', 1));
    $this->get(route('productions.practice.scene', [$this->production, $changed->scene_id]))
        ->assertInertia(fn ($page) => $page->where('cards', fn ($cards) => collect($cards)->firstWhere('uid', $changed->uid)['line']['recording'] === null));
});

test('a small change leaves the recording as it is, also after the next revision', function () {
    $recording = spoken($this->lines[0]);
    reword($this->lines[0], 'Kleine tikfout.', isMinor: true);
    revise();
    revise();

    expect($recording->fresh()->status)->toBe(RecordingStatus::Ok);
    Notification::assertNotSentTo($this->player, RecordAgain::class);
});

test('who already recorded the new text keeps the recording', function () {
    reword($this->lines[0], 'Heel andere woorden.');
    $recording = spoken($this->lines[0]->fresh());
    revise();

    expect($recording->fresh()->status)->toBe(RecordingStatus::Ok);
});

test('a recording that is still processed can be stale already', function () {
    $recording = spoken($this->lines[0], RecordingStatus::Processing);
    $recording->update(['raw_path' => 'productions/1/recordings/raw.webm', 'path' => null]);
    Storage::put($recording->raw_path, 'raw');
    reword($this->lines[0], 'Heel andere woorden.');
    revise();
    $this->mock(AudioProcessor::class)->shouldReceive('process')->andReturn(['audio' => 'sound', 'duration_ms' => 900]);
    (new ProcessRecording($recording->id, $recording->raw_path))->handle(app(AudioProcessor::class));

    expect($recording->fresh()->only('status', 'duration_ms'))->toBe(['status' => RecordingStatus::Stale, 'duration_ms' => 900]);
});

test('three lines to do again are one message, which also tells of the revision', function () {
    foreach (array_slice($this->lines, 0, 3) as $index => $line) {
        spoken($line);
        reword($line, "Nieuwe tekst {$index}.");
    }
    Notification::fake();
    revise();

    Notification::assertSentToTimes($this->player, RecordAgain::class, 1);
    Notification::assertSentTo($this->player, function (RecordAgain $notice) {
        $text = $notice->text();

        return $text->subject === 'Je moet 3 regels opnieuw inspreken' && str_contains(json_encode($text->items), 'Kortere dialoog');
    });
    Notification::assertNotSentTo($this->player, ScriptUpdated::class);
});

test('without that message the player still hears of the revision', function () {
    $this->player->prefer(NotificationType::RecordAgain, NotificationChannel::Email, false);
    spoken($this->lines[0]);
    reword($this->lines[0], 'Nieuwe tekst.');
    Notification::fake();
    revise();

    Notification::assertNotSentTo($this->player, RecordAgain::class);
    Notification::assertSentToTimes($this->player, ScriptUpdated::class, 1);
});

test('the director rejects a recording with a note', function () {
    $recording = spoken($this->lines[0]);
    judge($recording, ['approved' => false])->assertSessionHasErrors('note');
    judge($recording, ['approved' => false, 'note' => 'Iets rustiger.'])->assertSessionHasNoErrors();

    expect($recording->fresh()->only('status', 'director_note', 'reviewed_by'))->toBe([
        'status' => RecordingStatus::Rejected, 'director_note' => 'Iets rustiger.', 'reviewed_by' => $this->production->memberFor($this->director)->id,
    ]);
    $this->actingAs($this->player)->get(route('productions.recording.index', $this->production))
        ->assertInertia(fn ($page) => $page->where('counts.rejected', 1)->where('scenes.0.notes', ['Iets rustiger.']));

    judge($recording, ['approved' => true])->assertSessionHasNoErrors();
    expect($recording->fresh()->only('status', 'director_note'))->toBe(['status' => RecordingStatus::Ok, 'director_note' => null]);
});

test('only what was heard is judged', function () {
    $recording = spoken($this->lines[0]);
    judge($recording, ['approved' => false, 'note' => 'Rustiger.', 'tag' => 'older'])->assertSessionHasErrors('tag');
    $recording->update(['status' => RecordingStatus::Stale]);
    judge($recording, ['approved' => true])->assertSessionHasErrors('tag');

    expect($recording->fresh()->status)->toBe(RecordingStatus::Stale);
});

test('rejections of the same moment are one message', function () {
    [$first, $second, $third] = array_map(fn (Block $line) => spoken($line), array_slice($this->lines, 0, 3));
    judge($first, ['approved' => false, 'note' => 'Rustiger.']);
    $this->travel(2)->minutes();
    judge($second, ['approved' => false, 'note' => 'Harder.']);
    judge($third, ['approved' => false, 'note' => 'Sneller.']);
    judge($third, ['approved' => true]);

    Queue::assertPushed(SendRejections::class, 1);
    Queue::pushed(SendRejections::class)->sole()->handle();
    Notification::assertSentToTimes($this->player, RecordingRejected::class, 1);
    Notification::assertSentTo($this->player, function (RecordingRejected $notice) {
        $text = $notice->text();

        return $text->subject === '2 van je opnames zijn afgekeurd'
            && str_contains(json_encode($text->items), 'Harder.')
            // Others may see the screen of a phone.
            && ! str_contains($notice->pushBody($text), 'Harder.');
    });
});

test('a rejection that is taken back says nothing', function () {
    $recording = spoken($this->lines[0]);
    judge($recording, ['approved' => false, 'note' => 'Rustiger.']);
    judge($recording, ['approved' => true]);
    Queue::pushed(SendRejections::class)->sole()->handle();

    Notification::assertNotSentTo($this->player, RecordingRejected::class);
});

test('the director sees the players and their recordings', function () {
    spoken($this->lines[0]);
    spoken($this->lines[1], RecordingStatus::Rejected);

    $this->get(audioPage('index').'?member='.$this->member->id)->assertOk()->assertInertia(fn ($page) => $page
        ->component('productions/audio/index')
        ->where('players', fn ($players) => collect($players)->firstWhere('id', $this->member->id)['counts'] === ['done' => 1, 'todo' => count($this->lines) - 2, 'again' => 0, 'rejected' => 1])
        ->where('groups.0.key', 'everyone')
        ->where('chosen.member_id', $this->member->id)
        ->where('chosen.lines.0.recording.status', 'ok'));
});

test('counted for everyone at once is the same as one by one', function () {
    spoken($this->lines[0]);

    foreach (RecordingTodo::all($this->production) as $id => $todo) {
        expect($todo->counts())->toBe(RecordingTodo::of(ProductionMember::query()->findOrFail($id))->counts());
    }
});

test('the reminder goes to who still has lines to record', function () {
    $this->post(audioPage('remind'))->assertRedirect();
    Notification::assertSentToTimes($this->player, RecordingReminder::class, 1);

    foreach ($this->lines as $line) {
        spoken($line);
    }
    Notification::fake();
    $this->get(audioPage('index'))->assertInertia(fn ($page) => $page->where('toRemind', 0));
    $this->post(audioPage('remind'))->assertRedirect();
    Notification::assertNothingSent();
});

test('the director sees how often, and on which day', function () {
    $scene = $this->lines[0]->scene_id;
    $stat = PracticeStat::query()->create(['production_member_id' => $this->member->id, 'scene_id' => $scene, 'count' => 3, 'last_practiced_on' => '2026-11-08', 'since_revision' => 1]);

    $response = $this->get(audioPage('practice'))->assertOk();
    $response->assertInertia(fn ($page) => $page->where('revision', 1)->where('players', function ($players) use ($scene) {
        $player = collect($players)->firstWhere('id', $this->member->id);
        expect($player['practised'])->toBe([$scene => ['count' => 3, 'last_on' => '2026-11-08']])
            ->and($player['scene_ids'])->toContain($scene);

        return true;
    }));
    expect(json_encode($response->inertiaProps('players')))->not->toMatch('/\d\d:\d\d/');

    // The player sees the same.
    $this->actingAs($this->player)->get(route('productions.practice.index', $this->production))->assertInertia(fn ($page) => $page
        ->where('scenes', fn ($scenes) => collect($scenes)->firstWhere('id', $scene)['count'] === 3));

    // It starts again after a revision.
    $stat->update(['since_revision' => 0]);
    $this->actingAs($this->director)->get(audioPage('practice'))->assertInertia(fn ($page) => $page
        ->where('players', fn ($players) => collect($players)->every(fn ($player) => $player['practised'] === [])));
});

test('only the director gets there', function () {
    $recording = spoken($this->lines[0]);
    $writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create()->user;
    $note = ['tag' => $recording->tag(), 'approved' => false, 'note' => 'x'];

    foreach ([$this->player, $writer] as $user) {
        $this->actingAs($user);
        $this->get(audioPage('index'))->assertForbidden();
        $this->get(audioPage('practice'))->assertForbidden();
        $this->post(audioPage('remind'))->assertForbidden();
        $this->put(audioPage('review', $recording), $note)->assertForbidden();
    }

    $this->actingAs(User::factory()->create())->put(audioPage('review', $recording), $note)->assertNotFound();
    // Not by way of another production either.
    $other = Production::factory()->create();
    ProductionMember::factory()->for($other)->role(MemberRole::Director)->create(['user_id' => $this->director->id]);
    $this->actingAs($this->director)->put(route('productions.audio.review', [$other, $recording]), $note)->assertNotFound();
    expect($recording->fresh()->status)->toBe(RecordingStatus::Ok);
});
