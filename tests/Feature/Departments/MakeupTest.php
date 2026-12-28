<?php

use App\Actions\SyncAttendees;
use App\Enums\AttendeeResponse;
use App\Enums\BlockType;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\GroupType;
use App\Enums\MemberRole;
use App\Jobs\SendMakeupChanges;
use App\Models\Casting;
use App\Models\Character;
use App\Models\MakeupSlot;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Notifications\MakeupReleased;
use App\Support\RunningOrder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    Notification::fake();
    $this->travelTo('2026-12-01 12:00');
    $this->production = Production::factory()->create();
    $member = fn (MemberRole $role, string $name, ?Department $department = null) => ProductionMember::factory()
        ->for($this->production)->role($role, $department)->create(['display_name' => $name]);
    $this->director = $member(MemberRole::Director, 'Regie');
    $this->mila = $member(MemberRole::Department, 'Mila', Department::Wardrobe);
    $scenes = collect([1, 3, 7])->mapWithKeys(function (int $number) {
        $scene = Scene::factory()->for($this->production)->create(['number' => (string) $number]);
        RunningOrder::insert($this->production, $scene, null);

        return [$number => $scene];
    });
    $this->event = $this->production->events()->create([
        'kind' => EventKind::Performance, 'date' => '2026-12-22', 'start_time' => '19:30', 'end_time' => '22:00', 'status' => EventStatus::Published,
    ]);
    $this->event->groups()->create(['group_type' => GroupType::Everyone]);

    // The table of docs/fase-4-specificatie.md, in the order in which they come on.
    foreach ([['Selma', 'Marilou A', 15, 1], ['Koos', 'Cassander A', 20, 1], ['Greet', 'Nadine A', 15, 1], ['Maurits', 'Goof', 10, 1], ['Pien', 'Jolien A', 15, 1], ['Joris', 'Percy A', 10, 1], ['Freya', 'Klant', 10, 1], ['Jurre', 'Vader', 10, 3], ['Ruth', 'Aleid', 25, 7]] as [$name, $role, $minutes, $scene]) {
        $this->{$name} = $member(MemberRole::Actor, $name);
        $casting = Casting::query()->create([
            'character_id' => Character::factory()->for($this->production)->create(['name' => $role])->id,
            'production_member_id' => $this->{$name}->id,
        ]);
        $casting->look->update(['makeup_minutes' => $minutes]);
        // At 150 words a minute, 3000 words take 20 minutes.
        $scenes[$scene]->blocks()->create([
            'uid' => (string) Str::uuid(), 'type' => BlockType::Dialogue, 'position' => $scenes[$scene]->blocks()->count(), 'version' => 1,
            'character_id' => $casting->character_id, 'content' => [], 'plain_text' => trim(str_repeat('woord ', ['Freya' => 7000, 'Jurre' => 2000][$name] ?? 100)),
        ]);
    }

    app(SyncAttendees::class)->handle($this->event);
});

/** @return list<string> */
function chairs(): array
{
    return array_map(
        fn (array $row) => "{$row['start']} {$row['player']} {$row['chair']}",
        test()->actingAs(test()->mila->user)->get(route('productions.makeup.index', [test()->production, 'event' => test()->event->id]))->assertOk()->inertiaProps('plan.rows'),
    );
}

/** @param array<string, mixed> $data */
function moveSlot(ProductionMember $member, array $data)
{
    return test()->patch(route('productions.makeup.slots.update', [test()->production, test()->event, $member->id]), $data);
}

function makeupRow(string $player): array
{
    return collect(test()->get(route('productions.makeup.index', [test()->production, 'event' => test()->event->id]))->inertiaProps('plan.rows'))->firstWhere('player', $player);
}

const PROPOSAL = [
    '18:15 Selma 1', '18:15 Koos 2', '18:30 Greet 1', '18:35 Maurits 2', '18:45 Pien 1', '18:45 Joris 2', '18:55 Freya 2', '19:00 Jurre 1', '19:05 Ruth 2',
];

test('nine players in two chairs, in the order in which they come on', function () {
    expect(chairs())->toBe(PROPOSAL)
        ->and(makeupRow('Freya'))->toMatchArray(['margin' => 25, 'is_tight' => true, 'role' => 'Klant', 'entrance' => 'Scène 1'])
        ->and(makeupRow('Pien'))->toMatchArray(['margin' => 30, 'is_tight' => false, 'is_roomy' => false])
        // Whoever comes on later has until then.
        ->and(makeupRow('Jurre')['margin'])->toBe(70)
        ->and(makeupRow('Jurre'))->toMatchArray(['is_tight' => false, 'is_roomy' => true, 'entrance' => 'Scène 3'])
        ->and(makeupRow('Ruth'))->toMatchArray(['is_roomy' => true]);
    $plan = $this->get(route('productions.makeup.index', $this->production))->inertiaProps('plan');
    expect($plan)->toMatchArray(['start_time' => '18:15', 'chairs' => 2, 'min_margin_minutes' => 30, 'last_done' => '19:30', 'artists' => ['Mila'], 'is_adjusted' => false])
        // Looking does not store anything.
        ->and(MakeupSlot::query()->count())->toBe(0);
});

