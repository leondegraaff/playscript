<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Cue;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\RunningOrder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->technician = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Tech)->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->actingAs($this->director->user);

    foreach (['1', '2'] as $number) {
        $this->{"scene{$number}"} = Scene::factory()->for($this->production)->create(['number' => $number]);
        RunningOrder::insert($this->production, $this->{"scene{$number}"}, null);
    }
});

/** One paragraph in which each of these words is marked. */
function cueLine(Scene $scene, string $uid, array $marks, ?string $speaker = null): void
{
    $base = $scene->blocks()->where('uid', $uid)->value('version');
    test()->postJson(route('productions.scenes.sync', [test()->production, $scene]), [
        'client' => 'tab', 'since' => 0, 'focus' => null,
        'upserts' => [[
            'uid' => $uid, 'base' => $base, 'type' => $speaker === null ? 'direction' : 'dialogue', 'character_id' => null, 'speaker' => $speaker, 'literal' => false, 'part_id' => null,
            'content' => [['type' => 'text', 'text' => 'Dan '], ...array_map(fn (array $mark) => ['type' => 'text', 'text' => $mark[1], 'marks' => [[
                'type' => 'annotation',
                'attrs' => ['id' => $mark['id'] ?? (string) Str::uuid(), 'kind' => $mark[0], 'subjects' => [], 'direction' => null, 'note' => $mark['note'] ?? null],
            ]]], $marks)],
        ]],
    ])->assertOk()->assertJsonPath('refused', []);
}

/** @return array<string, string> what each cue is, in the order of the list */
function cueList(): array
{
    return collect(test()->get(route('productions.cues.index', test()->production))->assertOk()->inertiaProps('cues'))->pluck('text', 'label')->all();
}

test('a mark for light gives a cue with the next number, and takes it along', function () {
    [$uid, $id] = [(string) Str::uuid(), (string) Str::uuid()];
    cueLine($this->scene1, $uid, [['light', 'donker']]);
    cueLine($this->scene2, (string) Str::uuid(), [['sound', 'de bel', 'note' => 'Deurbel']], 'Marilou');
    $second = (string) Str::uuid();
    cueLine($this->scene2, $second, [['light', 'licht', 'id' => $id]]);

    expect(cueList())->toBe(['L1' => 'donker', 'G1' => 'Deurbel', 'L2' => 'licht'])
        ->and(Cue::query()->pluck('status')->unique()->all())->toHaveCount(1);
    $this->get(route('productions.cues.index', $this->production))
        ->assertInertia(fn ($page) => $page->where('cues.0.moment', 'donker')->where('cues.1.moment', 'Marilou: "Dan de bel"')->where('cues.1.scene.number', '2'));

    $this->actingAs($this->technician->user)
        ->patch(route('productions.cues.update', [$this->production, Cue::query()->where('mark_id', $id)->sole()]), ['description' => 'Ledstrip aan', 'status' => 'programmed'])
        ->assertSessionHasNoErrors();
    $cue = Cue::query()->where('mark_id', $id)->sole();
    $this->delete(route('productions.cues.destroy', [$this->production, $cue]))->assertSessionHasErrors('cue');

    // The mark goes, the cue stays until someone removes it.
    $this->actingAs($this->director->user);
    cueLine($this->scene2, $second, []);
    expect($cue->fresh()->orphaned_at)->not->toBeNull()
        ->and($cue->fresh()->label())->toBe('L2');

    // Undo.
    cueLine($this->scene2, $second, [['light', 'licht', 'id' => $id]]);
    expect($cue->fresh())->orphaned_at->toBeNull()->label()->toBe('L2')->text()->toBe('Ledstrip aan')
        ->and($cue->fresh()->status->value)->toBe('programmed');
});

