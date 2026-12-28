<?php

use App\Enums\MemberRole;
use App\Models\Character;
use App\Models\Display;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\DisplayPairing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake();
    $this->production = Production::factory()->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Noor']);
    $this->display = $this->production->displays()->create([
        'linked_by' => $this->writer->id, 'token_hash' => hash('sha256', 'key'), 'code' => 'K7M4', 'expires_at' => now()->addHour(),
    ]);
    $this->withCookie(DisplayPairing::COOKIE, 'key');
});

function remote(array $data)
{
    $display = Display::query()->sole();

    return test()->actingAs(test()->writer->user)
        ->patch(route('productions.displays.update', [$display->production, $display]), $data);
}

test('the screen shows the board without what was put aside', function () {
    $stack = $this->production->ideaStacks()->create(['name' => 'Einde']);
    ideaBy($this->writer, 'Een storm', ['idea_stack_id' => $stack->id])->replies()->create(['author' => 'Daan', 'body' => 'Met regen']);
    ideaBy($this->writer, 'GeheimWeggelegd', ['parked_at' => now()]);

    $this->get('/scherm')->assertDontSee('GeheimWeggelegd')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('display/show')
        ->where('display.view', 'ideas')
        ->where('content.view', 'ideas')
        ->where('content.stacks', [['id' => $stack->id, 'name' => 'Einde']])
        ->has('content.ideas', 1)
        ->where('content.ideas.0', fn ($idea) => $idea['text'] === 'Een storm' && $idea['author'] === 'Noor'
            && $idea['replies'][0]['body'] === 'Met regen' && ! isset($idea['can_remove'])));

    // What is asked for every two seconds is only the state.
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) Inertia::getVersion(), 'X-Inertia-Partial-Component' => 'display/show', 'X-Inertia-Partial-Data' => 'display'];
    $this->get('/scherm', $headers)->assertOk()->assertJsonPath('props.display.view', 'ideas')->assertJsonMissingPath('props.content');
});

test('the remote chooses the view and the page', function () {
    $this->patch('/scherm', ['view' => 'ideas', 'focus_id' => null, 'page_count' => 3])->assertRedirect('/scherm');
    remote(['page' => 1])->assertSessionHasNoErrors();
    expect($this->display->refresh()->page)->toBe(1);

    remote(['page' => 9]);
    expect($this->display->refresh()->page)->toBe(2);

    // The same view again does not turn it back.
    remote(['view' => 'ideas']);
    expect($this->display->refresh()->page)->toBe(2);

    remote(['view' => 'plan']);
    expect($this->display->refresh())->view->value->toBe('plan')->page->toBe(0)->page_count->toBe(1);

    remote(['view' => 'script'])->assertSessionHasErrors('view');
    remote(['page' => -1])->assertSessionHasErrors('page');
});

test('a number of pages for the view before is not counted', function () {
    remote(['view' => 'plan']);
    $this->patch('/scherm', ['view' => 'ideas', 'focus_id' => null, 'page_count' => 5]);
    expect($this->display->refresh()->page_count)->toBe(1);
});

test('with fewer pages the screen goes to the last one', function () {
    $this->display->update(['page' => 4, 'page_count' => 5]);
    $this->patch('/scherm', ['view' => 'ideas', 'focus_id' => null, 'page_count' => 2]);
    expect($this->display->refresh()->page)->toBe(1);
});

test('any writer works the screen, and nobody else', function (MemberRole $role, int $status) {
    $member = ProductionMember::factory()->for($this->production)->role($role)->create();
    $this->display->update(['page_count' => 2]);
    $this->actingAs($member->user)->patch(route('productions.displays.update', [$this->production, $this->display]), ['page' => 1])->assertStatus($status);
    expect($this->display->refresh()->page)->toBe($status === 302 ? 1 : 0);
})->with([
    'another writer' => [MemberRole::Writer, 302],
    'director' => [MemberRole::Director, 302],
    'player' => [MemberRole::Actor, 404],
]);