test('moving someone moves the times of that chair', function () {
    $this->actingAs($this->mila->user);
    moveSlot($this->Freya, ['chair' => 2, 'position' => 0])->assertSessionHasNoErrors();
    expect(chairs())->toBe([
        '18:15 Selma 1', '18:15 Freya 2', '18:25 Koos 2', '18:30 Greet 1', '18:45 Pien 1', '18:45 Maurits 2', '18:55 Joris 2', '19:00 Jurre 1', '19:05 Ruth 2',
    ]);

    moveSlot($this->Ruth, ['chair' => 1, 'position' => 99])->assertSessionHasNoErrors();
    moveSlot($this->Selma, ['duration_minutes' => 20])->assertSessionHasNoErrors();
    expect(chairs())->toBe([
        '18:15 Selma 1', '18:15 Freya 2', '18:25 Koos 2', '18:35 Greet 1', '18:45 Maurits 2', '18:50 Pien 1', '18:55 Joris 2', '19:05 Jurre 1', '19:15 Ruth 1',
    ]);
    moveSlot($this->Selma, ['duration_minutes' => 0])->assertSessionHasErrors('duration_minutes');
    moveSlot($this->mila, ['is_done' => true])->assertNotFound();
});

test('a cancellation or a new player leaves the rest as it was', function () {
    $this->actingAs($this->mila->user);
    moveSlot($this->Freya, ['chair' => 2, 'position' => 0]);
    $this->event->attendees()->where('production_member_id', $this->Koos->id)->sole()->update(['response' => AttendeeResponse::Cancelled]);
    $before = chairs();
    expect($before)->toBe([
        '18:15 Selma 1', '18:15 Freya 2', '18:25 Maurits 2', '18:30 Greet 1', '18:35 Joris 2', '18:45 Pien 1', '18:45 Ruth 2', '19:00 Jurre 1',
    ]);

    // In the script this one comes on first, but the order was changed by hand.
    $new = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create(['display_name' => 'Luus']);
    $character = Character::factory()->for($this->production)->create(['name' => 'Kind']);
    Casting::query()->create(['character_id' => $character->id, 'production_member_id' => $new->id]);
    app(SyncAttendees::class)->handle($this->event->fresh());
    expect(chairs())->toBe([...$before, '19:10 Luus 1']);
});

test('whoever needs no make-up or is not called is not in the order', function () {
    $this->Selma->castings()->sole()->look->update(['makeup_minutes' => null]);
    $this->event->attendees()->where('production_member_id', $this->Koos->id)->delete();

    expect(chairs())->toHaveCount(7)->and(chairs()[0])->toBe('18:15 Greet 1');
});

test('a new proposal throws the changes away, and nobody is done', function () {
    $this->actingAs($this->mila->user);
    moveSlot($this->Freya, ['chair' => 2, 'position' => 0]);
    moveSlot($this->Selma, ['is_done' => true]);
    expect(makeupRow('Selma')['is_done'])->toBeTrue();

    $this->post(route('productions.makeup.propose', [$this->production, $this->event]))->assertRedirect();
    expect(chairs())->toBe(PROPOSAL)
        ->and(MakeupSlot::query()->whereNotNull('done_at')->exists())->toBeFalse();

    // Also when the players see it already.
    $this->post(route('productions.makeup.release', [$this->production, $this->event]));
    moveSlot($this->Selma, ['is_done' => true, 'duration_minutes' => 40]);
    $this->post(route('productions.makeup.propose', [$this->production, $this->event]));
    expect(chairs())->toBe(PROPOSAL)
        ->and(MakeupSlot::query()->whereNotNull('done_at')->exists())->toBeFalse()
        ->and(MakeupSlot::query()->count())->toBe(9);
});

test('the settings change the proposal, and later only the times', function () {
    $this->actingAs($this->mila->user);
    $set = fn (array $data) => $this->patch(route('productions.makeup.update', [$this->production, $this->event]), $data);

    $set(['chairs' => 3, 'start_time' => '18:30', 'min_margin_minutes' => 10])->assertSessionHasNoErrors();
    expect(chairs())->toBe(['18:30 Selma 1', '18:30 Koos 2', '18:30 Greet 3', '18:45 Maurits 1', '18:45 Pien 3', '18:50 Joris 2', '18:55 Freya 1', '19:00 Jurre 2', '19:00 Ruth 3']);

    // Who sat in the third chair keeps the own minutes, at the end of another.
    moveSlot($this->Greet, ['duration_minutes' => 5]);
    $set(['chairs' => 2])->assertSessionHasNoErrors();
    expect(chairs())->toBe(['18:30 Selma 1', '18:30 Koos 2', '18:45 Maurits 1', '18:50 Joris 2', '18:55 Freya 1', '19:00 Jurre 2', '19:05 Greet 1', '19:10 Pien 1', '19:10 Ruth 2']);
    $set(['chairs' => 0])->assertSessionHasErrors('chairs');
});

