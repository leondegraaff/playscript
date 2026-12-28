<?php

use App\Enums\Acquire;
use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Enums\CueKind;
use App\Enums\Department;
use App\Enums\LookItemStatus;
use App\Enums\MemberRole;
use App\Enums\PropStatus;
use App\Enums\TaskStatus;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\Task;
use App\Support\AnnotationIndex;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo('2026-11-14 12:00');
    $this->production = Production::factory()->create();
    $person = fn (string $name, MemberRole $role, ?Department $department = null) => ProductionMember::factory()
        ->for($this->production)->role($role, $department)->create(['display_name' => $name]);
    $this->director = $person('Regie', MemberRole::Director);
    $this->ruben = $person('Ruben', MemberRole::Department, Department::Set);
    $this->ruth = $person('Ruth', MemberRole::Actor);
    $this->selma = $person('Selma', MemberRole::Actor);
    $look = fn (string $name, ProductionMember $member) => Casting::query()->create([
        'character_id' => Character::factory()->for($this->production)->create(['name' => $name])->id,
        'production_member_id' => $member->id,
    ])->look;
    $this->annabel = $look('Annabel', $this->ruth);
    $this->marilou = $look('Marilou', $this->selma);
});

/** @param array<string, mixed> $query */
function board(ProductionMember $member, array $query = []): array
{
    return test()->actingAs($member->user)->get(route('productions.tasks.index', [test()->production, ...$query]))->assertOk()->inertiaProps();
}

/** @return list<string> */
function titles(array $cards): array
{
    return array_column($cards, 'title');
}

test('the board shows all work from where it is, and nothing twice', function () {
    $prop = $this->production->props()->create(['name' => 'Platen', 'due_date' => '2026-11-10', 'cost_cents' => 650]);
    $this->production->setElements()->create(['name' => 'Boekenkast', 'due_date' => '2026-11-20']);
    $this->production->cues()->make(['kind' => CueKind::Light, 'description' => 'Ledstrip naar 1974'])->forceFill(['number' => 2])->save();
    $this->annabel->items()->create(['name' => 'Pruik', 'status' => LookItemStatus::Ordered]);
    $this->production->tasks()->create(['title' => 'Posters ophangen', 'department' => Department::Set]);
    $gone = $this->production->props()->create(['name' => 'Weg', 'cost_cents' => 100]);
    $gone->forceFill(['orphaned_at' => now()])->save();

    $page = board($this->director);
    expect(titles($page['columns']['todo']['cards']))->toBe(['Platen', 'Boekenkast', 'L2 · Ledstrip naar 1974', 'Posters ophangen'])
        ->and(titles($page['columns']['doing']['cards']))->toBe(['Pruik · Annabel'])
        ->and($page['counts'])->toBe(['total' => 5, 'late' => 1, 'unowned' => 5, 'attention' => 5])
        // What fell out of the script still cost something.
        ->and($page['costs'])->toBe(['departments' => ['tech' => 0, 'set' => 0, 'props' => 750, 'band' => 0, 'wardrobe' => 0, 'general' => 0], 'total' => 750]);

    // Dragging sets the first status of the group on the prop itself.
    $this->put(route('productions.work.update', [$this->production, 'prop', $prop->id]), ['group' => 'done'])->assertRedirect();
    expect($prop->refresh()->status)->toBe(PropStatus::Ready)
        ->and(collect($this->get(route('productions.props.index', $this->production))->inertiaProps('props'))->firstWhere('name', 'Platen')['status'])->toBe('ready')
        ->and(titles(board($this->director)['columns']['done']['cards']))->toBe(['Platen']);

    // And the other way round.
    $this->patch(route('productions.props.update', [$this->production, $prop]), ['name' => 'Platen', 'status' => 'found']);
    expect(titles(board($this->director)['columns']['doing']['cards']))->toContain('Platen');
});

