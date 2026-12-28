<?php

use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Enums\MemberRole;
use App\Models\Annotation;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Support\PageMargin;
use App\Support\Pdf;
use App\Support\PrintContent;
use App\Support\Roles;
use App\Support\ScriptLine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->production = Production::query()->sole();
    $this->actingAs(User::query()->where('email', 'speler@example.com')->sole());
});

function paper(string $document, array $options = [])
{
    return test()->get(route('productions.print.show', [test()->production, $document, ...$options]))->assertOk();
}

function roleKey(string $name): string
{
    return Roles::of(test()->production)->firstWhere('name', $name)['key'];
}

test('a player gets the own lines marked, with the name on every page', function () {
    $html = paper('script', ['role' => 'mine'])
        ->assertSee('<h1>Maria A<span>Speler</span></h1>', false)
        ->assertSee('"Maria A · Speler"', false)
        ->assertSee('Scène 1 · De lamp gaat uit')
        // Maria speaks in scene 2 as well, but there the other generation plays.
        ->assertDontSee('Scène 2 · Drie brieven')
        ->getContent();

    expect(substr_count($html, 'line said own'))->toBe(2)
        ->and(substr_count($html, 'class="line said'))->toBe(5);
});

test('a role plays in the scenes of its generation', function () {
    paper('script', ['role' => roleKey('Maria B')])
        ->assertSee('Wende')
        ->assertSee('Scène 2 · Drie brieven')
        ->assertDontSee('Scène 1 · De lamp gaat uit');

    paper('script', ['role' => roleKey('Maria B'), 'whole' => 1])->assertSee('Scène 1 · De lamp gaat uit');
    $this->get(route('productions.print.show', [$this->production, 'script', 'role' => '999']))->assertNotFound();
});

test('a player with three characters sees all three', function () {
    $player = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create(['display_name' => 'Ruth']);

    foreach (['Postbode', 'Burgemeester'] as $name) {
        $this->production->characters()->where('name', $name)->sole()->castings()->update(['production_member_id' => $player->id]);
    }
    $this->production->characters()->where('name', 'Iedereen')->sole()->castings()->create(['production_member_id' => $player->id]);

    $this->actingAs($player->user);
    paper('script', ['role' => 'mine'])->assertSee('Postbode, Burgemeester, Iedereen<span>Ruth</span>', false);
    $this->get(route('productions.scenes.show', [$this->production, $this->production->scenes()->first()]))
        ->assertInertia(fn ($page) => $page->where('roles', fn ($roles) => collect($roles)->where('is_mine', true)->count() === 3));
});

test('the full script has every mark, note and open comment', function () {
    $scene = $this->production->scenes()->where('number', '1')->sole();
    $comment = $scene->comments()->sole();
    $scene->comments()->create(['parent_id' => $comment->id, 'block_uid' => $comment->block_uid, 'author' => 'Techniek', 'body' => 'Ja, dat klopt.']);
    $scene->comments()->create(['block_uid' => $comment->block_uid, 'author' => 'Regie', 'body' => 'Al opgelost.', 'resolved_at' => now()]);
    $scene->comments()->create(['block_uid' => (string) Str::uuid(), 'author' => 'Regie', 'body' => 'Over een alinea die weg is.']);

    $html = paper('full')
        ->assertSeeInOrder(['Scène 1 · De lamp gaat uit', 'Klopt dit met het decor?', 'Ja, dat klopt.', 'Over een alinea die weg is.', 'Wissel naar scène 2', 'Scène 2 · Drie brieven', 'Scène 3 · Weer licht'])
        ->assertDontSee('Al opgelost.')
        ->assertSee('Lamp draait, maanlicht')
        ->getContent();
    $marks = Annotation::query()->distinct()->count('mark_id');

    // A number in the text and one in the margin.
    expect($marks)->toBeGreaterThan(0)
        ->and(substr_count($html, '<sup>'))->toBe($marks * 2);

    paper('full', ['scene' => $scene->id])->assertDontSee('Drie brieven');
});