test('the players see it when it is released, and hear their time', function () {
    $url = route('productions.makeup.index', [$this->production, 'event' => $this->event->id]);
    $this->actingAs($this->Ruth->user)->get($url)->assertOk()->assertInertia(fn ($page) => $page->where('plan', null)->where('days', []));
    $this->get(route('productions.print.show', [$this->production, 'makeup']))->assertDontSee('Selma');

    $this->actingAs($this->mila->user)->post(route('productions.makeup.release', [$this->production, $this->event]))->assertRedirect();
    Notification::assertSentTimes(MakeupReleased::class, 9);
    Notification::assertSentTo($this->Ruth->user, MakeupReleased::class, function (MakeupReleased $notice) {
        $text = $notice->text();

        return $text->subject === 'Je tijd in de grime' && $text->items === [['title' => 'Dinsdag 22 december, 19:05', 'lines' => ['Grime op stoel 2, 25 minuten', 'Aanvang 19:30']]];
    });

    $this->actingAs($this->Ruth->user);
    $plan = $this->get($url)->inertiaProps('plan');
    expect($plan)->not->toHaveKey('chairs')
        ->and($plan['own_member_id'])->toBe($this->Ruth->id)
        ->and($plan['rows'])->toHaveCount(9)
        ->and($plan['rows'][0])->not->toHaveKey('margin');
    $this->get(route('productions.print.show', [$this->production, 'makeup', 'event' => $this->event->id]))
        ->assertOk()->assertSeeInOrder(['Stoel 1', '18:15', 'Selma', '19:00', 'Jurre', 'Stoel 2', 'Koos', '19:05', 'Ruth', 'Aleid']);
});

test('after that only those hear of it whose time changed, once', function () {
    $this->actingAs($this->mila->user)->post(route('productions.makeup.release', [$this->production, $this->event]));
    Notification::fake();
    Queue::fake([SendMakeupChanges::class]);
    $this->travel(1)->minutes();
    moveSlot($this->Joris, ['duration_minutes' => 20]);
    $first = Queue::pushed(SendMakeupChanges::class)->last();
    $this->travel(1)->minutes();
    moveSlot($this->Joris, ['duration_minutes' => 15]);
    $last = Queue::pushed(SendMakeupChanges::class)->last();

    app()->call([$first, 'handle']);
    Notification::assertNothingSent();
    app()->call([$last, 'handle']);
    app()->call([$last, 'handle']);

    Notification::assertSentTimes(MakeupReleased::class, 2);
    Notification::assertSentTo($this->Ruth->user, MakeupReleased::class, fn (MakeupReleased $notice) => $notice->text()->subject === 'Je tijd in de grime is gewijzigd'
        && $notice->text()->items[0]['lines'][1] === 'Was 19:05');
    Notification::assertSentTo($this->Freya->user, MakeupReleased::class);
});

test('someone who cancels makes room, and that is told too', function () {
    $this->actingAs($this->mila->user)->post(route('productions.makeup.release', [$this->production, $this->event]));
    Notification::fake();
    Queue::fake([SendMakeupChanges::class]);
    $this->travel(1)->minutes();
    $this->actingAs($this->Freya->user)->put(route('productions.planning.events.respond', [$this->production, $this->event]), ['response' => 'cancelled', 'reason' => 'Ziek'])->assertSessionHasNoErrors();

    app()->call([Queue::pushed(SendMakeupChanges::class)->sole(), 'handle']);
    Notification::assertSentTimes(MakeupReleased::class, 1);
    Notification::assertSentTo($this->Ruth->user, MakeupReleased::class);
    expect(MakeupSlot::query()->count())->toBe(8);
});

test('only the wardrobe and the director change it, and only for a published play', function () {
    $this->actingAs($this->Ruth->user);
    moveSlot($this->Ruth, ['is_done' => true])->assertForbidden();
    $this->post(route('productions.makeup.release', [$this->production, $this->event]))->assertForbidden();
    $this->post(route('productions.makeup.propose', [$this->production, $this->event]))->assertForbidden();
    $this->patch(route('productions.makeup.update', [$this->production, $this->event]), ['chairs' => 1])->assertForbidden();
    $this->actingAs($this->director->user);
    moveSlot($this->Ruth, ['is_done' => true])->assertRedirect();
    $this->event->update(['status' => EventStatus::Draft]);
    moveSlot($this->Ruth, ['is_done' => false])->assertNotFound();
    expect($this->get(route('productions.makeup.index', $this->production))->inertiaProps('plan'))->toBeNull();

    // Of another production.
    $other = Production::factory()->create();
    $boss = ProductionMember::factory()->for($other)->role(MemberRole::Director)->create();
    $this->actingAs($boss->user)->post(route('productions.makeup.release', [$other, $this->event]))->assertNotFound();
});