test('a mark in the script gives a card in the first column', function () {
    $prop = $this->production->props()->create(['name' => 'Sleutelbos']);
    $scene = Scene::factory()->for($this->production)->create(['number' => '4']);
    $block = $scene->blocks()->create([
        'uid' => (string) Str::uuid(), 'type' => BlockType::Direction, 'position' => 0, 'version' => 1, 'plain_text' => 'Bos',
        'content' => [['type' => 'text', 'text' => 'Bos', 'marks' => [[
            'type' => 'annotation',
            'attrs' => ['id' => (string) Str::uuid(), 'kind' => AnnotationType::Prop->value, 'subjects' => [$prop->id], 'direction' => null, 'note' => null],
        ]]]],
    ]);
    AnnotationIndex::rebuild($block->scene);

    expect(board($this->director)['columns']['todo']['cards'][0])->toMatchArray(['title' => 'Sleutelbos', 'scenes' => 'Scène 4', 'owner' => null, 'type' => 'prop']);
});

test('the last column shows twenty and counts all', function () {
    foreach (range(1, 51) as $number) {
        $this->travel(1)->seconds();
        $this->production->tasks()->create(['title' => "Taak {$number}", 'status' => TaskStatus::Done]);
    }

    $done = board($this->director)['columns']['done'];
    expect($done['total'])->toBe(51)->and($done['cards'])->toHaveCount(20)->and($done['cards'][0]['title'])->toBe('Taak 51');
    // A link to one that is not shown opens it all the same.
    expect(board($this->director, ['open' => Task::query()->where('title', 'Taak 1')->value('id')])['linked']['title'])->toBe('Taak 1');
});

test('the filter chooses a department or what is mine', function () {
    $this->production->tasks()->create(['title' => 'Decor', 'department' => Department::Set, 'owner_member_id' => $this->director->id]);
    $this->production->tasks()->create(['title' => 'Band', 'department' => Department::Band]);
    $this->production->tasks()->create(['title' => 'Algemeen']);

    $shown = fn (array $query) => titles(board($this->director, $query)['columns']['todo']['cards']);
    expect($shown(['department' => 'set']))->toBe(['Decor'])
        ->and($shown(['department' => 'band']))->toBe(['Band'])
        ->and($shown(['mine' => 1]))->toBe(['Decor'])
        ->and($shown([]))->toBe(['Algemeen', 'Band', 'Decor'])
        ->and(board($this->director)['departments'])->toBe(['wardrobe', 'set', 'props', 'tech', 'band']);
});

test('my tasks are all I do, what is late first', function () {
    $own = ['owner_member_id' => $this->ruth->id];
    $this->production->tasks()->create(['title' => 'Posters ophangen', 'department' => Department::Set, 'due_date' => '2026-11-21', ...$own]);
    $this->annabel->items()->create(['name' => 'Witte sneakers', 'acquire' => Acquire::Bring, 'due_date' => '2026-11-19']);
    $wig = $this->annabel->items()->create(['name' => 'Pruik', 'acquire' => Acquire::Buy, 'due_date' => '2026-11-13', 'cost_cents' => 2495, ...$own]);
    $this->marilou->items()->create(['name' => 'Jurk', 'cost_cents' => 100]);

    $mine = fn () => $this->actingAs($this->ruth->user)->get(route('productions.tasks.mine', $this->production))->assertOk()->inertiaProps();
    expect(titles($mine()['open']))->toBe(['Pruik · Annabel', 'Witte sneakers · Annabel', 'Posters ophangen'])
        ->and($mine()['open'][0])->toMatchArray(['is_late' => true, 'cost_cents' => 2495, 'url' => route('productions.looks.show', [$this->production, $this->annabel], false)]);

    $this->put(route('productions.work.update', [$this->production, 'look_item', $wig->id]), ['group' => 'done'])->assertRedirect();
    expect(titles($mine()['open']))->toHaveCount(2)->and(titles($mine()['done']))->toBe(['Pruik · Annabel']);

    // The board of a player leaves out what the others wear.
    $board = board($this->ruth);
    expect(titles($board['columns']['todo']['cards']))->not->toContain('Jurk · Marilou')
        ->and($board['costs'])->toBe(['departments' => ['set' => 0, 'wardrobe' => 2495], 'total' => 2495]);
});