test('a photo is there for the screen only, and only when it is on the board', function () {
    $this->actingAs($this->writer->user)->post(route('productions.ideas.store', $this->production), ['photo' => UploadedFile::fake()->image('boot.jpg')]);
    $idea = $this->production->ideas()->sole();
    auth()->logout();
    $url = "/scherm/ideas/{$idea->id}/photo";

    expect($this->get($url)->assertOk()->headers->get('Cache-Control'))->toContain('no-store')->not->toContain('max-age');

    $other = ideaBy(ProductionMember::factory()->role(MemberRole::Writer)->create(), 'x', ['photo_path' => $idea->photo_path]);
    $this->get("/scherm/ideas/{$other->id}/photo")->assertNotFound();

    $this->withCookie(DisplayPairing::COOKIE, 'wrong')->get($url)->assertNotFound();
    $this->withCookie(DisplayPairing::COOKIE, 'key');
    $idea->update(['parked_at' => now()]);
    $this->get($url)->assertNotFound();
});

test('a screen without a link reports nothing', function () {
    $this->withCookie(DisplayPairing::COOKIE, 'wrong')->patch('/scherm', ['view' => 'ideas', 'focus_id' => null, 'page_count' => 5])->assertNotFound();
});

test('the screen shows the plan in the order of the evening', function (string $view) {
    startedScene($this->production, '1');
    $scene = plannedScene($this->production, null, ['title' => 'Hoogwater', 'summary' => 'Hanna hoort het', 'setting' => 'De stuurhut', 'planned_minutes' => 9]);
    $hanna = Character::factory()->for($this->production)->create(['name' => 'Hanna']);
    $scene->plannedCharacters()->attach($hanna);
    remote(['view' => $view]);

    $this->get('/scherm')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('content.view', $view)
        ->where('content.rows', fn ($rows) => collect($rows)->pluck('scene.title')->sort()->values()->all() === ['Hoogwater', 'Scene 1'])
        ->where('content.rows', function ($rows) use ($hanna) {
            $planned = collect($rows)->pluck('scene')->firstWhere('title', 'Hoogwater');

            return $planned['summary'] === 'Hanna hoort het' && $planned['seconds'] === 540 && $planned['planned'] === [$hanna->id]
                && $planned['in_text'] === null && ! isset($planned['is_in_use']);
        })
        ->where('content.duration.seconds', 540)
        ->where('content.characters', [['id' => $hanna->id, 'name' => 'Hanna']]));
})->with(['plan', 'cast']);

test('an idea fills the screen, and after that the board is where it was', function () {
    $idea = ideaBy($this->writer, 'Een storm');
    $this->display->update(['page' => 2, 'page_count' => 3]);

    remote(['focus_id' => $idea->id])->assertSessionHasNoErrors();
    $this->get('/scherm')->assertInertia(fn (AssertableInertia $page) => $page->where('display.focus_id', $idea->id)->where('display.page', 0));

    // Pages of the idea itself, and one report that is too late.
    $this->patch('/scherm', ['view' => 'ideas', 'focus_id' => null, 'page_count' => 1]);
    $this->patch('/scherm', ['view' => 'ideas', 'focus_id' => $idea->id, 'page_count' => 2]);
    remote(['page' => 1]);
    expect($this->display->refresh())->page->toBe(2)->focus_page->toBe(1);

    remote(['focus_id' => null]);
    expect($this->display->refresh())->page->toBe(2)->focus_id->toBeNull();
});

