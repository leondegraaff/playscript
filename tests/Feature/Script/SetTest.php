<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\SetElement;
use App\Support\ChangeoverCalculator;
use App\Support\RunningOrder;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->set = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Set)->create();

    foreach (['7', '8', '9'] as $number) {
        $scene = Scene::factory()->for($this->production)->create(['number' => $number]);
        RunningOrder::insert($this->production, $scene, null);

        if ($number === '7') {
            RunningOrder::insert($this->production, $this->production->musicItems()->create(['title' => 'Avondlied']), null);
        }

        $this->{"scene{$number}"} = $scene;
    }

    foreach (['Bar of kast', 'Op de bar', 'Boekenkast', 'Poster'] as $position => $name) {
        $this->production->setElements()->create(['name' => $name, 'position' => $position]);
    }

    $this->actingAs($this->set->user);
});

function state(Scene $scene, string $element, ?string $state, ?string $by = null)
{
    return test()->put(route('productions.set.state', [test()->production, $scene]), [
        'set_element_id' => SetElement::query()->where('name', $element)->value('id'),
        'state' => $state,
        'changed_by' => $by,
    ]);
}

/** @return array<string, list<array<int, string|null>>> the changes per pair of scenes */
function changeovers(): array
{
    return collect(ChangeoverCalculator::of(test()->production)->changeovers())
        ->mapWithKeys(fn (array $changeover) => [
            "{$changeover['from']->number}-{$changeover['to']->number}" => array_map(fn (array $change) => [$change['element'], $change['was'], $change['becomes'], $change['by']], $changeover['changes']),
        ])
        ->all();
}

test('a changeover is the difference between two scenes', function () {
    state($this->scene7, 'Bar of kast', 'Kast')->assertSessionHasNoErrors();
    state($this->scene7, 'Op de bar', 'Leeg');
    state($this->scene7, 'Boekenkast', 'Servies');
    state($this->scene7, 'Poster', '1998');
    state($this->scene8, 'Bar of kast', 'Bar', 'Stijn');
    state($this->scene8, 'Op de bar', 'Biertap', 'Stijn');
    state($this->scene8, 'Boekenkast', 'Zijkant', 'Pien en Ruth');

    // The poster takes over the previous state and is no change.
    expect(changeovers())->toBe([
        '7-8' => [
            ['Bar of kast', 'Kast', 'Bar', 'Stijn'],
            ['Op de bar', 'Leeg', 'Biertap', 'Stijn'],
            ['Boekenkast', 'Servies', 'Zijkant', 'Pien en Ruth'],
        ],
        '8-9' => [],
    ]);

    $this->get(route('productions.set.index', $this->production))->assertInertia(fn ($page) => $page
        ->where('changeovers.0.music', ['Avondlied'])
        ->where('changeovers.0.stays', ['Poster'])
        ->where('scenes.1.states.'.SetElement::query()->where('name', 'Poster')->value('id').'.inherited', true));
});

test('moving a scene changes the changeovers around it', function () {
    state($this->scene7, 'Bar of kast', 'Kast');
    state($this->scene8, 'Bar of kast', 'Bar');
    state($this->scene9, 'Bar of kast', 'Kast');
    expect(changeovers())->toBe(['7-8' => [['Bar of kast', 'Kast', 'Bar', null]], '8-9' => [['Bar of kast', 'Bar', 'Kast', null]]]);

    $order = $this->production->runningOrder()->pluck('id')->all();
    $writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create();
    $this->actingAs($writer->user)
        ->put(route('productions.running-order.update', $this->production), ['items' => array_map(fn (int $index) => ['id' => $order[$index]], [0, 1, 3, 2])])
        ->assertSessionHasNoErrors();

    expect(changeovers())->toBe(['7-9' => [], '9-8' => [['Bar of kast', 'Kast', 'Bar', null]]]);
});

test('an emptied state takes over the previous one again', function () {
    state($this->scene7, 'Poster', '1974');
    state($this->scene8, 'Poster', '1998');
    state($this->scene8, 'Poster', null);

    expect(changeovers()['7-8'])->toBe([]);
});

test('the changes are grouped by person, the crew last', function () {
    $changes = [
        ['element' => 'Poster', 'was' => null, 'becomes' => '1974', 'by' => null],
        ['element' => 'Bar', 'was' => 'Kast', 'becomes' => 'Bar', 'by' => 'Stijn'],
        ['element' => 'Op de bar', 'was' => 'Leeg', 'becomes' => 'Biertap', 'by' => 'Stijn'],
    ];

    expect(array_map(fn (array $group) => [$group['by'], count($group['changes'])], ChangeoverCalculator::byPerson($changes)))
        ->toBe([['Stijn', 2], [null, 1]]);
});

test('elements are named, ordered and removed', function () {
    $this->post(route('productions.set-elements.store', $this->production), ['name' => 'Bank'])->assertSessionHasNoErrors();
    $this->post(route('productions.set-elements.store', $this->production), ['name' => 'Bank'])->assertSessionHasErrors('name');
    $bank = SetElement::query()->where('name', 'Bank')->sole();

    $this->put(route('productions.set-elements.move', [$this->production, $bank]), ['by' => -1]);
    expect($this->production->setElements()->pluck('name')->all())->toBe(['Bar of kast', 'Op de bar', 'Boekenkast', 'Bank', 'Poster']);

    $this->delete(route('productions.set-elements.destroy', [$this->production, $bank]));
    expect($bank->fresh())->toBeNull();
});

test('scenery is for the set department, light and music for tech', function () {
    $tech = fn () => $this->put(route('productions.set.tech', [$this->production, $this->scene7]), ['kind' => 'light', 'name' => "Twee spots op 2 auto's"]);
    $tech()->assertForbidden();

    $technician = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Tech)->create();
    $this->actingAs($technician->user);
    $tech()->assertSessionHasNoErrors();
    state($this->scene7, 'Poster', '1974')->assertForbidden();

    $this->get(route('productions.scenes.show', [$this->production, $this->scene7]))
        ->assertInertia(fn ($page) => $page->where('start.light', "Twee spots op 2 auto's"));
});

test('an element of another production is refused', function () {
    $other = Production::factory()->create()->setElements()->create(['name' => 'Vreemd']);

    $this->put(route('productions.set.state', [$this->production, $this->scene7]), ['set_element_id' => $other->id, 'state' => 'x', 'changed_by' => null])
        ->assertSessionHasErrors('set_element_id');
});