test('a department adds work for anyone, a player for themselves', function () {
    $add = fn (ProductionMember $member, array $data) => $this->actingAs($member->user)->post(route('productions.tasks.store', $this->production), $data);

    $add($this->ruben, ['title' => 'Schilderen', 'department' => 'set', 'owner_member_id' => $this->selma->id, 'cost_cents' => 1200])->assertSessionHasNoErrors();
    $add($this->ruth, ['title' => 'Tekst leren', 'owner_member_id' => $this->selma->id, 'cost_cents' => 300, 'due_date' => '2026-12-01'])->assertSessionHasNoErrors();
    expect(Task::query()->where('title', 'Schilderen')->sole())->owner_member_id->toBe($this->selma->id)->created_by->toBe($this->ruben->id)
        ->and(Task::query()->where('title', 'Tekst leren')->sole())->owner_member_id->toBe($this->ruth->id)->department->toBeNull()->cost_cents->toBe(300);

    $add($this->ruth, ['title' => 'Voor decor', 'department' => 'set'])->assertSessionHasErrors('department');
    $add($this->ruben, ['title' => 'Voor kostuum', 'department' => 'wardrobe'])->assertSessionHasErrors('department');
    $add($this->ruben, ['title' => ''])->assertSessionHasErrors('title');
});

test('whoever does a task changes it, but cannot move it to a department', function () {
    $task = $this->production->tasks()->create(['title' => 'Posters', 'department' => Department::Set, 'owner_member_id' => $this->ruth->id]);
    $url = route('productions.tasks.update', [$this->production, $task]);

    $this->actingAs($this->selma->user)->patch($url, ['title' => 'Van mij'])->assertForbidden();
    $this->delete(route('productions.tasks.destroy', [$this->production, $task]))->assertForbidden();
    $this->actingAs($this->ruth->user)->patch($url, ['title' => 'Posters ophangen', 'status' => 'done', 'cost_cents' => 500])->assertSessionHasNoErrors();
    expect($task->refresh())->title->toBe('Posters ophangen')->cost_cents->toBe(500)->done_at->not->toBeNull()->department->toBe(Department::Set);
    $this->patch($url, ['title' => 'Posters', 'department' => 'props'])->assertSessionHasErrors('department');

    $this->actingAs($this->ruben->user)->delete(route('productions.tasks.destroy', [$this->production, $task]))->assertRedirect();
    expect(Task::query()->count())->toBe(0);

    $other = ProductionMember::factory()->role(MemberRole::Director)->create();
    $foreign = $this->production->tasks()->create(['title' => 'Anders']);
    $this->actingAs($other->user)->patch(route('productions.tasks.update', [$other->production, $foreign]), ['title' => 'x'])->assertNotFound();
});

test('a comment that was sent to a department becomes one task', function () {
    $scene = Scene::factory()->for($this->production)->create(['number' => '4']);
    $comment = $scene->comments()->create(['block_uid' => (string) Str::uuid(), 'author' => 'Regie', 'body' => "De kast moet  breder\nMinstens een meter"]);
    $make = fn (ProductionMember $member) => $this->actingAs($member->user)->post(route('productions.comments.task', [$this->production, $scene, $comment]));

    $make($this->director)->assertForbidden();
    $comment->update(['department' => Department::Set]);
    $make($this->ruth)->assertForbidden();
    $make($this->ruben)->assertRedirect();
    $make($this->director)->assertRedirect();

    $task = Task::query()->sole();
    expect($task)->title->toBe('De kast moet breder')->department->toBe(Department::Set)->owner_member_id->toBeNull()
        ->note->toBe("Scène 4, Regie: De kast moet  breder\nMinstens een meter")
        ->and($comment->refresh()->task_id)->toBe($task->id)
        ->and($this->get(route('productions.scenes.show', [$this->production, $scene]))->inertiaProps('comments.0.task_id'))->toBe($task->id);

    $task->delete();
    expect($comment->refresh()->task_id)->toBeNull();
});
