<?php

use App\Models\Annotation;
use App\Models\Production;
use App\Support\CastingFit;
use App\Support\CastingPlan;
use App\Support\ChangeoverCalculator;
use Database\Seeders\DatabaseSeeder;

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
