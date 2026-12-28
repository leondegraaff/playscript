<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\PropCheck;
use App\Models\Scene;
use App\Support\RunningOrder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo('2026-12-22 17:00');
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->keeper = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Props)->create();
    $this->actingAs($this->director->user);

    foreach (['1', '4', '8'] as $number) {
        $this->{"scene{$number}"} = Scene::factory()->for($this->production)->create(['number' => $number]);
        RunningOrder::insert($this->production, $this->{"scene{$number}"}, null);
    }
});

/** A paragraph with these props marked, as the editor sends it. */
function markProps(Scene $scene, Prop ...$props): Block
{
    $uid = (string) Str::uuid();
    writeBlock($scene, $uid, null, array_map(fn (Prop $prop) => ['type' => 'text', 'text' => $prop->name, 'marks' => [[
        'type' => 'annotation',
        'attrs' => ['id' => (string) Str::uuid(), 'kind' => 'prop', 'subjects' => [$prop->id], 'direction' => null, 'note' => null],
    ]]], $props));

    return $scene->blocks()->where('uid', $uid)->sole();
}

function writeBlock(Scene $scene, string $uid, ?int $base, array $content): void
{
    test()->postJson(route('productions.scenes.sync', [test()->production, $scene]), [
        'client' => 'tab', 'since' => 0, 'focus' => null,
        'upserts' => [['uid' => $uid, 'base' => $base, 'type' => 'direction', 'character_id' => null, 'speaker' => null, 'literal' => false, 'part_id' => null, 'content' => $content]],
    ])->assertOk()->assertJsonPath('refused', []);
}

function newProp(string $name, array $extra = []): Prop
{
    return test()->production->props()->create(['name' => $name, ...$extra]);
}

function recordRevision(): void
{
    test()->post(route('productions.revisions.store', test()->production), ['summary' => 'Versie'])->assertSessionHasNoErrors();
}

function propRows(): array
{
    return collect(test()->get(route('productions.props.index', test()->production))->assertOk()->inertiaProps('props'))->keyBy('name')->all();
}

test('a prop marked for the first time is to be found and nobodys', function () {
    $id = $this->postJson(route('productions.props.store', $this->production), ['name' => 'Sleutelbos'])->assertOk()->json('id');
    markProps($this->scene4, Prop::query()->findOrFail($id));

    expect(propRows()['Sleutelbos'])->toMatchArray(['status' => 'to_find', 'group' => 'todo', 'owner' => null])
        ->and(array_column(array_column(propRows()['Sleutelbos']['uses'], 'scene'), 'number'))->toBe(['4']);
});

test('a prop that is no longer in the script falls out with its costs', function () {
    $video = newProp('Plaat Zomerhits', ['cost_cents' => 650]);
    $byHand = newProp('Reservelamp');
    $block = markProps($this->scene1, $video);
    recordRevision();
    writeBlock($this->scene1, $block->uid, $block->version, [['type' => 'text', 'text' => 'Leeg']]);
    expect($video->fresh()->orphaned_at)->toBeNull();

    recordRevision();

    expect(propRows()['Plaat Zomerhits'])->toMatchArray(['is_orphaned' => true, 'cost_cents' => 650, 'uses' => []])
        ->and($byHand->fresh()->orphaned_at)->toBeNull();

    // Marked again, also with undo, it is back.
    markProps($this->scene4, $video);
    expect($video->fresh()->orphaned_at)->toBeNull();
});

test('a mark can point at a prop that fell out', function () {
    $video = newProp('Plaat Zomerhits');
    $tape = newProp('Band');
    $video->forceFill(['orphaned_at' => now()])->save();
    $block = markProps($this->scene1, $tape);
    $words = $block->plain_text;
    $mark = $this->get(route('productions.props.index', $this->production))->inertiaProps('marks')[0];
    expect($mark['label'])->toBe('Scène 1: Band');

    $this->actingAs($this->keeper->user)
        ->put(route('productions.props.relink', [$this->production, $video]), ['mark' => $mark['id']])
        ->assertSessionHasNoErrors();

    expect($video->fresh()->orphaned_at)->toBeNull()
        ->and($block->fresh()->plain_text)->toBe($words)
        ->and($block->fresh()->version)->toBeGreaterThan($block->version)
        ->and(Annotation::query()->sole()->subject_id)->toBe($video->id);

    // Not while someone else is in that paragraph.
    $block->update(['locked_by' => $this->director->id, 'locked_at' => now()]);
    $this->put(route('productions.props.relink', [$this->production, $tape]), ['mark' => $mark['id']])->assertSessionHasErrors('mark');
});

