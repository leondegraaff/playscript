<?php

use App\Models\Block;
use App\Models\Generation;
use App\Models\Production;
use App\Models\RevisionBlock;
use App\Models\Scene;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->production = Production::query()->sole();
    // The scene with both generations on stage.
    $this->scene = $this->production->scenes()->where('number', '3')->sole();
    $this->line = Block::factory()->for($this->scene)->create([
        'type' => 'dialogue',
        'character_id' => $this->production->characters()->where('name', 'Maria')->value('id'),
        'position' => 9999,
    ]);
    [$this->a, $this->b] = $this->production->generations()->orderBy('letter')->pluck('id')->all();
    $this->actingAs(User::query()->where('email', 'regie@example.com')->sole());
});

/** Sends the line as the editor does. */
function giveLine(array $extra): Block
{
    $line = test()->line->fresh();
    test()->postJson(route('productions.scenes.sync', [test()->production, $line->scene_id]), [
        'client' => (string) Str::uuid(), 'since' => 0, 'focus' => null,
        'upserts' => [[
            'uid' => $line->uid, 'base' => $line->version, 'type' => $line->type->value, 'character_id' => $line->character_id,
            'speaker' => $line->speaker, 'literal' => false, 'part_id' => $line->scene_part_id, 'content' => $line->content, ...$extra,
        ]],
    ])->assertOk()->assertJsonPath('refused', []);

    return $line->fresh();
}

function openLines(): array
{
    return array_column(test()->get(route('productions.show', test()->production))->inertiaProps('openLines'), 'scene');
}

test('a line gets a generation, and other tabs hear of it', function () {
    expect(giveLine(['generation_id' => $this->a])->generation_id)->toBe($this->a);

    $sent = $this->postJson(route('productions.scenes.sync', [$this->production, $this->scene]), ['client' => 'other', 'since' => 0])->json('blocks');
    expect(collect($sent)->firstWhere('uid', $this->line->uid)['generation_id'])->toBe($this->a);
});

test('only a line of dialogue has a generation, and one of this production', function () {
    expect(giveLine(['generation_id' => Generation::factory()->create()->id])->generation_id)->toBeNull();
    giveLine(['generation_id' => $this->a]);
    expect(giveLine(['generation_id' => $this->a, 'type' => 'free'])->generation_id)->toBeNull();
});

test('the dashboard names lines that two players could say', function () {
    $count = count(openLines());
    expect(array_unique(array_column(openLines(), 'id')))->toBe([$this->scene->id]);

    giveLine(['generation_id' => $this->b]);
    expect(openLines())->toHaveCount($count - 1);

    $this->actingAs(User::query()->where('email', 'speler@example.com')->sole());
    expect(openLines())->toBe([]);
});

test('a line lets go of a generation that leaves the scene', function () {
    $line = giveLine(['generation_id' => $this->b]);
    $change = fn (array $generations) => $this->patch(route('productions.scenes.update', [$this->production, $this->scene]), [
        ...$this->scene->only('number', 'title', 'setting'), 'status' => $this->scene->status->value, 'generations' => $generations,
    ])->assertSessionHasNoErrors();

    $change([$this->b]);
    expect($line->fresh()->generation_id)->toBe($this->b);

    $change([$this->a]);
    expect($line->fresh()->generation_id)->toBeNull()
        ->and($line->fresh()->version)->toBeGreaterThan($line->version)
        ->and(Scene::query()->find($this->scene->id)->text_version)->toBe($line->fresh()->version);
});

test('a revision keeps the generation, and only a real change is news', function () {
    $record = fn () => $this->post(route('productions.revisions.store', $this->production), ['summary' => 'Nieuw'])->assertSessionHasNoErrors();
    $last = fn () => RevisionBlock::query()->where('uid', $this->line->uid)->latest('id')->firstOrFail();

    $record();
    giveLine(['generation_id' => $this->a]);
    $record();
    expect($last()->generation_id)->toBe($this->a)
        ->and($last()->speaker)->toBe('Maria A')
        ->and($last()->changed_in_revision)->toBeNull();

    giveLine(['generation_id' => $this->b]);
    $record();
    expect($last()->changed_in_revision)->toBe(3);
});
