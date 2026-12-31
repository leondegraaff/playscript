<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\PrintDocument;
use App\Enums\SceneStatus;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\User;
use App\Support\RunningOrder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Words that are nowhere but in the plan. */
const SECRETS = ['GeheimeTitel', 'GeheimePlek', 'GeheimeKern', 'KernVanEenSchets', 'GeheimPersonage', 'GeheimIdee', 'geheimelink', 'GeheimeStapel', 'GeheimeReactie'];

/** Words of a dossier that only the writers and the director know. */
const HIDDEN = ['VerborgenDeel', 'HetGeheim', 'VerborgenMoment', 'VerborgenBeeld', 'VerborgenRelatie', 'AndermansNotitie'];

/** Pages without words: a picture, a sound, or the page of 'print.show' as a pdf. */
const WITHOUT_WORDS = [
    'productions.character-images.show', 'productions.ideas.photo', 'productions.looks.photos.show', 'productions.music.recording.show', 'productions.practice.clip',
    'productions.print.pdf', 'productions.planning.events.call-sheet.pdf', 'productions.props.photo',
    'productions.recording.audio', 'productions.set.photo', 'productions.set-elements.photo', 'productions.voices.sample',
];

/** The pages that are about the plan, for whoever writes. */
const WITH_PLAN = ['productions.casting.index', 'productions.characters.show', 'productions.ideas.index', 'productions.plan.index', 'productions.displays.index'];

/**
 * The demo, with a plan that nobody but the writers may know of.
 */
function demoWithPlan(): array
{
    test()->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();
    $scene = plannedScene($production, $production->runningOrder()->firstOrFail()->id, [
        'title' => 'GeheimeTitel', 'setting' => 'GeheimePlek', 'summary' => 'GeheimeKern', 'planned_minutes' => 7,
    ]);
    $scene->plannedCharacters()->attach(Character::factory()->for($production)->create(['name' => 'GeheimPersonage']));
    $production->scenes()->update(['summary' => 'KernVanEenSchets']);
    $stack = $production->ideaStacks()->create(['name' => 'GeheimeStapel']);
    $production->ideas()->create(['text' => 'GeheimIdee', 'url' => 'https://voorbeeld.nl/geheimelink', 'idea_stack_id' => $stack->id])
        ->replies()->create(['author' => 'Noor', 'body' => 'GeheimeReactie']);

    hideInDossiers($production);

    foreach (['rehearsal', 'performance'] as $kind) {
        $event = $production->events()->create([
            'kind' => $kind, 'date' => now()->addWeek()->toDateString(), 'start_time' => '19:30', 'end_time' => '21:30', 'status' => 'published',
        ]);
        $event->scenes()->create(['scene_id' => $production->scenes()->has('blocks')->firstOrFail()->id, 'start_time' => '19:30', 'position' => 0]);
    }

    return [$production, $scene];
}

/** One of everything that a dossier can hide, with someone who is in the play. */
function hideInDossiers(Production $production): void
{
    $character = $production->characters()->whereHas('castings')->firstOrFail();
    $part = fn (string $kind, array $content, bool $isShared, ?string $title = null) => $character->parts()->create([
        'production_id' => $production->id, 'kind' => $kind, 'title' => $title, 'content' => $content, 'is_shared' => $isShared,
    ]);
    $character->parts()->delete();
    $part('custom', ['text' => 'VerborgenDeel'], false, 'VerborgenDeel');
    // Even if it would be marked as shared.
    $part('secret', ['text' => 'HetGeheim'], true);
    $part('life', ['moments' => [
        ['when' => 'Kind', 'what' => 'OpenMoment', 'is_secret' => false], ['when' => 'VerborgenMoment', 'what' => 'VerborgenMoment', 'is_secret' => true],
    ]], true);
    $character->images()->create(['production_id' => $production->id, 'path' => 'x.jpg', 'caption' => 'VerborgenBeeld', 'is_portrait' => true]);
    $character->notes()->delete();
    $character->notes()->create(['production_member_id' => $character->castings()->firstOrFail()->production_member_id, 'body' => 'AndermansNotitie']);
    $production->characterRelations()->delete();
    $known = $production->characters()->whereHas('castings')->whereKeyNot($character->id)->firstOrFail();
    $planned = $production->characters()->where('name', 'GeheimPersonage')->firstOrFail();
    $production->characterRelations()->create(['character_id' => $character->id, 'other_character_id' => $known->id, 'kind' => 'family', 'label' => 'VerborgenRelatie']);
    // Shared, but with someone of the plan.
    $production->characterRelations()->create(['character_id' => $character->id, 'other_character_id' => $planned->id, 'kind' => 'family', 'label' => 'VerborgenRelatie', 'is_shared' => true]);
}

