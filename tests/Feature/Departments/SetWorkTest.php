<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\RunningOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake();
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->crew = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Set)->create();
    $this->actingAs($this->crew->user);

    foreach (['4', '5'] as $number) {
        $this->{"scene{$number}"} = Scene::factory()->for($this->production)->create(['number' => $number]);
        RunningOrder::insert($this->production, $this->{"scene{$number}"}, null);
    }
});

function setPage(): TestResponse
{
    return test()->get(route('productions.set.index', test()->production))->assertOk();
}

test('the changeover to scene 5 takes six pieces and as long as the slowest', function () {
    foreach ([30, 125, 90, 60, 45, null] as $index => $seconds) {
        $element = $this->production->setElements()->create(['name' => "Stuk {$index}", 'position' => $index + 1]);
        $element->states()->create(['scene_id' => $this->scene4->id, 'state' => 'Platenzaak']);
        $this->put(route('productions.set.state', [$this->production, $this->scene5]), [
            'set_element_id' => $element->id, 'state' => 'Huiskamer', 'changed_by' => null, 'change_seconds' => $seconds,
        ])->assertSessionHasNoErrors();
    }

    $changeover = setPage()->inertiaProps('changeovers.0');

    expect($changeover['changes'])->toHaveCount(6)
        ->and($changeover['seconds'])->toBe(125);

    $this->get(route('productions.print.show', [$this->production, 'changeovers']))->assertOk()->assertSee('2:05');
});

test('an element is work with an owner, costs and a photo', function () {
    $this->post(route('productions.set-elements.store', $this->production), [
        'name' => 'Achterdoek', 'status' => 'in_progress', 'acquire' => 'make', 'owner_member_id' => $this->crew->id, 'cost_cents' => 8650,
    ])->assertSessionHasNoErrors();
    $element = $this->production->setElements()->sole();

    $this->post(route('productions.set-elements.photo.store', [$this->production, $element]), ['photo' => UploadedFile::fake()->image('doek.jpg')])->assertSessionHasNoErrors();
    $path = $element->fresh()->photo_path;
    Storage::assertExists($path);

    expect(setPage()->inertiaProps('elements.0'))->toMatchArray([
        'name' => 'Achterdoek', 'status' => 'in_progress', 'group' => 'doing', 'cost_cents' => 8650, 'can_edit' => true, 'owner' => $this->crew->display_name,
    ]);

    $this->actingAs(ProductionMember::factory()->create()->user)
        ->get(route('productions.set-elements.photo', [$this->production, $element]))->assertNotFound();

    $this->actingAs($this->crew->user)->delete(route('productions.set-elements.destroy', [$this->production, $element]));
    Storage::assertMissing($path);
});

test('a build day is planned from here and its tasks are about scenery', function () {
    $this->actingAs($this->director->user);
    setPage()->assertInertia(fn ($page) => $page->where('can_plan_build_day', true));
    $this->get(route('productions.planning.events.create', [$this->production, 'kind' => 'build_day']))
        ->assertInertia(fn ($page) => $page->where('moment.kind', 'build_day'));

    $case = $this->production->setElements()->create(['name' => 'Boekenkast', 'position' => 1]);
    $foreign = Production::factory()->create()->setElements()->create(['name' => 'Vreemd', 'position' => 1]);
    $post = fn (string $work) => $this->post(route('productions.planning.events.store', $this->production), [
        'kind' => 'build_day', 'date' => '2030-02-06', 'start_time' => '10:00', 'end_time' => '16:00', 'department' => 'set',
        'groups' => [['key' => 'everyone']], 'publish' => true,
        'tasks' => [['title' => 'Schilderen', 'work' => $work], ['title' => 'Koffie zetten', 'work' => null]],
    ]);

    $post("set_element:{$foreign->id}")->assertSessionHasErrors('tasks.0.work');
    $post("set_element:{$case->id}")->assertSessionHasNoErrors();

    $event = Event::query()->sole();
    $this->get(route('productions.planning.events.edit', [$this->production, $event]))
        ->assertInertia(fn ($page) => $page->where('event.tasks.0.work', "set_element:{$case->id}")->where('event.tasks.1.work', null));
    $this->get(route('productions.planning.events.show', [$this->production, $event]))
        ->assertInertia(fn ($page) => $page->where('signup.tasks.0.url', route('productions.set.index', [$this->production, 'open' => $case->id], false)));

    // The task keeps its words when the thing is gone.
    $case->delete();
    $this->get(route('productions.planning.events.show', [$this->production, $event]))
        ->assertInertia(fn ($page) => $page->where('signup.tasks.0', ['id' => $event->tasks()->first()->id, 'title' => 'Schilderen', 'url' => null]));

    $this->actingAs($this->crew->user);
    setPage()->assertInertia(fn ($page) => $page->where('can_plan_build_day', false));
});
