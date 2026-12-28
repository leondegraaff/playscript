<?php

use App\Enums\SceneStatus;
use App\Models\Idea;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\IdeaBoard;
use App\Support\RunningOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function plannedScene(Production $production, ?int $after = null, array $extra = []): Scene
{
    $scene = $production->scenes()->create(['title' => 'Gepland', 'status' => SceneStatus::Planned, ...$extra]);
    RunningOrder::insert($production, $scene, $after);

    return $scene;
}

function startedScene(Production $production, string $number, ?int $after = null): Scene
{
    $scene = Scene::factory()->for($production)->create(['number' => $number, 'title' => "Scene {$number}"]);
    RunningOrder::insert($production, $scene, $after);

    return $scene;
}

/** @return list<string> */
function planTitles(Production $production): array
{
    $titles = $production->planScenes()->pluck('title', 'id');

    return $production->planOrder()->where('item_type', 'scene')->pluck('item_id')->map(fn (int $id) => $titles[$id])->all();
}

function planRow(Production $production, Scene $scene): int
{
    return $production->planOrder()->where('item_type', 'scene')->where('item_id', $scene->id)->sole()->id;
}

function ideaBy(ProductionMember $member, string $text, array $extra = []): Idea
{
    return IdeaBoard::add($member->production, $member, ['text' => $text, ...$extra]);
}