test('costs are only sent to who may know them', function () {
    newProp('Taart', ['cost_cents' => 1200]);
    $player = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create();
    newProp('Brief', ['cost_cents' => 300, 'owner_member_id' => $player->id]);

    $this->actingAs($player->user);
    expect(propRows()['Taart'])->not->toHaveKey('cost_cents')
        ->and(propRows()['Brief'])->toMatchArray(['cost_cents' => 300, 'can_edit' => false, 'can_progress' => true]);

    $this->actingAs($this->keeper->user);
    expect(propRows()['Taart']['cost_cents'])->toBe(1200);
});

describe('ticking off', function () {
    beforeEach(function () {
        $this->show = $this->production->events()->create([
            'kind' => 'performance', 'date' => '2026-12-22', 'start_time' => '19:30', 'end_time' => '22:00', 'status' => 'published', 'published_at' => now(), 'location' => 'Zaal',
        ]);
        $this->videos = newProp('Platen', ['location' => 'Toonbank', 'status' => 'found']);
        $this->keys = newProp('Sleutelbos');
        markProps($this->scene1, $this->videos, $this->keys);
        markProps($this->scene8, $this->videos);
        markProps($this->scene8, $this->videos);
        $this->actingAs($this->keeper->user);
    });

    function tick(Prop $prop, Scene $scene, bool $isChecked = true, string $round = 'preset')
    {
        return test()->put(route('productions.prop-checks.update', test()->production), [
            'event_id' => test()->show->id, 'prop_id' => $prop->id, 'scene_id' => $scene->id, 'round' => $round, 'is_checked' => $isChecked,
        ]);
    }

    function checklist(string $round = 'preset'): array
    {
        $scenes = test()->get(route('productions.prop-checks.index', [test()->production, 'round' => $round]))->assertOk()->inertiaProps('scenes');

        return collect($scenes)->mapWithKeys(fn (array $row) => [$row['scene']['number'] => collect($row['props'])->pluck('is_checked', 'name')->all()])->all();
    }

    test('a tick is for one evening and one round, and says nothing about the prop', function () {
        tick($this->videos, $this->scene1)->assertSessionHasNoErrors();

        expect(checklist())->toBe(['1' => ['Platen' => true, 'Sleutelbos' => false], '8' => ['Platen' => false]])
            ->and(checklist('during'))->toBe(['1' => ['Platen' => false, 'Sleutelbos' => false], '8' => ['Platen' => false]])
            ->and($this->videos->fresh()->status->value)->toBe('found');

        tick($this->videos, $this->scene1, false);
        expect(PropCheck::query()->count())->toBe(0);
    });

    test('two people at once make one tick', function () {
        tick($this->videos, $this->scene1);
        $this->actingAs($this->director->user);
        tick($this->videos, $this->scene1)->assertSessionHasNoErrors();

        expect(PropCheck::query()->sole()->checked_by)->toBe($this->keeper->id)
            ->and(checklist()['1']['Platen'])->toBeTrue();
    });

    test('everything goes back once, after its last scene', function () {
        expect(checklist('strike'))->toBe(['1' => ['Sleutelbos' => false], '8' => ['Platen' => false]]);
    });

    test('others look and do not tick, and a draft is not there', function () {
        $player = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create();
        $this->actingAs($player->user);
        tick($this->videos, $this->scene1)->assertForbidden();
        expect(checklist())->toHaveCount(2);

        $this->show->update(['status' => 'draft']);
        $this->get(route('productions.prop-checks.index', [$this->production, 'event' => $this->show->id]))
            ->assertInertia(fn ($page) => $page->where('event', null)->where('days', []));
    });
});