/** @return list<RouteDefinition> every page of a production */
function productionPages(): array
{
    return array_values(array_filter(
        Route::getRoutes()->getRoutesByMethod()['GET'],
        fn (RouteDefinition $route) => str_starts_with($route->uri(), 'productions/{production}') && ! in_array($route->getName(), WITHOUT_WORDS, true),
    ));
}

/** @return list<string> the addresses of a page, one for each thing it can show */
function addressesOf(RouteDefinition $route, Production $production, Scene $scene): array
{
    $values = [
        'scene' => [$scene->id],
        'document' => array_column(PrintDocument::cases(), 'value'),
        'event' => $production->events()->pluck('id')->all(),
        'look' => $production->looks()->pluck('id')->all(),
        'character' => $production->characters()->pluck('id')->all(),
        'inventoryUse' => $production->inventoryUses()->pluck('id')->all(),
    ];
    $names = array_values(array_diff($route->parameterNames(), ['production']));

    if ($names === []) {
        return [route($route->getName(), $production)];
    }

    // A page about something new: say here what to open.
    expect($values)->toHaveKey($names[0])->and($names)->toHaveCount(1)
        ->and($values[$names[0]])->not->toBeEmpty("the demo has no {$names[0]}");

    return array_map(fn (int|string $value) => route($route->getName(), [$production, $value]), $values[$names[0]]);
}

test('nothing of the plan is on any page of someone who does not write', function (MemberRole $role, ?Department $department) {
    [$production, $planned] = demoWithPlan();
    $user = User::factory()->create();
    $member = ProductionMember::factory()->for($production)->for($user)->role($role, $department, isHead: true)->create();
    $production->characters()->whereHas('castings')->firstOrFail()->castings()->create(['production_member_id' => $member->id]);
    $this->actingAs($user);
    $started = $production->scenes()->has('blocks')->firstOrFail();
    $opened = 0;

    foreach (productionPages() as $route) {
        foreach (addressesOf($route, $production, $started) as $url) {
            $response = $this->get($url);
            $status = $response->status();
            expect($status)->toBeIn([200, 302, 403, 404], $url);

            if ($status !== 200) {
                continue;
            }

            $opened++;
            $content = $response->baseResponse instanceof StreamedResponse
                ? $response->streamedContent()
                : (string) $response->getContent();

            foreach ([...SECRETS, ...HIDDEN] as $secret) {
                expect(str_contains($content, $secret))->toBeFalse("{$secret} is on {$url}");
            }
        }

        if (in_array('scene', $route->parameterNames(), true)) {
            expect($this->get(route($route->getName(), [$production, $planned]))->status())->toBeIn([403, 404], $route->getName());
        }
    }

    expect($opened)->toBeGreaterThan(25);
})->with([
    'player' => [MemberRole::Actor, null],
    'tech' => [MemberRole::Department, Department::Tech],
    'set' => [MemberRole::Department, Department::Set],
    'props' => [MemberRole::Department, Department::Props],
    'wardrobe' => [MemberRole::Department, Department::Wardrobe],
    'band' => [MemberRole::Department, Department::Band],
]);

test('the ordinary pages show the planned scenes to a writer neither', function () {
    [$production, $planned] = demoWithPlan();
    $user = ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user;
    $this->actingAs($user);

    foreach (array_filter(productionPages(), fn (RouteDefinition $route) => ! in_array($route->getName(), WITH_PLAN, true)) as $route) {
        foreach (addressesOf($route, $production, $production->scenes()->has('blocks')->firstOrFail()) as $url) {
            if (str_ends_with($url, '/scene-plan')) {
                continue;
            }

            $content = (string) $this->get($url)->getContent();

            foreach (array_diff(SECRETS, ['KernVanEenSchets', 'GeheimPersonage']) as $secret) {
                expect(str_contains($content, $secret))->toBeFalse("{$secret} is on {$url}");
            }
        }
    }

    $this->get(route('productions.characters.index', $production))->assertSee('GeheimPersonage');
    $this->get(route('productions.scenes.show', [$production, $planned]))->assertNotFound();
});

