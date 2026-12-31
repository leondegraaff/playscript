<?php

use App\Enums\MemberRole;
use App\Models\Application;
use App\Models\AvailabilityRound;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\CastingChanged;
use App\Support\AvailabilityMatrix;
use App\Support\CastingFit;
use App\Support\CastingPlan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Two scenes with text and one that is planned: Hanna is in all, Ilse in the
 * first and the planned one, Bram in the second.
 *
 * @return array{production: Production, characters: array<string, Character>, players: array<string, ProductionMember>}
 */
function castingStage(): array
{
    $production = Production::factory()->create();
    $characters = [];
    $players = [];

    foreach (['Hanna', 'Ilse', 'Bram'] as $name) {
        $characters[$name] = Character::factory()->for($production)->create(['name' => $name, 'kind' => 'supporting']);
    }

    foreach (['Elke', 'Hamza', 'Yara'] as $name) {
        $players[$name] = ProductionMember::factory()->for($production)->role(MemberRole::Actor)->create(['display_name' => $name]);
    }

    foreach ([['Hanna', 'Ilse', 'Hanna'], ['Hanna', 'Bram']] as $index => $speakers) {
        $scene = startedScene($production, (string) ($index + 1));

        foreach ($speakers as $speaker) {
            Block::factory()->for($scene)->create(['type' => 'dialogue', 'character_id' => $characters[$speaker]->id, 'plain_text' => 'Tekst']);
        }
    }

    $planned = plannedScene($production, null, ['title' => 'De storm']);
    $planned->plannedCharacters()->attach([$characters['Hanna']->id, $characters['Ilse']->id]);

    return compact('production', 'characters', 'players');
}

/**
 * @param  array<string, ProductionMember>  $players  who reply
 * @param  array<string, array<int, string>>  $answers  by name and place in the list
 */
function castingRound(Production $production, array $players, array $answers = []): AvailabilityRound
{
    $round = $production->availabilityRounds()->create(['title' => 'Voor de rollen', 'deadline' => '2027-01-20', 'is_for_casting' => true]);
    $round->setGroups(['players']);
    $dates = [];

    foreach ([[1, null], [2, 'rehearsal'], [3, 'run_through'], [4, 'performance'], [5, 'build_day']] as [$day, $kind]) {
        $dates[] = $round->dates()->create(['date' => "2027-03-0{$day}", 'start_time' => '19:30', 'end_time' => '22:00', 'kind' => $kind]);
    }

    foreach ($players as $name => $player) {
        foreach ($answers[$name] ?? [] as $position => $status) {
            $dates[$position]->availabilities()->create(['production_member_id' => $player->id, 'status' => $status, 'from_time' => $status === 'partial' ? '20:00' : null]);
        }

        $round->confirmations()->create(['production_member_id' => $player->id, 'confirmed_at' => now()->addMinute()]);
    }

    return $round;
}

function fitOf(Production $production): CastingFit
{
    return new CastingFit($production, new CastingPlan($production));
}

/** @return array<string, mixed> */
function candidateOf(Production $production, Character $character, ProductionMember $member): array
{
    return collect(fitOf($production)->candidates((string) $character->id))->firstWhere('id', $member->id);
}

function castingDirector(Production $production): User
{
    return ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user;
}

test('a role is as large as its scenes and lines, with the plan where there is no text', function () {
    ['production' => $production] = castingStage();
    $roles = collect(fitOf($production)->roles())->keyBy('name');

    expect($roles->map(fn (array $role) => [$role['scene_count'], $role['lines']])->all())
        ->toBe(['Hanna' => [3, 3], 'Ilse' => [2, 1], 'Bram' => [1, 1]])
        ->and($roles['Ilse']['scenes'])->toHaveCount(3)
        ->and(array_map(fn (array $scene) => [$scene['is_in'], $scene['is_planned']], $roles['Ilse']['scenes']))
        ->toBe([[true, false], [false, false], [true, true]])
        ->and($roles['Ilse']['scenes'][2]['label'])->toBe('De storm');
});

test('a lead has a role per generation, with only the scenes and lines of that one', function () {
    $production = Production::factory()->create();
    [$a, $b] = [$production->generations()->create(['letter' => 'A', 'position' => 1]), $production->generations()->create(['letter' => 'B', 'position' => 2])];
    $lead = Character::factory()->for($production)->create(['name' => 'Marilou', 'kind' => 'lead']);

    foreach ([[$a], [$a, $b]] as $index => $generations) {
        $scene = startedScene($production, (string) ($index + 1));
        $scene->generations()->attach(array_column($generations, 'id'));

        foreach ([null, ...array_slice($generations, 1)] as $generation) {
            Block::factory()->for($scene)->create(['type' => 'dialogue', 'character_id' => $lead->id, 'generation_id' => $generation?->id, 'plain_text' => 'Tekst']);
        }
    }

    expect(collect(fitOf($production)->roles())->mapWithKeys(fn (array $role) => [$role['name'] => [$role['scene_count'], $role['lines']]])->all())
        ->toBe(['Marilou A' => [2, 2], 'Marilou B' => [1, 2]]);
});

