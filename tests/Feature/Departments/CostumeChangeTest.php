<?php

use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\MemberRole;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Character;
use App\Models\CostumeChangeNote;
use App\Models\Event;
use App\Models\Look;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\SceneTiming;
use App\Support\AnnotationIndex;
use App\Support\CostumeChangeCalculator;
use App\Support\RunningOrder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo('2026-11-14 12:00');
    $this->production = Production::factory()->create();
    $person = fn (string $name, MemberRole $role, ?Department $department = null) => ProductionMember::factory()
        ->for($this->production)->role($role, $department)->create(['display_name' => $name]);
    $this->director = $person('Regie', MemberRole::Director);
    $this->mila = $person('Mila', MemberRole::Department, Department::Wardrobe);
    $this->ruth = $person('Ruth', MemberRole::Actor);
    $this->maurits = $person('Maurits', MemberRole::Actor);
    $look = fn (string $name, ProductionMember $member) => Casting::query()->create([
        'character_id' => Character::factory()->for($this->production)->create(['name' => $name])->id,
        'production_member_id' => $member->id,
    ])->look;
    $this->loes = $look('Loes', $this->ruth);
    $this->annabel = $look('Annabel', $this->ruth);
    $this->goof = $look('Goof', $this->maurits);
    $this->dries = $look('Dries', $this->maurits);

    foreach (['5', '6', '8'] as $number) {
        $this->{"scene{$number}"} = Scene::factory()->for($this->production)->create(['number' => $number]);
        RunningOrder::insert($this->production, $this->{"scene{$number}"}, null);
    }

    foreach ([1, 2, 3] as $position) {
        $this->scene8->parts()->create(['title' => "Deel {$position}", 'position' => $position]);
    }

    // At 150 words a minute, 100 words take 40 seconds.
    talk($this->scene8, 10, $this->loes, 1);
    $this->between = talk($this->scene8, 100, null, 2);
    talk($this->scene8, 10, $this->annabel, 3);

    // 125 words and a remark of 5 seconds: 0:55.
    $this->production->update(['direction_seconds' => 5]);
    moves($this->scene5, $this->goof, 'off');
    talk($this->scene5, 105, null);
    talk($this->scene6, 20, null);
    moves($this->scene6, null, null);
    moves($this->scene6, $this->dries, 'on');
});

function talk(Scene $scene, int $words, ?Look $look, ?int $part = null): Block
{
    return $scene->blocks()->create([
        'uid' => (string) Str::uuid(), 'type' => BlockType::Dialogue, 'position' => $scene->blocks()->count(), 'version' => 1,
        'character_id' => $look?->casting->character_id, 'scene_part_id' => $part === null ? null : $scene->parts[$part - 1]->id,
        'content' => [], 'plain_text' => trim(str_repeat('woord ', $words)),
    ]);
}

/** A remark, in which someone may come on or go off. */
function moves(Scene $scene, ?Look $look, ?string $direction): Block
{
    $block = $scene->blocks()->create([
        'uid' => (string) Str::uuid(), 'type' => BlockType::Direction, 'position' => $scene->blocks()->count(), 'version' => 1,
        'plain_text' => 'Beweging',
        'content' => [['type' => 'text', 'text' => 'Beweging', 'marks' => $look === null ? [] : [[
            'type' => 'annotation',
            'attrs' => ['id' => (string) Str::uuid(), 'kind' => AnnotationType::Entrance->value, 'subjects' => [$look->casting->character_id], 'direction' => $direction, 'note' => null],
        ]]]],
    ]);
    AnnotationIndex::rebuild($scene);

    return $block;
}

/** @return list<array{string, string, int, bool}> */
function tightest(): array
{
    return collect((new CostumeChangeCalculator(test()->production->fresh()))->changes)->sortBy('seconds')
        ->map(fn (array $change) => [$change['player'], $change['when'], $change['seconds'], $change['is_tight']])->values()->all();
}

function wholePlay(): Event
{
    return test()->production->events()->create([
        'kind' => EventKind::RunThrough, 'date' => '2026-11-14', 'start_time' => '10:00', 'end_time' => '12:00', 'status' => EventStatus::Published,
    ]);
}

test('the time between two looks comes from the script', function () {
    expect(tightest())->toBe([
        ['Ruth', 'Scène 8, deel 2', 40, true],
        ['Maurits', 'Scène 5 naar 6', 55, true],
    ]);

    $this->production->update(['tight_change_seconds' => 30]);
    expect(array_column(tightest(), 3))->toBe([false, false]);

    // More text in between gives more time, without anyone doing a thing.
    $this->between->update(['plain_text' => trim(str_repeat('woord ', 200))]);
    expect(tightest()[1])->toBe(['Ruth', 'Scène 8, deel 2', 80, false]);
});

test('music between two scenes gives time when its length is known', function () {
    $this->actingAs($this->director->user)
        ->post(route('productions.music.store', $this->production), ['title' => 'Lied', 'duration_seconds' => 60, 'after' => $this->production->runningOrder()->first()->id])
        ->assertSessionHasNoErrors();
    expect(tightest()[1])->toBe(['Maurits', 'Scène 5 naar 6', 115, false]);

    // The recording knows better.
    $this->production->musicItems()->sole()->forceFill(['recording_duration_ms' => 30_400])->save();
    expect(tightest()[1][2])->toBe(85);
});

