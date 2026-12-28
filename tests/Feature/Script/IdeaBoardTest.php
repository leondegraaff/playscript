<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Idea;
use App\Models\IdeaStack;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\IdeaBoard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake();
    $this->production = Production::factory()->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Noor']);
    $this->other = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Daan']);
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->actingAs($this->writer->user);
});

function ideaBy(ProductionMember $member, string $text, array $extra = []): Idea
{
    return IdeaBoard::add($member->production, $member, ['text' => $text, ...$extra]);
}

function stackNamed(Production $production, string $name): IdeaStack
{
    return $production->ideaStacks()->create(['name' => $name, 'position' => $production->ideaStacks()->count()]);
}

/** @return list<string> the words in a pile, from the top */
function pileOf(Production $production, ?IdeaStack $stack = null, bool $isParked = false): array
{
    return $production->ideas()->get()
        ->filter(fn (Idea $idea) => ($idea->parked_at !== null) === $isParked && $idea->idea_stack_id === $stack?->id)
        ->pluck('text')->values()->all();
}

test('ten ideas in a row are on the board, the last one on top', function () {
    foreach (range(1, 10) as $number) {
        $this->post(route('productions.ideas.store', $this->production), ['text' => "Idee {$number}"])->assertSessionHasNoErrors();
    }

    $this->get(route('productions.ideas.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('productions/ideas')
        ->has('ideas', 10)
        ->where('ideas.0', fn ($idea) => $idea['text'] === 'Idee 10' && $idea['author'] === 'Noor' && $idea['stack_id'] === null && ! $idea['is_parked'])
        ->where('ideas.9.text', 'Idee 1'));
});

test('an address on its own is a link, and words stay as they were typed', function (string $typed, ?string $text, ?string $url) {
    $this->post(route('productions.ideas.store', $this->production), ['text' => $typed])->assertSessionHasNoErrors();
    expect($this->production->ideas()->sole()->only('text', 'url'))->toBe(compact('text', 'url'));
})->with([
    ['https://voorbeeld.nl/veer', null, 'https://voorbeeld.nl/veer'],
    ['Zie https://voorbeeld.nl', 'Zie https://voorbeeld.nl', null],
    ["\"Is dit het veer?\"\n\"Dat hangt ervan af.\"", "\"Is dit het veer?\"\n\"Dat hangt ervan af.\"", null],
    ['javascript:alert(1)', 'javascript:alert(1)', null],
]);

test('a card is changed, by anyone who writes, and is never empty', function () {
    $idea = ideaBy($this->other, 'Oud');
    $url = route('productions.ideas.update', [$this->production, $idea]);

    $this->patch($url, ['text' => 'Nieuw', 'url' => 'https://voorbeeld.nl'])->assertSessionHasNoErrors();
    expect($idea->refresh()->only('text', 'url', 'created_by'))->toBe(['text' => 'Nieuw', 'url' => 'https://voorbeeld.nl', 'created_by' => $this->other->id]);
    $this->patch($url, ['text' => '', 'url' => ''])->assertSessionHasErrors('text');
    $this->patch($url, ['text' => 'X', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
    $this->post(route('productions.ideas.store', $this->production), ['text' => ' '])->assertSessionHasErrors('text');
});

test('a photo is on the board, for whoever writes only', function () {
    $this->post(route('productions.ideas.store', $this->production), ['photo' => UploadedFile::fake()->image('telefoon.jpg'), 'text' => 'De pont'])->assertSessionHasNoErrors();
    $idea = $this->production->ideas()->sole();
    Storage::assertExists($idea->photo_path);
    $url = route('productions.ideas.photo', [$this->production, $idea]);
    expect($this->get($url)->assertOk()->headers->get('Cache-Control'))->toContain('private');

    foreach ([[MemberRole::Actor, null], [MemberRole::Department, Department::Props]] as [$role, $department]) {
        $this->actingAs(ProductionMember::factory()->for($this->production)->role($role, $department)->create()->user);
        $this->get($url)->assertNotFound();
    }

    $this->actingAs(ProductionMember::factory()->create()->user);
    $this->get($url)->assertNotFound();
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('a photo is replaced and removed with its file, but not when it is all there is', function () {
    $this->post(route('productions.ideas.store', $this->production), ['photo' => UploadedFile::fake()->image('een.jpg')])->assertSessionHasNoErrors();
    $idea = $this->production->ideas()->sole();
    $first = $idea->photo_path;
    $this->post(route('productions.ideas.photo.store', [$this->production, $idea]), ['photo' => UploadedFile::fake()->image('twee.jpg')])->assertSessionHasNoErrors();
    Storage::assertMissing($first);
    $second = $idea->refresh()->photo_path;

    $this->delete(route('productions.ideas.photo.destroy', [$this->production, $idea]))->assertSessionHasErrors('photo');
    Storage::assertExists($second);
    $idea->update(['text' => 'Met woorden']);
    $this->delete(route('productions.ideas.photo.destroy', [$this->production, $idea]))->assertSessionHasNoErrors();
    Storage::assertMissing($second);
    $this->post(route('productions.ideas.store', $this->production), ['photo' => UploadedFile::fake()->create('stuk.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');
});

test('an idea moves to a stack, within it, and aside', function () {
    $stack = stackNamed($this->production, 'Einde');
    [$a, $b, $c] = array_map(fn (string $text) => ideaBy($this->other, $text), ['A', 'B', 'C']);
    $move = fn (Idea $idea, array $to) => $this->put(route('productions.ideas.move', [$this->production, $idea]), ['stack_id' => null, 'is_parked' => false, 'before' => null, ...$to])->assertSessionHasNoErrors();
    expect(pileOf($this->production))->toBe(['C', 'B', 'A']);

    $move($a, ['before' => $c->id]);
    expect(pileOf($this->production))->toBe(['A', 'C', 'B']);
    $move($a, ['stack_id' => $stack->id]);
    $move($c, ['stack_id' => $stack->id]);
    $move($b, ['stack_id' => $stack->id, 'before' => $c->id]);
    expect(pileOf($this->production, $stack))->toBe(['A', 'B', 'C'])->and(pileOf($this->production))->toBe([]);

    $move($b, ['is_parked' => true]);
    expect(pileOf($this->production, null, true))->toBe(['B'])->and(pileOf($this->production, $stack))->toBe(['A', 'C']);
    $move($b, []);
    expect(pileOf($this->production))->toBe(['B'])->and($b->refresh()->parked_at)->toBeNull();

    $foreign = stackNamed(Production::factory()->create(), 'Elders');
    $this->put(route('productions.ideas.move', [$this->production, $b]), ['stack_id' => $foreign->id, 'is_parked' => false])->assertSessionHasErrors('stack_id');
});

test('a stack that is removed loses no idea', function () {
    $stack = stackNamed($this->production, 'Grappen');
    ideaBy($this->writer, 'Los');
    ideaBy($this->writer, 'Grap 1', ['idea_stack_id' => $stack->id]);
    ideaBy($this->writer, 'Grap 2', ['idea_stack_id' => $stack->id]);

    $this->delete(route('productions.idea-stacks.destroy', [$this->production, $stack]))->assertSessionHasNoErrors();
    expect($this->production->ideaStacks()->count())->toBe(0)
        ->and(pileOf($this->production))->toBe(['Los', 'Grap 2', 'Grap 1']);
});

test('stacks have a name of their own and an order', function () {
    foreach (['Personages', 'Grappen', 'Einde'] as $name) {
        $this->post(route('productions.idea-stacks.store', $this->production), ['name' => $name])->assertSessionHasNoErrors();
    }

    $this->post(route('productions.idea-stacks.store', $this->production), ['name' => 'Einde'])->assertSessionHasErrors('name');
    $end = $this->production->ideaStacks()->firstWhere('name', 'Einde');
    $this->patch(route('productions.idea-stacks.update', [$this->production, $end]), ['name' => 'Einde'])->assertSessionHasNoErrors();
    $this->patch(route('productions.idea-stacks.update', [$this->production, $end]), ['name' => 'Slot'])->assertSessionHasNoErrors();
    $this->put(route('productions.idea-stacks.move', [$this->production, $end]), ['position' => 1])->assertSessionHasNoErrors();
    expect($this->production->ideaStacks()->pluck('name')->all())->toBe(['Personages', 'Slot', 'Grappen']);
});

test('a writer removes the own ideas and the director those of anyone, with the photo', function () {
    $own = ideaBy($this->writer, 'Van mij', ['photo_path' => UploadedFile::fake()->image('a.jpg')->store('x')]);
    $others = ideaBy($this->other, 'Van Daan');
    $path = $own->photo_path;

    $this->delete(route('productions.ideas.destroy', [$this->production, $others]))->assertForbidden();
    $this->delete(route('productions.ideas.destroy', [$this->production, $own]))->assertSessionHasNoErrors();
    Storage::assertMissing($path);
    $this->get(route('productions.ideas.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->has('ideas', 1)->where('ideas.0.can_remove', false));

    $this->actingAs($this->director->user);
    $this->delete(route('productions.ideas.destroy', [$this->production, $others]))->assertSessionHasNoErrors();
    expect($this->production->ideas()->count())->toBe(0);
});

test('replies stand in order, and each one is of its writer', function () {
    $idea = ideaBy($this->other, 'De brug gaat open');
    $this->post(route('productions.idea-replies.store', [$this->production, $idea]), ['body' => 'Eerst'])->assertSessionHasNoErrors();
    $theirs = $idea->replies()->create(['production_member_id' => $this->other->id, 'author' => 'Daan', 'body' => 'Dan']);
    $mine = $idea->replies()->firstOrFail();

    $this->get(route('productions.ideas.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('ideas.0.replies', fn ($replies) => $replies->pluck('body')->all() === ['Eerst', 'Dan'] && $replies->pluck('is_mine')->all() === [true, false] && $replies->pluck('can_remove')->all() === [true, false]));

    $this->patch(route('productions.idea-replies.update', [$this->production, $idea, $mine]), ['body' => 'Anders'])->assertSessionHasNoErrors();
    $this->patch(route('productions.idea-replies.update', [$this->production, $idea, $theirs]), ['body' => 'Anders'])->assertForbidden();
    $this->delete(route('productions.idea-replies.destroy', [$this->production, $idea, $theirs]))->assertForbidden();

    $this->actingAs($this->director->user);
    $this->patch(route('productions.idea-replies.update', [$this->production, $idea, $theirs]), ['body' => 'Anders'])->assertForbidden();
    $this->delete(route('productions.idea-replies.destroy', [$this->production, $idea, $theirs]))->assertSessionHasNoErrors();
    expect($idea->replies()->pluck('body')->all())->toBe(['Anders']);
});

test('ideas and replies stay when their writer leaves', function () {
    $idea = ideaBy($this->other, 'Blijft');
    $idea->replies()->create(['production_member_id' => $this->other->id, 'author' => 'Daan', 'body' => 'Ook']);
    $this->other->delete();

    $this->get(route('productions.ideas.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('ideas.0.text', 'Blijft')->where('ideas.0.author', null)->where('ideas.0.can_remove', false)
        ->where('ideas.0.replies.0.author', 'Daan'));
});

test('the board is not there for whoever does not write', function (MemberRole $role, ?Department $department) {
    $idea = ideaBy($this->writer, 'Geheim');
    $stack = stackNamed($this->production, 'Geheim');
    $this->actingAs(ProductionMember::factory()->for($this->production)->role($role, $department)->create()->user);

    $this->get(route('productions.ideas.index', $this->production))->assertNotFound();
    $this->post(route('productions.ideas.store', $this->production), ['text' => 'X'])->assertNotFound();
    $this->post(route('productions.idea-stacks.store', $this->production), ['name' => 'X'])->assertNotFound();

    foreach ([0, 100] as $more) {
        $this->patch(route('productions.ideas.update', [$this->production, $idea->id + $more]), ['text' => 'X'])->assertNotFound();
        $this->delete(route('productions.ideas.destroy', [$this->production, $idea->id + $more]))->assertNotFound();
        $this->post(route('productions.idea-replies.store', [$this->production, $idea->id + $more]), ['body' => 'X'])->assertNotFound();
        $this->delete(route('productions.idea-stacks.destroy', [$this->production, $stack->id + $more]))->assertNotFound();
    }

    expect($idea->refresh()->text)->toBe('Geheim');
})->with([[MemberRole::Actor, null], [MemberRole::Department, Department::Set]]);

test('a closed production keeps its board as it was', function () {
    $idea = ideaBy($this->writer, 'Blijft', ['photo_path' => UploadedFile::fake()->image('a.jpg')->store('x')]);
    $this->production->forceFill(['closed_at' => now()])->save();

    $this->get(route('productions.ideas.index', $this->production))->assertOk();
    $this->get(route('productions.ideas.photo', [$this->production, $idea]))->assertOk();
    $this->post(route('productions.ideas.store', $this->production), ['text' => 'X'])->assertForbidden();
    $this->put(route('productions.ideas.move', [$this->production, $idea]), ['is_parked' => true])->assertForbidden();
    $this->post(route('productions.idea-replies.store', [$this->production, $idea]), ['body' => 'X'])->assertForbidden();
    $this->delete(route('productions.ideas.destroy', [$this->production, $idea]))->assertForbidden();
});

test('an idea of another production is not found', function () {
    $idea = ideaBy(ProductionMember::factory()->role(MemberRole::Writer)->create(), 'Elders');

    $this->patch(route('productions.ideas.update', [$this->production, $idea]), ['text' => 'X'])->assertNotFound();
    $this->get(route('productions.ideas.photo', [$this->production, $idea]))->assertNotFound();
});