test('a planned scene cannot be used by its number', function () {
    [$production, $planned] = demoWithPlan();
    $user = ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user;
    $this->actingAs($user);
    $prop = $production->props()->firstOrFail();

    $this->postJson(route('productions.cues.store', $production), ['scene_id' => $planned->id])->assertJsonValidationErrors('scene_id');
    $this->postJson(route('productions.planning.events.store', $production), ['scenes' => [['scene_id' => $planned->id]]])->assertJsonValidationErrors('scenes.0.scene_id');
    $this->patch(route('productions.scenes.update', [$production, $planned]), ['number' => '9', 'title' => 'X', 'status' => 'sketch'])->assertNotFound();
    $this->delete(route('productions.scenes.destroy', [$production, $planned]))->assertNotFound();
    $this->get(route('productions.planning.events.create', $production).'?scenes='.$planned->id.'.0.0')->assertOk()->assertDontSee('GeheimeTitel');
    expect($prop->exists)->toBeTrue()->and($production->planScenes()->whereKey($planned->id)->exists())->toBeTrue();
});

test('a scene does not become planned in the running order', function () {
    $production = Production::factory()->create();
    $scene = startedScene($production, '1');
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Writer)->create()->user);

    $this->patch(route('productions.scenes.update', [$production, $scene]), ['number' => '1', 'title' => 'X', 'status' => 'planned'])
        ->assertSessionHasErrors('status');
});

test('a character of the plan becomes known with a player, a line or a started scene', function (Closure $reveal) {
    $production = Production::factory()->create();
    $player = ProductionMember::factory()->for($production)->role(MemberRole::Actor)->create();
    $writer = ProductionMember::factory()->for($production)->role(MemberRole::Writer)->create();
    $open = Character::factory()->for($production)->create();
    $hidden = Character::factory()->for($production)->create();
    $scene = plannedScene($production);
    $scene->plannedCharacters()->attach($hidden);

    expect($production->charactersFor($player)->pluck('id')->all())->toBe([$open->id])
        ->and($production->charactersFor(null)->pluck('id')->all())->toBe([$open->id])
        ->and($production->charactersFor($writer)->pluck('id')->all())->toBe([$open->id, $hidden->id]);

    $reveal($production, $hidden, $player, $scene);
    expect($production->charactersFor($player)->pluck('id')->all())->toBe([$open->id, $hidden->id]);
})->with([
    'a player' => [fn ($production, $character, $player) => $character->castings()->create(['production_member_id' => $player->id])],
    'a line' => [fn ($production, $character) => Block::factory()->for(startedScene($production, '1'))->create(['type' => 'dialogue', 'character_id' => $character->id])],
    'a started scene' => [fn ($production, $character, $player, $scene) => $scene->update(['status' => SceneStatus::Sketch, 'number' => '1'])],
]);

test('planned scenes stay behind the scene before them', function () {
    $production = Production::factory()->create();
    $one = startedScene($production, '1');
    $two = startedScene($production, '2');
    plannedScene($production, planRow($production, $one), ['title' => 'A']);
    $a = $production->planScenes()->firstWhere('title', 'A');
    plannedScene($production, planRow($production, $a), ['title' => 'B']);
    expect(planTitles($production))->toBe(['Scene 1', 'A', 'B', 'Scene 2'])
        ->and(array_column(array_column(RunningOrder::toArray($production), 'scene'), 'title'))->toBe(['Scene 1', 'Scene 2']);

    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Writer)->create()->user);
    $this->put(route('productions.running-order.update', $production), ['items' => [['id' => planRow($production, $two)], ['id' => planRow($production, $one)]]])
        ->assertSessionHasNoErrors();
    expect(planTitles($production))->toBe(['Scene 2', 'Scene 1', 'A', 'B']);

    startedScene($production, '3', planRow($production, $one));
    startedScene($production, '4');
    expect(planTitles($production))->toBe(['Scene 2', 'Scene 1', 'A', 'B', 'Scene 3', 'Scene 4']);

    $this->delete(route('productions.scenes.destroy', [$production, $one]))->assertSessionHasNoErrors();
    expect(planTitles($production))->toBe(['Scene 2', 'A', 'B', 'Scene 3', 'Scene 4']);

    // An order that names a planned scene was not made on this screen.
    $ids = $production->planOrder()->pluck('id')->map(fn (int $id) => ['id' => $id])->all();
    $this->put(route('productions.running-order.update', $production), ['items' => $ids])->assertSessionHasErrors('items');
});

test('a planned scene at the start stays there', function () {
    $production = Production::factory()->create();
    plannedScene($production, null, ['title' => 'Proloog']);
    startedScene($production, '1');
    startedScene($production, '2');
    RunningOrder::arrange($production, $production->runningOrder()->reorder('position', 'desc')->pluck('id')->all());

    expect(planTitles($production))->toBe(['Proloog', 'Scene 2', 'Scene 1']);
});
