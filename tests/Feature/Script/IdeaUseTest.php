<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\SceneStatus;
use App\Models\Idea;
use App\Models\IdeaUse;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake();
    $this->production = Production::factory()->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Noor']);
    $this->idea = ideaBy($this->writer, 'Hanna hoort het van een ander.');
    $this->actingAs($this->writer->user);
});

/** @param array<string, mixed> $data */
function makeFrom(Idea $idea, string $kind, array $data): TestResponse
{
    $route = ['scene' => 'plan.store', 'character' => 'characters.store', 'prop' => 'props.store'][$kind];

    return test()->post(route("productions.{$route}", $idea->production), [...$data, 'idea' => $idea->id]);
}

/** @return list<array<string, mixed>> as the board shows them */
function usesOf(Idea $idea): array
{
    $uses = [];
    test()->get(route('productions.ideas.index', $idea->production))->assertInertia(function (AssertableInertia $page) use ($idea, &$uses) {
        $uses = collect($page->toArray()['props']['ideas'])->firstWhere('id', $idea->id)['uses'];
    });

    return $uses;
}

function undoUse(Idea $idea): TestResponse
{
    return test()->delete(route('productions.idea-uses.undo', [$idea->production, $idea, $idea->uses()->firstOrFail()]));
}

test('an idea becomes a scene at the end of the plan, and says so', function () {
    startedScene($this->production, 'Mist');
    makeFrom($this->idea, 'scene', ['title' => 'Hoogwater', 'summary' => 'Hanna hoort het van een ander.'])->assertSessionHasNoErrors();

    $scene = $this->production->planScenes()->firstWhere('title', 'Hoogwater');
    expect(planTitles($this->production))->toBe(['Scene Mist', 'Hoogwater'])
        ->and($scene->status)->toBe(SceneStatus::Planned)
        ->and(usesOf($this->idea))->toBe([[
            'id' => IdeaUse::query()->sole()->id, 'type' => 'scene', 'thing_id' => $scene->id, 'name' => 'Hoogwater', 'is_planned' => true, 'can_undo' => true,
        ]]);

    $this->get(route('productions.plan.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('rows.1.scene.ideas', [['id' => $this->idea->id, 'text' => 'Hanna hoort het van een ander.', 'url' => null]])
        ->where('rows.0.scene.ideas', []));
});

test('an idea becomes a character', function () {
    makeFrom($this->idea, 'character', ['name' => 'Hanna', 'aliases' => 'Han, Hannie', 'kind' => 'lead'])->assertSessionHasNoErrors();
    expect(usesOf($this->idea)[0])->toMatchArray(['type' => 'character', 'name' => 'Hanna', 'can_undo' => true]);

    undoUse($this->idea)->assertSessionHasNoErrors();
    expect($this->production->characters()->count())->toBe(0)->and(usesOf($this->idea))->toBe([]);
});

test('an idea becomes a prop with a photo of its own', function () {
    $this->idea->update(['photo_path' => UploadedFile::fake()->image('lamp.jpg')->store('x')]);
    makeFrom($this->idea, 'prop', ['name' => 'Stormlamp', 'note' => 'Van zolder'])->assertSessionHasNoErrors();
    $prop = $this->production->props()->sole();

    expect($prop->note)->toBe('Van zolder')->and($prop->photo_path)->not->toBeNull()->not->toBe($this->idea->refresh()->photo_path);
    Storage::assertExists([$prop->photo_path, $this->idea->photo_path]);

    undoUse($this->idea)->assertSessionHasNoErrors();
    expect($this->production->props()->count())->toBe(0);
    Storage::assertMissing($prop->photo_path);
    Storage::assertExists($this->idea->photo_path);
});

test('undoing takes the scene out of the plan again and leaves the idea', function () {
    makeFrom($this->idea, 'scene', ['title' => 'Hoogwater'])->assertSessionHasNoErrors();
    undoUse($this->idea)->assertSessionHasNoErrors();

    expect(planTitles($this->production))->toBe([])
        ->and($this->production->planScenes()->count())->toBe(0)
        ->and($this->idea->refresh()->text)->toBe('Hanna hoort het van een ander.');
});

test('what somebody worked on is not undone', function (string $kind, array $data, Closure $work) {
    makeFrom($this->idea, $kind, $data)->assertSessionHasNoErrors();
    $work($this->production, $this->idea);

    expect(usesOf($this->idea)[0]['can_undo'])->toBeFalse();
    undoUse($this->idea)->assertSessionHasErrors('idea');
    expect($this->idea->uses()->count())->toBe(1);
})->with([
    'another title' => ['scene', ['title' => 'A'], fn (Production $production) => $production->planScenes()->sole()->update(['title' => 'B'])],
    'someone in it' => ['scene', ['title' => 'A'], fn (Production $production) => $production->planScenes()->sole()->plannedCharacters()->attach($production->characters()->create(['name' => 'Vera', 'kind' => 'lead', 'position' => 1]))],
    'started' => ['scene', ['title' => 'A'], fn (Production $production) => $production->planScenes()->sole()->update(['number' => '1', 'status' => SceneStatus::Sketch])],
    'another idea on it' => ['scene', ['title' => 'A'], function (Production $production, Idea $idea) {
        ideaBy($production->members()->firstOrFail(), 'Nog een')->uses()->create(['usable_type' => 'scene', 'usable_id' => $production->planScenes()->sole()->id]);
    }],
    'another alias' => ['character', ['name' => 'Hanna', 'kind' => 'lead'], fn (Production $production) => $production->characters()->sole()->aliases()->create(['alias' => 'Han'])],
    'planned in a scene' => ['character', ['name' => 'Hanna', 'kind' => 'lead'], fn (Production $production) => plannedScene($production)->plannedCharacters()->attach($production->characters()->sole())],
    'cast' => ['character', ['name' => 'Hanna', 'kind' => 'lead'], fn (Production $production) => $production->characters()->sole()->castings()->create(['production_member_id' => $production->members()->firstOrFail()->id])],
    'arranged' => ['prop', ['name' => 'Lamp'], fn (Production $production) => $production->props()->sole()->update(['status' => 'found'])],
]);

test('moving a scene is no work on it', function () {
    startedScene($this->production, 'Mist');
    makeFrom($this->idea, 'scene', ['title' => 'Hoogwater'])->assertSessionHasNoErrors();
    $this->put(route('productions.plan.order', $this->production), ['items' => $this->production->planOrder()->pluck('id')->reverse()->values()->all()])->assertSessionHasNoErrors();

    expect(planTitles($this->production))->toBe(['Hoogwater', 'Scene Mist'])->and(usesOf($this->idea)[0]['can_undo'])->toBeTrue();
});

test('one idea is used more than once, and a deleted scene takes only the reference', function () {
    makeFrom($this->idea, 'scene', ['title' => 'Hoogwater'])->assertSessionHasNoErrors();
    makeFrom($this->idea, 'prop', ['name' => 'Lamp'])->assertSessionHasNoErrors();
    expect(array_column(usesOf($this->idea), 'name'))->toBe(['Hoogwater', 'Lamp']);

    $this->delete(route('productions.plan.destroy', [$this->production, $this->production->planScenes()->sole()]))->assertSessionHasNoErrors();
    expect(array_column(usesOf($this->idea), 'name'))->toBe(['Lamp'])->and(IdeaUse::query()->count())->toBe(1);
});

test('an idea hangs on a scene that is there, and comes loose again', function () {
    $scene = startedScene($this->production, 'Mist');
    $url = route('productions.idea-uses.store', [$this->production, $this->idea]);
    $this->post($url, ['scene' => $scene->id])->assertSessionHasNoErrors();
    $this->post($url, ['scene' => $scene->id])->assertSessionHasNoErrors();
    expect(usesOf($this->idea))->toHaveCount(1)->and(usesOf($this->idea)[0]['can_undo'])->toBeFalse();
    undoUse($this->idea)->assertSessionHasErrors('idea');

    $this->delete(route('productions.idea-uses.destroy', [$this->production, $this->idea, $this->idea->uses()->sole()]))->assertSessionHasNoErrors();
    expect(usesOf($this->idea))->toBe([])->and(Scene::query()->whereKey($scene->id)->exists())->toBeTrue();
    $this->post($url, ['scene' => startedScene(Production::factory()->create(), 'Elders')->id])->assertNotFound();
});

test('nothing is made when the form is refused', function () {
    makeFrom($this->idea, 'scene', ['title' => ''])->assertSessionHasErrors('title');
    makeFrom($this->idea, 'character', ['name' => 'Hanna: de tweede', 'kind' => 'lead'])->assertSessionHasErrors('name');
    $this->production->props()->create(['name' => 'Lamp']);
    makeFrom($this->idea, 'prop', ['name' => 'lamp'])->assertSessionHasErrors('name');
    expect(IdeaUse::query()->count())->toBe(0);
});

test('a scene that is not written goes back to the ideas as one card', function () {
    $scene = plannedScene($this->production, null, ['title' => 'Hoogwater']);
    $scene->update(['summary' => 'Hanna hoort het.', 'setting' => 'De stuurhut']);
    $this->idea->uses()->create(['usable_type' => 'scene', 'usable_id' => $scene->id]);
    $this->post(route('productions.plan.park', [$this->production, $scene]))->assertSessionHasNoErrors();

    $card = $this->production->ideas()->whereNotNull('parked_at')->sole();
    expect($card->text)->toBe("Hoogwater\nHanna hoort het.\nDe stuurhut")
        ->and($card->created_by)->toBe($this->writer->id)
        ->and($this->production->planScenes()->count())->toBe(0)
        ->and(planTitles($this->production))->toBe([])
        ->and(usesOf($this->idea))->toBe([]);

    $this->post(route('productions.plan.park', [$this->production, startedScene($this->production, 'Mist')]))->assertNotFound();
});

test('the department learns nothing about the idea behind a prop', function () {
    makeFrom($this->idea, 'prop', ['name' => 'Lamp'])->assertSessionHasNoErrors();
    $head = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Props)->create();
    $this->actingAs($head->user);

    expect($this->get(route('productions.props.index', $this->production))->assertOk()->getContent())->toContain('Lamp')->not->toContain('van een ander');
    $this->post(route('productions.props.store', $this->production), ['name' => 'Touw', 'idea' => $this->idea->id])->assertNotFound();
    undoUse($this->idea)->assertNotFound();
    expect($this->production->props()->pluck('name')->all())->toBe(['Lamp']);
});