test('the numbers are those of the matrix of the same round', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $round = castingRound($production, $players, ['Elke' => [0 => 'maybe', 1 => 'no'], 'Hamza' => [2 => 'partial', 3 => 'no']]);
    $matrix = AvailabilityMatrix::of($production);
    $elke = candidateOf($production, $characters['Hanna'], $players['Elke']);
    $hamza = candidateOf($production, $characters['Hanna'], $players['Hamza']);

    // A build day is no rehearsal and no performance.
    expect($elke['rehearsals'])->toBe(['yes' => 1, 'maybe' => 1, 'partial' => 0, 'open' => 0, 'total' => 3])
        ->and($elke['performances'])->toBe(['yes' => 1, 'maybe' => 0, 'partial' => 0, 'open' => 0, 'total' => 1])
        ->and($hamza['rehearsals'])->toBe(['yes' => 2, 'maybe' => 0, 'partial' => 1, 'open' => 0, 'total' => 3])
        ->and($hamza['performances']['yes'])->toBe(0);

    foreach ($players as $player) {
        $yes = $round->dates()->get()->filter(fn ($date) => ! in_array($date->kind?->value, ['performance', 'build_day'], true)
            && $matrix->answer($player->id, $date)->status->value === 'yes')->count();
        expect(candidateOf($production, $characters['Hanna'], $player)['rehearsals']['yes'])->toBe($yes);
    }
});

test('no reply gives no numbers, and being asked for nothing is something else', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    expect(candidateOf($production, $characters['Hanna'], $players['Elke']))->reply->toBeNull()->rehearsals->toBeNull();

    $round = castingRound($production, ['Elke' => $players['Elke']]);
    expect(candidateOf($production, $characters['Hanna'], $players['Yara']))
        ->reply->toBe('none')->rehearsals->toBeNull()->performances->toBeNull()->together->toBeNull();

    $round->setGroups(['department:band']);
    expect(candidateOf($production, $characters['Hanna'], $players['Yara'])['reply'])->toBe('not_asked');
});

test('together is the scene where it is the least, and says what it was', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    castingRound($production, $players, ['Elke' => [0 => 'no'], 'Hamza' => [1 => 'no', 2 => 'maybe'], 'Yara' => [0 => 'no', 1 => 'no']]);
    $plan = new CastingPlan($production);
    $plan->give((string) $characters['Ilse']->id, $players['Hamza']->id);
    $plan->give((string) $characters['Bram']->id, $players['Yara']->id);

    // With Ilse 1 of 3 is possible and with Elke along none; with Bram 1 stays 1.
    expect(candidateOf($production, $characters['Hanna'], $players['Elke'])['together'])
        ->toBe(['scene' => '1', 'count' => 0, 'was' => 1, 'unknown' => 0]);
});

test('a scene with someone who did not reply is not counted but told', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    castingRound($production, ['Elke' => $players['Elke'], 'Hamza' => $players['Hamza']]);
    $plan = new CastingPlan($production);
    $plan->give((string) $characters['Bram']->id, $players['Yara']->id);
    expect(candidateOf($production, $characters['Hanna'], $players['Elke'])['together'])->toBe(['scene' => '', 'count' => 0, 'was' => 0, 'unknown' => 1]);

    $plan->give((string) $characters['Ilse']->id, $players['Hamza']->id);
    expect(candidateOf($production, $characters['Hanna'], $players['Elke'])['together'])->toMatchArray(['count' => 3, 'was' => 3, 'unknown' => 1])
        ->and(candidateOf($production, $characters['Ilse'], $players['Elke'])['together'])->toBeNull();
});

test('what someone has already, wished for, and where that is the same scene', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $application = new Application;
    $application->production()->associate($production);
    $application->user()->associate($players['Elke']->user);
    $application->production_member_id = $players['Elke']->id;
    $application->ask(['choices' => ['actor'], 'part_size' => 'large']);
    (new CastingPlan($production))->give((string) $characters['Bram']->id, $players['Elke']->id);

    expect(candidateOf($production, $characters['Hanna'], $players['Elke']))
        ->wish->toBe('large')->has->toBe(['Bram'])->has_scenes->toBe(1)
        ->clashes->toBe([['scene' => '2', 'roles' => ['Bram']]])
        ->and(candidateOf($production, $characters['Ilse'], $players['Elke'])['clashes'])->toBe([]);
});

