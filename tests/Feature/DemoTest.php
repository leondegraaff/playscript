<?php

use App\Models\Annotation;
use App\Models\Production;
use App\Support\CastingFit;
use App\Support\CastingPlan;
use App\Support\ChangeoverCalculator;
use App\Support\CharacterDossier;
use App\Support\CleanupList;
use App\Support\InventoryTransport;
use App\Support\LocalClock;
use App\Support\ShowDays;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

test('the demo has people to decide about and a casting on paper', function () {
    $this->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();
    $plan = new CastingPlan($production);
    $replies = collect((new CastingFit($production, $plan))->candidates((string) $plan->changes()->keys()->sole()))->countBy('reply');

    expect($production->joinLink?->isOpen())->toBeTrue()
        ->and($production->applications()->count())->toBe(3)
        ->and($plan->changes()->pluck('name')->all())->toBe(['Burgemeester'])
        ->and($replies['given'])->toBe(4)
        ->and($replies['none'])->toBeGreaterThan(1);
});

test('the demo has text, marks, props and changeovers', function () {
    $this->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();

    expect(Annotation::query()->pluck('type')->countBy(fn ($type) => $type->value)->all())
        ->toEqualCanonicalizing(['sound' => 1, 'light' => 3, 'entrance' => 22, 'prop' => 1, 'set' => 1, 'question' => 1])
        ->and(Annotation::query()->whereNotNull('subject_id')->count())->toBe(24)
        ->and(array_map(fn (array $changeover) => count($changeover['changes']), ChangeoverCalculator::of($production)->changeovers()))->toBe([3, 1]);
});

test('the demo has the work of every year and a shared list for the cleaning up', function () {
    Notification::fake();
    $this->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();
    $player = $production->members()->where('display_name', 'Speler')->sole();
    $last = CleanupList::pick(ShowDays::of($production), null);

    expect($production->taskPeriods()->count())->toBe(4)
        ->and($production->tasks()->whereNotNull('previous_owner')->exists())->toBeTrue()
        ->and($production->tasks()->whereNotNull('owner_member_id')->exists())->toBeFalse()
        ->and($production->premiere_on)->toBe(LocalClock::now()->addWeeks(10)->toDateString())
        ->and(CleanupList::isShared($last))->toBeTrue()
        ->and(collect(CleanupList::forMember($last, $player))->where('is_mine', true)->pluck('title')->all())->toBe(['Doeken en vloerkleed']);
    Notification::assertNothingSent();
});

test('the demo has a dossier with something of everything that can be hidden', function () {
    $this->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();
    $page = fn (string $name, bool $asPlayer) => (new CharacterDossier($production, $production->members()->orderBy('id')->firstOrFail(), $asPlayer))
        ->page($production->characters()->where('name', $name)->sole());
    [$all, $shared] = [$page('Maria', false), $page('Maria', true)];
    $kinds = fn (array $page) => array_column($page['parts'], 'kind');

    expect($kinds($all))->toContain('secret')
        ->and($kinds($shared))->toContain('intro')->not->toContain('secret')
        ->and(count($kinds($shared)))->toBeLessThan(count($kinds($all)) - 1)
        ->and(count($shared['relations']))->toBeLessThan(count($all['relations']))
        ->and(collect($all['parts'])->firstWhere('kind', 'life')['content']['moments'])->toHaveCount(4)
        ->and(collect($shared['parts'])->firstWhere('kind', 'life')['content']['moments'])->toHaveCount(3)
        ->and($all['notes']['players'])->toHaveCount(1);
});

test('the demo has an inventory with something of everything in it', function () {
    $this->seed(DatabaseSeeder::class);
    $production = Production::query()->sole();

    expect($production->inventory?->items()->count())->toBe(9)
        ->and($production->inventory->places()->count())->toBe(2)
        ->and($production->inventoryUses()->count())->toBe(3)
        ->and(InventoryTransport::outstanding($production))->toBe(1);
});
