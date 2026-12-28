<?php

use App\Enums\MemberRole;
use App\Models\Generation;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\User;
use App\Support\RunningOrder;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create();
    $this->actingAs($this->writer->user);
});

function addScene(string $title, array $extra = [])
{
    return test()->post(route('productions.scenes.store', test()->production), [
        'number' => '1', 'title' => $title, 'status' => 'sketch', ...$extra,
    ]);
}

function orderTitles(): array
{
    return array_map(fn ($row) => $row['scene']['title'] ?? $row['music']['title'], RunningOrder::toArray(test()->production));
}

test('a scene has two generations at the same time', function () {
    $generations = Generation::factory(2)->for($this->production)->create();

    addScene('Zangles', ['generations' => $generations->pluck('id')->all()])->assertSessionHasNoErrors();

    expect($this->production->scenes()->sole()->generations)->toHaveCount(2);
    addScene('X', ['generations' => [Generation::factory()->create()->id]])->assertSessionHasErrors('generations.0');
});

test('scenes and music share one order that can be rearranged', function () {
    addScene('Het vertrek');
    addScene('Koffie');
    $first = $this->production->runningOrder()->first()->id;
    $this->post(route('productions.music.store', $this->production), ['title' => 'Avond', 'after' => $first])->assertSessionHasNoErrors();
    expect(orderTitles())->toBe(['Het vertrek', 'Avond', 'Koffie']);

    $ids = $this->production->runningOrder()->pluck('id');
    $this->put(route('productions.running-order.update', $this->production), [
        'items' => $ids->reverse()->values()->map(fn ($id) => ['id' => $id])->all(),
    ])->assertSessionHasNoErrors();
    expect(orderTitles())->toBe(['Koffie', 'Avond', 'Het vertrek']);
});

test('parts move within their scene', function () {
    addScene('Rondje kermis');
    $scene = $this->production->scenes()->sole();

    foreach (['Deel een', 'Deel twee', 'Deel drie'] as $title) {
        $this->post(route('productions.parts.store', [$this->production, $scene]), ['title' => $title])->assertSessionHasNoErrors();
    }

    [$one, $two, $three] = $scene->parts->pluck('id')->all();
    $item = $this->production->runningOrder()->sole()->id;
    $this->put(route('productions.running-order.update', $this->production), ['items' => [['id' => $item, 'parts' => [$three, $one, $two]]]])
        ->assertSessionHasNoErrors();

    expect($scene->parts()->pluck('id')->all())->toBe([$three, $one, $two]);
});

test('an order from an old screen changes nothing', function () {
    addScene('Een');
    addScene('Twee');
    [$one, $two] = $this->production->runningOrder()->pluck('id')->all();
    $url = route('productions.running-order.update', $this->production);

    $this->put($url, ['items' => [['id' => $two]]])->assertSessionHasErrors('items');
    $this->put($url, ['items' => [['id' => $two], ['id' => $two]]])->assertSessionHasErrors('items');
    expect(orderTitles())->toBe(['Een', 'Twee']);
});

test('a removed scene leaves the running order', function () {
    addScene('Een');
    $this->delete(route('productions.scenes.destroy', [$this->production, $this->production->scenes()->sole()]))->assertRedirect();

    expect(orderTitles())->toBe([])->and($this->production->runningOrder()->count())->toBe(0);
});

test('an actor reads the running order but cannot change it', function () {
    addScene('Een');
    $actor = ProductionMember::factory()->for($this->production)->create();
    $this->actingAs($actor->user);

    $this->get(route('productions.script', $this->production))
        ->assertInertia(fn ($page) => $page->has('runningOrder', 1)->where('currentProduction.can.edit_script', false));
    addScene('Twee')->assertForbidden();
    $this->put(route('productions.running-order.update', $this->production), ['items' => []])->assertForbidden();
    $this->delete(route('productions.scenes.destroy', [$this->production, Scene::query()->sole()]))->assertForbidden();
});

test('the demo production shows generations, parts, a double role and aliases', function () {
    $this->seed(DatabaseSeeder::class);
    $demo = Production::query()->where('slug', 'demoproductie')->sole();

    expect($demo->generations()->count())->toBe(2)
        ->and($demo->scenes()->has('parts')->count())->toBe(1)
        ->and($demo->scenes()->has('generations', '=', 2)->count())->toBe(1)
        ->and($demo->characters()->has('aliases')->count())->toBe(2);

    $this->actingAs(User::query()->where('email', 'speler@example.com')->sole())
        ->get(route('productions.characters.index', $demo))->assertOk();
});