test('the changeover is too long when the music in between is shorter', function () {
    $music = $this->production->musicItems()->create(['title' => 'Lied', 'duration_seconds' => 100]);
    RunningOrder::insert($this->production, $music, $this->production->runningOrder()->first()->id);
    $sofa = $this->production->setElements()->create(['name' => 'Bank']);
    $state = $sofa->states()->create(['scene_id' => $this->scene6->id, 'state' => 'Links', 'change_seconds' => 125]);
    $isTight = fn () => $this->actingAs($this->director->user)->get(route('productions.set.index', $this->production))->inertiaProps('changeovers.0.is_tight');

    expect($isTight())->toBeTrue();
    $state->update(['change_seconds' => 90]);
    expect($isTight())->toBeFalse();
    // Nobody knows how long the music is, so nobody can say.
    $state->update(['change_seconds' => 125]);
    $music->update(['duration_seconds' => null]);
    expect($isTight())->toBeFalse();
});

test('a run-through that was clocked counts, also after a revision', function () {
    $event = wholePlay();
    $steps = $this->actingAs($this->director->user)->get(route('productions.planning.timings.index', [$this->production, $event]))->assertOk()->inertiaProps('steps');
    expect(array_column($steps, 'label'))->toBe(['Scène 5', 'Scène 6', 'Scène 8, deel 1', 'Scène 8, deel 2', 'Scène 8, deel 3']);
    $clock = fn (array $timings) => $this->putJson(route('productions.planning.timings.update', [$this->production, $event]), ['timings' => $timings])->assertOk();

    $clock([$steps[3]['key'] => 45]);
    $clock([$steps[3]['key'] => 45, 'weg' => 10]);

    expect(SceneTiming::query()->count())->toBe(1);
    $page = $this->get(route('productions.costume-changes.index', $this->production))->assertOk();
    expect($page->inertiaProps('measured_on'))->toBe('2026-11-14')
        ->and($page->inertiaProps('tightChanges'))->toBe(2)
        ->and(collect($page->inertiaProps('changes'))->firstWhere('player', 'Ruth'))->toMatchArray(['seconds' => 45, 'is_measured' => true])
        ->and(collect($page->inertiaProps('changes'))->firstWhere('player', 'Maurits'))->toMatchArray(['is_measured' => false]);

    // Twice the text takes twice the time, whatever the pace says.
    $this->between->update(['plain_text' => trim(str_repeat('woord ', 200))]);
    $this->production->update(['reading_wpm' => 100]);
    expect(collect(tightest())->firstWhere(0, 'Ruth')[2])->toBe(90);
});

test('estimates that are far off do not raise the alarm', function () {
    SceneTiming::query()->create(['scene_id' => $this->scene8->id, 'scene_part_id' => $this->scene8->parts[0]->id, 'duration_seconds' => 60, 'words' => 10, 'directions' => 0, 'measured_at' => now()]);

    expect(array_column(tightest(), 3))->toBe([false, false]);
});

test('only the crew clocks, and only the whole play', function () {
    $event = wholePlay();
    $url = fn (Event $event) => route('productions.planning.timings.index', [$this->production, $event]);

    foreach ([$this->mila, $this->ruth] as $member) {
        $event->attendees()->create(['production_member_id' => $member->id, 'call_time' => '10:00', 'source' => 'manual']);
    }

    $this->actingAs($this->mila->user)->get($url($event))->assertOk();
    $event->update(['status' => EventStatus::Draft]);
    $this->get($url($event))->assertNotFound();
    $event->update(['status' => EventStatus::Published, 'kind' => EventKind::BuildDay]);
    $this->get($url($event))->assertNotFound();
    $event->update(['kind' => EventKind::RunThrough]);
    $this->actingAs($this->ruth->user)->get($url($event))->assertForbidden();
});

test('the department says what happens and who helps', function () {
    $change = ['from_look_id' => $this->loes->id, 'to_look_id' => $this->annabel->id, 'to_scene_id' => $this->scene8->id, 'to_scene_part_id' => $this->scene8->parts[2]->id];
    $save = fn (array $data) => $this->put(route('productions.costume-changes.update', $this->production), [...$change, ...$data]);
    $this->actingAs($this->mila->user);

    $save(['what' => 'Jurk uit, overall aan', 'helper_member_id' => $this->mila->id, 'helper_location' => 'coulisse links'])->assertSessionHasNoErrors();
    $save(['what' => 'Jurk uit, overall aan, pruik op', 'helper_member_id' => $this->mila->id, 'helper_location' => 'coulisse links'])->assertSessionHasNoErrors();
    expect(CostumeChangeNote::query()->count())->toBe(1);

    // Ruth sees it with her look, and only there.
    $this->actingAs($this->ruth->user);
    $own = fn (Look $look) => $this->get(route('productions.looks.show', [$this->production, $look]))->inertiaProps('changes');
    expect($own($this->annabel)[0])->toMatchArray(['seconds' => 40, 'what' => 'Jurk uit, overall aan, pruik op', 'help' => 'Mila, coulisse links'])
        ->and($own($this->loes))->toBe([]);
    $save(['what' => 'Niets'])->assertForbidden();
    $this->patch(route('productions.costume-changes.settings', $this->production), ['tight_change_seconds' => 1])->assertForbidden();
    $this->get(route('productions.costume-changes.index', $this->production))->assertRedirect(route('productions.looks.mine', $this->production));

    $print = fn () => $this->get(route('productions.print.show', [$this->production, 'costume-changes']))->assertOk();
    $print()->assertSeeInOrder(['Ruth', '0:40', 'Te krap', 'pruik op', 'Mila, coulisse links'])->assertDontSee('Maurits');
    $this->actingAs($this->mila->user);
    $print()->assertSeeInOrder(['Maurits', 'Ruth']);
});

test('nothing but the clock knows about the pace of reading', function () {
    $files = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file) => str_contains((string) file_get_contents($file->getPathname()), '->reading_wpm'))
        ->map->getFilename()->values()->all();

    expect($files)->toBe(['SceneClock.php']);
});