test('a cue in between gets a letter and a number of its own after renumbering', function () {
    [$first, $third] = [(string) Str::uuid(), (string) Str::uuid()];
    cueLine($this->scene1, (string) Str::uuid(), [['light', 'een'], ['light', 'twee', 'id' => $first]]);
    cueLine($this->scene2, (string) Str::uuid(), [['light', 'drie', 'id' => $third]]);
    cueLine($this->scene1, (string) Str::uuid(), [['light', 'tussen']]);
    cueLine($this->scene1, (string) Str::uuid(), [['light', 'nog een']]);

    expect(cueList())->toBe(['L1' => 'een', 'L2' => 'twee', 'L2a' => 'tussen', 'L2b' => 'nog een', 'L3' => 'drie']);

    $this->actingAs($this->technician->user);
    $this->post(route('productions.cues.store', $this->production), [
        'kind' => 'light', 'scene_id' => $this->scene1->id, 'moment' => 'Bij aanvang', 'description' => 'Zaallicht uit', 'status' => 'open',
    ])->assertSessionHasNoErrors();
    expect(array_key_first(cueList()))->toBe('L0');

    $this->put(route('productions.cues.renumber', $this->production))->assertSessionHasNoErrors();
    expect(cueList())->toBe(['L1' => 'Zaallicht uit', 'L2' => 'een', 'L3' => 'twee', 'L4' => 'tussen', 'L5' => 'nog een', 'L6' => 'drie']);
});

test('a number in the running order gives a cue to start it', function () {
    cueLine($this->scene2, (string) Str::uuid(), [['sound', 'claxon']]);
    $rows = $this->production->runningOrder()->pluck('id');
    $this->post(route('productions.music.store', $this->production), ['title' => 'Avond', 'after' => $rows[0]])->assertSessionHasNoErrors();

    expect(cueList())->toBe(['G0' => 'Start Avond', 'G1' => 'claxon']);
    $this->get(route('productions.cues.index', $this->production))
        ->assertInertia(fn ($page) => $page->where('cues.0.moment', 'Einde scène')->where('cues.0.scene.number', '1'));

    $item = MusicItem::query()->sole();
    $this->patch(route('productions.music.update', [$this->production, $item]), ['title' => 'Morgen']);
    $order = $this->production->runningOrder()->get()->keyBy('position');
    $this->put(route('productions.running-order.update', $this->production), ['items' => [['id' => $order[1]->id], ['id' => $order[0]->id], ['id' => $order[2]->id]]])->assertSessionHasNoErrors();
    expect(cueList())->toBe(['G0' => 'Start Morgen', 'G1' => 'claxon']);
    $this->get(route('productions.cues.index', $this->production))->assertInertia(fn ($page) => $page->where('cues.0.moment', 'Bij aanvang'));

    $this->delete(route('productions.music.destroy', [$this->production, $item]));
    expect(Cue::query()->whereNotNull('orphaned_at')->sole()->text())->toBe('Start Morgen');

    $this->get(route('productions.cues.follow', $this->production))->assertInertia(fn ($page) => $page->has('cues', 1));
    $this->get(route('productions.print.show', [$this->production, 'cues']))->assertOk()->assertSee('claxon')->assertDontSee('Start Morgen');
});

test('a scene that goes takes its cues out of the list, not away', function () {
    cueLine($this->scene2, (string) Str::uuid(), [['light', 'donker']]);
    $this->delete(route('productions.scenes.destroy', [$this->production, $this->scene2]));

    expect(Cue::query()->sole())->orphaned_at->not->toBeNull()->scene_id->toBeNull();
    $this->delete(route('productions.cues.destroy', [$this->production, Cue::query()->sole()]))->assertSessionHasNoErrors();
    expect(Cue::query()->count())->toBe(0);
});

test('others read the cue list', function () {
    $player = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create();
    cueLine($this->scene1, (string) Str::uuid(), [['light', 'donker']]);
    $this->actingAs($player->user);

    expect(cueList())->toBe(['L1' => 'donker']);
    $this->put(route('productions.cues.renumber', $this->production))->assertForbidden();
    $this->patch(route('productions.cues.update', [$this->production, Cue::query()->sole()]), ['status' => 'programmed'])->assertForbidden();
});
