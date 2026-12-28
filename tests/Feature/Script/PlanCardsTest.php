<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\SceneStatus;
use App\Models\Block;
use App\Models\Cue;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\RunningOrder;
use App\Support\SceneText;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create();
    $this->actingAs($this->writer->user);
});

/** @return list<int> the rows of the plan, in order */
function planRowIds(Production $production): array
{
    return $production->planOrder()->pluck('id')->all();
}

test('a play of eight scenes is planned, moved and started from a card', function () {
    foreach (range(1, 8) as $number) {
        $this->post(route('productions.plan.store', $this->production), ['title' => "Kaart {$number}", 'setting' => 'De kade', 'summary' => 'Er verandert iets.'])
            ->assertSessionHasNoErrors();
    }

    $this->get(route('productions.plan.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('productions/scene-plan')
        ->has('rows', 8)
        ->where('rows.0.scene', fn ($scene) => $scene['title'] === 'Kaart 1' && $scene['number'] === null && $scene['status'] === 'planned' && $scene['summary'] === 'Er verandert iets.'));
    $this->get(route('productions.script', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->has('runningOrder', 0));

    $ids = planRowIds($this->production);
    $this->put(route('productions.plan.order', $this->production), ['items' => [$ids[7], ...array_slice($ids, 0, 7)]])->assertSessionHasNoErrors();
    expect(planTitles($this->production))->toBe(['Kaart 8', ...array_map(fn (int $number) => "Kaart {$number}", range(1, 7))]);

    $scene = $this->production->planScenes()->firstWhere('title', 'Kaart 3');
    $this->post(route('productions.plan.start', [$this->production, $scene]))
        ->assertRedirect(route('productions.scenes.show', [$this->production, $scene]));

    $this->get(route('productions.scenes.show', [$this->production, $scene]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('plan.summary', 'Er verandert iets.')
        ->has('runningOrder', 1)
        ->where('runningOrder.0.scene.number', '1')
        ->where('runningOrder.0.scene.status', 'sketch'));
    expect($scene->blocks()->count())->toBe(0);
});

test('a started scene gets the next free number', function () {
    startedScene($this->production, '4a');
    startedScene($this->production, 'Proloog');
    $scene = plannedScene($this->production);

    $this->post(route('productions.plan.start', [$this->production, $scene]));
    expect($scene->refresh()->number)->toBe('5')->and($scene->status)->toBe(SceneStatus::Sketch);

    // Twice is once.
    $this->post(route('productions.plan.start', [$this->production, $scene]))->assertRedirect();
    expect($scene->refresh()->number)->toBe('5');
});

test('there is one order: a move here is a move in the editor', function () {
    $one = startedScene($this->production, '1');
    plannedScene($this->production, null, ['title' => 'Plan']);
    $two = startedScene($this->production, '2');
    [$first, $plan, $second] = planRowIds($this->production);

    $this->put(route('productions.plan.order', $this->production), ['items' => [$second, $first, $plan]])->assertSessionHasNoErrors();
    $order = array_column(array_column(RunningOrder::toArray($this->production), 'scene'), 'id');
    expect($order)->toBe([$two->id, $one->id]);

    // Made on a screen that did not know of the third row.
    $this->put(route('productions.plan.order', $this->production), ['items' => [$first, $second]])->assertSessionHasErrors('items');
});

test('a card changes only the fields that were sent', function () {
    $scene = plannedScene($this->production, null, ['title' => 'Hoogwater', 'setting' => 'De kade', 'summary' => 'Oud']);
    $url = route('productions.plan.update', [$this->production, $scene]);

    $this->patch($url, ['summary' => 'Nieuw'])->assertSessionHasNoErrors();
    expect($scene->refresh()->only('title', 'setting', 'summary'))->toBe(['title' => 'Hoogwater', 'setting' => 'De kade', 'summary' => 'Nieuw']);
    $this->patch($url, ['summary' => ''])->assertSessionHasNoErrors();
    expect($scene->refresh()->summary)->toBeNull();
    $this->patch($url, ['title' => ''])->assertSessionHasErrors('title');
    $this->patch($url, ['summary' => str_repeat('a', 281)])->assertSessionHasErrors('summary');
    $this->patch($url, ['status' => 'written', 'number' => '3'])->assertSessionHasNoErrors();
    expect($scene->refresh()->status)->toBe(SceneStatus::Planned)->and($scene->number)->toBeNull();
    $this->post(route('productions.plan.store', $this->production), ['summary' => 'Zonder titel'])->assertSessionHasErrors('title');
});

test('a scene goes back to planned as long as nothing was done with it', function () {
    $scene = startedScene($this->production, '1');
    // An editor that was open leaves an empty paragraph.
    Block::factory()->for($scene)->create(['plain_text' => '', 'content' => []]);
    $this->get(route('productions.plan.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->where('rows.0.scene.is_in_use', false));

    $this->delete(route('productions.plan.stop', [$this->production, $scene]))->assertSessionHasNoErrors();
    expect($this->production->scenes()->count())->toBe(0)
        ->and($this->production->planScenes()->sole()->only('number', 'status'))->toBe(['number' => null, 'status' => SceneStatus::Planned]);
});

test('a scene that holds something stays', function (Closure $fill) {
    $scene = startedScene($this->production, '1');
    $fill($scene, $this->production);
    $this->get(route('productions.plan.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->where('rows.0.scene.is_in_use', true));

    $this->delete(route('productions.plan.stop', [$this->production, $scene]))->assertSessionHasErrors('scene');
    expect($scene->refresh()->status)->toBe(SceneStatus::Sketch)->and($scene->number)->toBe('1');
})->with([
    'text' => [fn (Scene $scene) => Block::factory()->for($scene)->create()],
    'a speaker without words' => [fn (Scene $scene) => Block::factory()->for($scene)->create(['plain_text' => '', 'content' => [], 'type' => 'dialogue', 'speaker' => 'Vera'])],
    'an event' => [fn (Scene $scene, Production $production) => $production->events()->create([
        'kind' => 'rehearsal', 'date' => '2030-01-05', 'start_time' => '19:30', 'end_time' => '21:30', 'status' => 'draft',
    ])->scenes()->create(['scene_id' => $scene->id, 'start_time' => '19:30', 'position' => 0])],
    'a comment' => [fn (Scene $scene) => $scene->comments()->create(['body' => 'Hoi', 'author' => 'Vera', 'block_uid' => (string) Str::uuid()])],
    'the light at the start' => [fn (Scene $scene) => $scene->techStates()->create(['kind' => 'light', 'name' => 'Blauw'])],
    'a cue' => [fn (Scene $scene, Production $production) => $production->cues()->save((new Cue)->forceFill(['scene_id' => $scene->id, 'kind' => 'light', 'number' => 10]))],
]);

test('only a planned scene is removed here', function () {
    $planned = plannedScene($this->production);
    $started = startedScene($this->production, '1');

    $this->delete(route('productions.plan.destroy', [$this->production, $planned]))->assertSessionHasNoErrors();
    $this->delete(route('productions.plan.destroy', [$this->production, $started]))->assertNotFound();
    expect($this->production->planScenes()->pluck('id')->all())->toBe([$started->id])
        ->and($this->production->planOrder()->count())->toBe(1);
});

test('music stands in the plan and a cue follows the scene that begins', function () {
    startedScene($this->production, '1');
    $scene = plannedScene($this->production);
    $music = $this->production->musicItems()->create(['title' => 'Wals']);
    RunningOrder::insert($this->production, $music, null);
    expect($this->production->planOrder()->pluck('item_type')->all())->toBe(['scene', 'scene', 'music_item']);

    $this->post(route('productions.plan.start', [$this->production, $scene]));
    expect($this->production->cues()->sole()->scene_id)->toBe($scene->id);
});

test('the plan is not there for whoever does not write', function (MemberRole $role, ?Department $department) {
    $scene = plannedScene($this->production);
    $this->actingAs(ProductionMember::factory()->for($this->production)->role($role, $department)->create()->user);

    $this->get(route('productions.plan.index', $this->production))->assertNotFound();
    $this->post(route('productions.plan.store', $this->production), ['title' => 'X'])->assertNotFound();
    $this->put(route('productions.plan.order', $this->production), ['items' => []])->assertNotFound();

    // A scene that exists answers as one that does not.
    foreach ([$scene->id, $scene->id + 100] as $id) {
        $this->patch(route('productions.plan.update', [$this->production, $id]), ['title' => 'X'])->assertNotFound();
        $this->post(route('productions.plan.start', [$this->production, $id]))->assertNotFound();
        $this->delete(route('productions.plan.destroy', [$this->production, $id]))->assertNotFound();
    }

    $started = startedScene($this->production, '1');
    $started->update(['summary' => 'Kern']);
    $this->get(route('productions.scenes.show', [$this->production, $started]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('plan', null));
})->with([
    'player' => [MemberRole::Actor, null],
    'department' => [MemberRole::Department, Department::Set],
]);

test('a scene of another production is not found', function () {
    $scene = plannedScene(Production::factory()->create());

    $this->patch(route('productions.plan.update', [$this->production, $scene]), ['title' => 'X'])->assertNotFound();
});

test('a closed production keeps its plan as it was', function () {
    $scene = plannedScene($this->production);
    $this->production->forceFill(['closed_at' => now()])->save();

    $this->get(route('productions.plan.index', $this->production))->assertOk();
    $this->patch(route('productions.plan.update', [$this->production, $scene]), ['title' => 'X'])->assertForbidden();
    $this->post(route('productions.plan.start', [$this->production, $scene]))->assertForbidden();
});

test('the menu opens the tab that was used last', function () {
    $open = route('productions.script.open', $this->production);
    $this->get($open)->assertRedirect(route('productions.ideas.index', $this->production));
    plannedScene($this->production);
    $this->get($open)->assertRedirect(route('productions.plan.index', $this->production));

    startedScene($this->production, '1');
    $this->get($open)->assertRedirect(route('productions.script', $this->production));
    $this->get(route('productions.plan.index', $this->production));
    $this->get($open)->assertRedirect(route('productions.plan.index', $this->production));
    $this->get(route('productions.script', $this->production));
    $this->get($open)->assertRedirect(route('productions.script', $this->production));

    $this->actingAs(ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create()->user);
    $this->get($open)->assertRedirect(route('productions.script', $this->production));
});

test('the core of a scene is not in its text and not in a revision', function () {
    $scene = startedScene($this->production, '1');
    Block::factory()->for($scene)->create();
    $this->patch(route('productions.plan.update', [$this->production, $scene]), ['summary' => 'HeelGeheim'])->assertSessionHasNoErrors();
    $this->actingAs(ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create()->user);
    $this->post(route('productions.revisions.store', $this->production), ['summary' => 'Eerste'])->assertSessionHasNoErrors();

    expect(json_encode(SceneText::since($scene, $this->writer, 0)))->not->toContain('HeelGeheim')
        ->and((string) $this->production->revisions()->sole()->toJson())->not->toContain('HeelGeheim');
});