test('candidates come by name and without a verdict', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    castingRound($production, $players, ['Elke' => [0 => 'no', 1 => 'no', 2 => 'no']]);
    $candidates = fitOf($production)->candidates((string) $characters['Hanna']->id);

    expect(array_column($candidates, 'name'))->toBe(['Elke', 'Hamza', 'Yara'])
        ->and(array_keys($candidates[0]))->toBe(['id', 'name', 'wish', 'note', 'reply', 'rehearsals', 'performances', 'together', 'has', 'has_scenes', 'clashes']);
});

test('a change stays on paper, and giving it back leaves nothing', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $characters['Hanna']->castings()->create(['production_member_id' => $players['Elke']->id]);
    Notification::fake();
    $this->actingAs(castingDirector($production));
    $give = fn (?ProductionMember $member) => $this->put(route('productions.casting.update', $production), ['role' => (string) $characters['Hanna']->id, 'production_member_id' => $member?->id])->assertSessionHasNoErrors();

    $give($players['Hamza']);
    expect($characters['Hanna']->castings()->sole()->production_member_id)->toBe($players['Elke']->id);
    $this->get(route('productions.casting.index', $production))->assertInertia(fn ($page) => $page->component('productions/casting')
        ->where('changes', [['role' => 'Hanna', 'from' => 'Elke', 'to' => 'Hamza']])
        ->where('roles.0.member_id', $players['Hamza']->id));

    $give($players['Elke']);
    expect($production->castingDrafts()->count())->toBe(0);
    $give(null);
    $this->delete(route('productions.casting.destroy', $production));
    expect($production->castingDrafts()->count())->toBe(0)->and($characters['Hanna']->castings()->count())->toBe(1);
    Notification::assertNothingSent();
});

test('only who decides about the roles comes near the page', function (MemberRole $role) {
    ['production' => $production] = castingStage();
    $this->actingAs(ProductionMember::factory()->for($production)->role($role)->create()->user);

    $this->get(route('productions.casting.index', $production))->assertForbidden();
    $this->put(route('productions.casting.update', $production), ['role' => '1'])->assertForbidden();
    $this->delete(route('productions.casting.destroy', $production))->assertForbidden();
    $this->post(route('productions.casting.confirm', $production), ['seen' => 'x'])->assertForbidden();
})->with([MemberRole::Writer, MemberRole::Actor]);

test('a player sees nothing of the paper on any page', function () {
    $this->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();
    $member = $production->members()->whereHas('user', fn ($query) => $query->where('email', 'speler@example.com'))->sole();
    $secret = ProductionMember::factory()->for($production)->role(MemberRole::Actor)->create(['display_name' => 'GeheimeSpeler']);
    $this->actingAs($member->user);
    $pages = ['show', 'script', 'characters.index', 'characters.cast', 'relations.index', 'planning.schedule', 'planning.my-schedule', 'practice.index', 'tasks.mine', 'print.index', 'departments.index'];
    $read = fn () => collect($pages)->filter(fn (string $page) => Route::has("productions.{$page}"))->mapWithKeys(function (string $page) use ($production) {
        $response = $this->get(route("productions.{$page}", $production));

        return [$page => json_encode($response->viewData('page')['props'] ?? $response->status())];
    });

    $before = $read();
    expect($before->count())->toBeGreaterThan(5);
    (new CastingPlan($production))->places->each(fn (array $place) => (new CastingPlan($production))->give($place['key'], $secret->id));
    expect($production->castingDrafts()->count())->toBeGreaterThan(5)->and($read()->all())->toBe($before->all());
});

