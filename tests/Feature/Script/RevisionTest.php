<?php

use App\Enums\MemberRole;
use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->production = Production::query()->sole();
    $this->scene = $this->production->scenes()->where('number', '1')->sole();
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->actingAs($this->director);
});

function record(string $summary = 'Eerste versie')
{
    return test()->post(route('productions.revisions.store', test()->production), ['summary' => $summary]);
}

/** Types in a paragraph, as the editor sends it. */
function retype(string $from, string $to, array $extra = []): Block
{
    $block = Block::query()->where('plain_text', $from)->sole();

    test()->postJson(route('productions.scenes.sync', [test()->production, $block->scene_id]), [
        'client' => (string) Str::uuid(), 'since' => 0, 'focus' => null,
        'upserts' => [[
            'uid' => $block->uid, 'base' => $block->version, 'type' => $block->type->value, 'character_id' => $block->character_id,
            'speaker' => $block->speaker, 'literal' => false, 'part_id' => $block->scene_part_id,
            'content' => [['type' => 'text', 'text' => $to]], ...$extra,
        ]],
    ])->assertOk()->assertJsonPath('refused', []);

    return $block->fresh();
}

function changedLines(): array
{
    return test()->actingAs(test()->player)
        ->get(route('productions.show', test()->production))
        ->inertiaProps('changed');
}

test('a player sees the own lines that changed in a new revision', function () {
    record();
    retype('Antoon, de lamp knippert weer.', 'Antoon, die lamp knippert weer.');
    retype('Een lamp kan niet moe zijn.', 'Een lamp wordt niet moe.');
    retype('Nu wel.', 'Nu wel, ja.');
    record('Lampen')->assertSessionHasNoErrors();

    expect(array_column(changedLines(), 'text'))->toBe(['Antoon, die lamp knippert weer.', 'Een lamp wordt niet moe.']);

    $html = $this->get(route('productions.print.show', [$this->production, 'script', 'role' => 'mine']))->getContent();
    expect(substr_count($html, 'R2</span>'))->toBe(3)
        ->and($html)->toContain('Revisie 2 ·')->not->toContain('Werkversie');
});

test('the first revision changes nothing', function () {
    record();
    expect(changedLines())->toBe([]);
});

test('a small change is no news, once', function () {
    record();
    $block = retype('Een lamp kan niet moe zijn.', 'Een lamp kan niet moe zijn!', ['minor' => true]);
    expect($block->minor_change)->toBeTrue();
    record();

    expect(changedLines())->toBe([])
        ->and($block->fresh()->minor_change)->toBeFalse()
        ->and($block->fresh()->version)->toBe($this->scene->fresh()->text_version);

    $this->actingAs($this->director);
    retype('Een lamp kan niet moe zijn!', 'Lampen worden moe.');
    record();
    expect(array_column(changedLines(), 'text'))->toBe(['Lampen worden moe.']);
});

test('an old revision stays as it was, also when the scene is gone', function () {
    record();
    retype('Een lamp kan niet moe zijn.', 'Iets anders.');
    $number = $this->scene->id;
    $this->delete(route('productions.scenes.destroy', [$this->production, $this->scene]));

    $this->get(route('productions.print.show', [$this->production, 'script', 'revision' => 1, 'scene' => $number]))
        ->assertOk()
        ->assertSee('Een lamp kan niet moe zijn.')
        ->assertSee('Revisie 1')
        ->assertDontSee('Iets anders.');

    // The other scenes stand there too, in the order of then.
    $this->get(route('productions.print.show', [$this->production, 'script', 'revision' => 1]))
        ->assertSeeInOrder(['Scène 1 · De lamp gaat uit', 'Scène 2 · Drie brieven', 'Scène 3 · Weer licht']);
});

test('the paper says that the text went on after the revision', function () {
    record();
    retype('Nu wel.', 'Nu niet.');

    $this->get(route('productions.print.show', [$this->production, 'changeovers']))->assertSee('Werkversie na revisie 1');
});

test('two versions stand side by side', function () {
    record();
    retype('Een lamp kan niet moe zijn.', 'Een lamp wordt niet moe.');
    Block::query()->where('plain_text', 'Nu wel.')->delete();
    $this->scene->blocks()->create([
        'uid' => (string) Str::uuid(), 'type' => 'free', 'content' => [['type' => 'text', 'text' => 'Nieuw.']],
        'plain_text' => 'Nieuw.', 'position' => 1, 'version' => 1,
    ]);

    $kinds = fn (array $rows) => array_values(array_filter(array_column($rows, 'kind'), fn ($kind) => $kind !== 'same'));
    $page = $this->get(route('productions.revisions.compare', $this->production))->assertOk();

    expect($page->inertiaProps('scenes.0.changes'))->toBe(3)
        ->and($page->inertiaProps('scenes.1.changes'))->toBe(0)
        ->and($kinds($page->inertiaProps('rows')))->toBe(['added', 'changed', 'removed']);

    // Against itself there is nothing to see.
    record();
    $page = $this->get(route('productions.revisions.compare', [$this->production, 'from' => 2]));
    expect($page->inertiaProps('scenes.0.changes'))->toBe(0);
});

test('only admin and director record a revision, and nobody puts one back', function () {
    foreach ([[MemberRole::Writer, 403], [MemberRole::Actor, 403], [MemberRole::Director, 302]] as [$role, $status]) {
        $this->actingAs(ProductionMember::factory()->for($this->production)->role($role)->create()->user);
        record()->assertStatus($status);
    }

    $revisions = route('productions.revisions.index', $this->production);
    $this->delete("{$revisions}/1")->assertNotFound();
    $this->get($revisions)->assertInertia(fn ($page) => $page->has('revisions', 1));
});
