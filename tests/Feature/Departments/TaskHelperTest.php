<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Jobs\SendAssignments;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\WorkAssignment;
use App\Notifications\WorkAssigned;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

function helperIn(Production $production, MemberRole $role = MemberRole::Actor, ?Department $department = null, bool $isHead = false): ProductionMember
{
    return ProductionMember::factory()->for($production)->role($role, $department, isHead: $isHead)->create();
}

beforeEach(fn () => Queue::fake());

test('helpers have the task on their own list and leave the arranging to the owner', function () {
    $production = Production::factory()->create();
    [$owner, $helper] = [helperIn($production), helperIn($production)];
    $this->actingAs(helperIn($production, MemberRole::Director)->user)->post(route('productions.tasks.store', $production), [
        'title' => 'Kaarten vouwen', 'owner_member_id' => $owner->id, 'helpers' => ['', $helper->id, $owner->id],
    ])->assertSessionHasNoErrors();
    $task = $production->tasks()->sole();

    expect($task->helperIds())->toBe([$helper->id]);

    $this->actingAs($helper->user)->get(route('productions.tasks.mine', $production))->assertInertia(fn ($page) => $page
        ->has('open', 1)->where('open.0.is_helper', true)->where('open.0.can_progress', false)->where('open.0.owner', $owner->display_name)
        ->missing('open.0.cost_cents')->where('helperOptions', []));
    $this->patch(route('productions.tasks.update', [$production, $task]), ['title' => 'Anders'])->assertForbidden();
});

test('whoever is asked to help hears it once, and not when it is taken back', function () {
    $production = Production::factory()->create();
    [$first, $second] = [helperIn($production), helperIn($production)];
    $task = $production->tasks()->create(['title' => 'Verven']);
    $this->actingAs(helperIn($production, MemberRole::Director)->user);
    $save = fn (array $data) => $this->patch(route('productions.tasks.update', [$production, $task]), $data)->assertSessionHasNoErrors();
    $waiting = fn () => WorkAssignment::query()->orderBy('production_member_id')->pluck('production_member_id')->all();

    $save(['helpers' => ['', $first->id, $second->id]]);
    $save(['helpers' => ['', $first->id, $second->id], 'note' => 'Blauw']);
    expect($waiting())->toBe([$first->id, $second->id]);
    $save(['helpers' => ['', $second->id]]);
    expect($waiting())->toBe([$second->id]);
    // Naming an owner leaves what the helper still has to hear.
    $save(['owner_member_id' => $first->id]);
    expect($waiting())->toBe([$first->id, $second->id]);

    Notification::fake();
    (new SendAssignments($second, WorkAssignment::query()->where('production_member_id', $second->id)->sole()->id))->handle();
    Notification::assertSentTo($second->user, WorkAssigned::class, fn (WorkAssigned $notice) => $notice->text()?->items[0]['title'] === 'Verven');
});

test('an owner who was helping does not do both', function () {
    $production = Production::factory()->create();
    $member = helperIn($production);
    $task = $production->tasks()->create(['title' => 'Verven']);
    $task->setHelpers([$member->id]);

    $this->actingAs(helperIn($production, MemberRole::Director)->user)
        ->patch(route('productions.tasks.update', [$production, $task]), ['owner_member_id' => $member->id])->assertSessionHasNoErrors();

    expect($task->fresh()->helperIds())->toBe([]);
});

test('a head chooses helpers for the own department only', function () {
    $production = Production::factory()->create();
    $helper = helperIn($production);
    $this->actingAs(helperIn($production, MemberRole::Department, Department::Set, isHead: true)->user);

    $this->post(route('productions.tasks.store', $production), ['title' => 'Verven', 'department' => 'set', 'helpers' => [$helper->id]])->assertSessionHasNoErrors();
    $this->post(route('productions.tasks.store', $production), ['title' => 'Algemeen', 'helpers' => [$helper->id]])->assertSessionHasErrors('helpers');
    expect($production->tasks()->where('title', 'Verven')->sole()->helperIds())->toBe([$helper->id]);
});

test('a helper is of the production', function () {
    $production = Production::factory()->create();
    $this->actingAs(helperIn($production, MemberRole::Director)->user)
        ->post(route('productions.tasks.store', $production), ['title' => 'Verven', 'helpers' => [ProductionMember::factory()->create()->id]])
        ->assertSessionHasErrors('helpers.0');
});

test('what someone once asked for is shown to whoever decided about it, not to a head', function () {
    $production = Production::factory()->create();
    $member = helperIn($production);
    $application = $production->applications()->make();
    $application->user()->associate($member->user);
    $application->production_member_id = $member->id;
    $application->ask(['choices' => ['actor', 'department:set']]);

    foreach ([[MemberRole::Director, null, ['set']], [MemberRole::Department, Department::Set, []]] as [$role, $department, $wanted]) {
        $this->actingAs(helperIn($production, $role, $department, isHead: true)->user)
            ->get(route('productions.tasks.index', $production))
            ->assertInertia(fn ($page) => $page->where('helperOptions', fn ($options) => collect(collect($options)->firstWhere('id', $member->id)['wanted'])->all() === $wanted));
    }
});