test('tech gets a standby before every cue and the changeover at the end', function () {
    $html = paper('tech', ['scene' => $this->production->scenes()->where('number', '1')->value('id')])
        ->assertSee('Lamp draait, maanlicht')
        ->assertSee('Wissel naar scène 2 · tijdens Storm op komst')
        ->assertSee('<span data-annotation="light">De lamp gaat uit.</span>', false)
        ->assertDontSee('Drie brieven')
        ->getContent();

    // The first cue is in the first paragraph, so its standby comes before it.
    expect(strpos($html, 'Standby geluid'))->toBeLessThan(strpos($html, 'geluid · GO'))
        ->and(substr_count($html, 'class="go"'))->toBe(3)
        ->and(substr_count($html, 'class="standby"'))->toBe(3);
});

test('a script on paper has the marks of the editor, for a role only its own', function () {
    $kinds = fn (array $options = []) => collect(Str::matchAll('/<span data-annotation="(\w+)"/', paper('script', $options)->getContent()))->unique()->sort()->values()->all();

    expect($kinds())->toContain('light', 'sound', 'prop')
        ->and(array_diff($kinds(['role' => roleKey('Maria A'), 'whole' => 1]), ['entrance', 'prop']))->toBe([])
        ->and($kinds(['role' => roleKey('Maria A'), 'whole' => 1]))->not->toBe([]);
});

test('a mark over words with their own style stays one mark', function () {
    $mark = fn (string $id, string $kind) => ['type' => 'annotation', 'attrs' => ['id' => $id, 'kind' => $kind]];
    $line = new ScriptLine('uid', BlockType::Free, null, null, null, [
        ['type' => 'text', 'text' => 'De ', 'marks' => [$mark('a', 'light')]],
        ['type' => 'text', 'text' => 'lamp', 'marks' => [$mark('a', 'light'), $mark('b', 'prop'), ['type' => 'bold']]],
        ['type' => 'text', 'text' => ' & weg'],
    ], 'De lamp & weg');

    expect((string) PrintContent::numbered($line, ['a' => 1, 'b' => 2]))
        ->toBe('<span data-annotation="light">De <span data-annotation="prop"><strong>lamp</strong></span></span><sup>1</sup><sup>2</sup> &amp; weg')
        ->and((string) PrintContent::html($line, [AnnotationType::Prop]))
        ->toBe('De <span data-annotation="prop"><strong>lamp</strong></span> &amp; weg');
});

test('props have a page per scene, wide and compact', function () {
    foreach (['props', 'props-compact'] as $document) {
        $html = paper($document)->assertSee('Drie brieven')->assertSee('Maria B')->assertSee('Scène 2 van 3')->getContent();
        expect(substr_count($html, '<section class="sheet">'))->toBe(1);
    }
});

test('changeovers have a page each, with the tasks per person', function () {
    $html = paper('changeovers')
        ->assertSee('Vloer: Dicht wordt Losse plank')
        ->assertSee('Blijft staan: Tafel')
        ->assertSee('Wissel 2 van 2')
        ->getContent();

    expect(substr_count($html, '<section class="sheet">'))->toBe(2);
});

test('names cannot break out of the page', function () {
    expect(PageMargin::text('a"}</style>\\'))->toBe('"a\\22 \\7d \\3c \\2f style\\3e \\5c "');

    $this->production->update(['name' => '<script>x</script>']);
    paper('changeovers')->assertDontSee('<script>x', false);
});

test('only members see the papers', function () {
    $this->actingAs(User::factory()->create());
    $this->get(route('productions.print.show', [$this->production, 'script']))->assertNotFound();
    $this->get(route('productions.print.pdf', [$this->production, 'script']))->assertNotFound();
});

test('the pdf is made from the same page', function () {
    $response = $this->get(route('productions.print.pdf', [$this->production, 'script', 'role' => 'mine']))->assertOk();

    expect($response->getContent())->toStartWith('%PDF')
        ->and($response->headers->get('Content-Disposition'))->toContain('demoproductie-spelersscript.pdf');
})->skip(function () {
    try {
        Pdf::browser();
    } catch (RuntimeException) {
        return 'Needs Chromium';
    }

    return false;
});