test('only what is in the view can be in the spotlight', function () {
    $idea = ideaBy($this->writer, 'Weg', ['parked_at' => now()]);
    $scene = plannedScene($this->production);
    $other = ideaBy(ProductionMember::factory()->role(MemberRole::Writer)->create(), 'Van een ander');

    remote(['focus_id' => $idea->id])->assertNotFound();
    remote(['focus_id' => $other->id])->assertNotFound();
    remote(['view' => 'plan']);
    remote(['focus_id' => $scene->id])->assertSessionHasNoErrors();
    expect($this->display->refresh()->focus_id)->toBe($scene->id);
    remote(['view' => 'cast']);
    expect($this->display->refresh()->focus_id)->toBeNull();
    remote(['focus_id' => $scene->id])->assertNotFound();
});

test('what is removed or put aside leaves the spotlight', function (Closure $lose) {
    $idea = ideaBy($this->writer, 'Een storm');
    remote(['focus_id' => $idea->id]);
    $lose($idea);

    $this->get('/scherm')->assertInertia(fn (AssertableInertia $page) => $page->where('display.focus_id', null));
})->with([
    'removed' => [fn ($idea) => $idea->delete()],
    'put aside' => [fn ($idea) => $idea->update(['parked_at' => now()])],
]);

test('a hidden screen gets nothing of the plan, and cannot show itself', function () {
    $this->production->update(['title' => 'GeheimStuk']);
    $idea = ideaBy($this->writer, 'GeheimIdee', ['photo_path' => UploadedFile::fake()->image('x.jpg')->store('x')]);
    $this->get("/scherm/ideas/{$idea->id}/photo")->assertOk();
    remote(['is_hidden' => true]);

    foreach (['ideas', 'plan', 'cast'] as $view) {
        $this->display->refresh()->update(['view' => $view]);
        $this->get('/scherm')->assertDontSee('GeheimIdee')->assertDontSee('GeheimStuk')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('display.is_hidden', true)->where('content', null));
    }

    $this->get("/scherm/ideas/{$idea->id}/photo")->assertNotFound();
    $this->put('/scherm', ['view' => 'ideas', 'is_hidden' => false]);
    expect($this->display->refresh())->hidden_at->not->toBeNull()->view->value->toBe('cast');

    remote(['is_hidden' => false, 'view' => 'ideas']);
    $this->get('/scherm')->assertSee('GeheimIdee');
});

test('light and dark come from the remote', function () {
    remote(['is_dark' => true]);
    $this->get('/scherm')->assertSee('data-theme="light"', false)->assertInertia(fn (AssertableInertia $page) => $page->where('display.is_dark', true));
    remote(['page' => 0]);
    expect($this->display->refresh()->is_dark)->toBeTrue();
});

test('the keys of a laptop choose a view and a page', function () {
    $this->display->update(['page_count' => 2]);
    $this->put('/scherm', ['page' => 1])->assertRedirect('/scherm');
    expect($this->display->refresh()->page)->toBe(1);
    $this->put('/scherm', ['view' => 'plan']);
    expect($this->display->refresh())->view->value->toBe('plan')->page->toBe(0);
    $this->withCookie(DisplayPairing::COOKIE, 'wrong')->put('/scherm', ['page' => 1])->assertNotFound();
});

test('two screens show different things, and then have their code on them', function () {
    $this->get('/scherm')->assertInertia(fn (AssertableInertia $page) => $page->where('display.code', null));
    $second = $this->production->displays()->create([
        'linked_by' => $this->writer->id, 'token_hash' => hash('sha256', 'second'), 'code' => 'PQRT', 'expires_at' => now()->addHour(),
    ]);
    $this->actingAs($this->writer->user)->patch(route('productions.displays.update', [$this->production, $second]), ['view' => 'plan']);

    $this->get('/scherm')->assertInertia(fn (AssertableInertia $page) => $page->where('display.code', 'K7M4')->where('display.view', 'ideas'));
    $this->withCookie(DisplayPairing::COOKIE, 'second')->get('/scherm')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('display.code', 'PQRT')->where('display.view', 'plan'));
    $this->get(route('productions.displays.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('displays', fn ($displays) => collect($displays)->pluck('code')->all() === ['PQRT', 'K7M4'])
        ->has('board.ideas')->has('scenes'));
});