test('confirming changes the casting, moves the look and tells everyone once', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $hanna = $characters['Hanna']->castings()->create(['production_member_id' => $players['Elke']->id]);
    $hanna->look->update(['description' => 'Rode jas']);
    $item = $hanna->look->items()->create(['name' => 'Jas', 'owner_member_id' => $players['Elke']->id]);
    $characters['Ilse']->castings()->create(['production_member_id' => $players['Yara']->id]);
    Notification::fake();
    $plan = new CastingPlan($production);
    $plan->give((string) $characters['Hanna']->id, $players['Hamza']->id);
    $plan->give((string) $characters['Bram']->id, $players['Hamza']->id);
    $director = castingDirector($production);

    $this->actingAs($director)->post(route('productions.casting.confirm', $production), ['seen' => (new CastingPlan($production))->fingerprint()])->assertSessionHasNoErrors();

    expect($hanna->fresh())->production_member_id->toBe($players['Hamza']->id)->look->description->toBe('Rode jas')
        ->and($item->fresh()->owner_member_id)->toBe($players['Hamza']->id)
        ->and($characters['Bram']->castings()->sole()->production_member_id)->toBe($players['Hamza']->id)
        ->and($production->castingDrafts()->count())->toBe(0);
    Notification::assertSentToTimes($players['Hamza']->user, CastingChanged::class, 1);
    Notification::assertSentTo($players['Hamza']->user, CastingChanged::class, fn (CastingChanged $notice) => $notice->gained === ['Hanna', 'Bram'] && $notice->lost === [] && count($notice->text()->items) === 2);
    Notification::assertSentTo($players['Elke']->user, CastingChanged::class, fn (CastingChanged $notice) => $notice->gained === [] && $notice->lost === ['Hanna']);
    Notification::assertNotSentTo([$players['Yara']->user, $director], CastingChanged::class);
});

test('two players can trade', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $characters['Hanna']->castings()->create(['production_member_id' => $players['Elke']->id]);
    $characters['Ilse']->castings()->create(['production_member_id' => $players['Yara']->id]);
    $plan = new CastingPlan($production);
    $plan->give((string) $characters['Hanna']->id, $players['Yara']->id);
    $plan->give((string) $characters['Ilse']->id, $players['Elke']->id);

    $this->actingAs(castingDirector($production))->post(route('productions.casting.confirm', $production), ['seen' => (new CastingPlan($production))->fingerprint()])->assertSessionHasNoErrors();

    expect($characters['Hanna']->castings()->sole()->production_member_id)->toBe($players['Yara']->id)
        ->and($characters['Ilse']->castings()->sole()->production_member_id)->toBe($players['Elke']->id);
});

test('a look with something in it only goes when that is said, and its photo with it', function () {
    Storage::fake();
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $look = $characters['Hanna']->castings()->create(['production_member_id' => $players['Elke']->id])->look;
    $path = UploadedFile::fake()->image('jas.jpg')->store('looks');
    $look->photos()->create(['path' => $path]);
    // Nothing in this one, so nothing to say about it.
    $characters['Bram']->castings()->create(['production_member_id' => $players['Yara']->id]);
    $plan = new CastingPlan($production);
    $plan->give((string) $characters['Hanna']->id, null);
    $plan->give((string) $characters['Bram']->id, null);
    $this->actingAs(castingDirector($production));
    $seen = (new CastingPlan($production))->fingerprint();

    $this->get(route('productions.casting.index', $production))->assertInertia(fn ($page) => $page->where('lostLooks', [['name' => 'Hanna', 'photos' => 1, 'items' => 0]]));
    $this->post(route('productions.casting.confirm', $production), ['seen' => $seen])->assertSessionHasErrors('accept_looks');
    expect($look->fresh())->not->toBeNull();
    Storage::assertExists($path);

    $this->post(route('productions.casting.confirm', $production), ['seen' => $seen, 'accept_looks' => '1'])->assertSessionHasNoErrors();
    expect($look->fresh())->toBeNull()->and($characters['Hanna']->castings()->count())->toBe(0);
    Storage::assertMissing($path);
});

test('what changed after the director looked is not confirmed', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    (new CastingPlan($production))->give((string) $characters['Hanna']->id, $players['Elke']->id);
    $seen = (new CastingPlan($production))->fingerprint();
    (new CastingPlan($production))->give((string) $characters['Hanna']->id, $players['Yara']->id);

    $this->actingAs(castingDirector($production))->post(route('productions.casting.confirm', $production), ['seen' => $seen])->assertSessionHasErrors('casting');
    expect($characters['Hanna']->castings()->count())->toBe(0);
});

test('the schedule follows the confirmed casting', function () {
    ['production' => $production, 'characters' => $characters, 'players' => $players] = castingStage();
    $event = $production->events()->create(['kind' => 'rehearsal', 'date' => now()->addWeek()->toDateString(), 'start_time' => '19:30', 'end_time' => '22:00', 'status' => 'draft']);
    $event->scenes()->create(['scene_id' => $production->scenes()->orderBy('id')->firstOrFail()->id, 'start_time' => '19:30', 'position' => 0]);
    (new CastingPlan($production))->give((string) $characters['Hanna']->id, $players['Elke']->id);

    $this->actingAs(castingDirector($production))->post(route('productions.casting.confirm', $production), ['seen' => (new CastingPlan($production))->fingerprint()])->assertSessionHasNoErrors();

    expect($event->attendees()->pluck('production_member_id')->all())->toBe([$players['Elke']->id]);
});
