<?php

use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\Language;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\LoginLink;
use App\Notifications\ProductionInvitation;
use App\Support\EventText;
use App\Support\ScheduleMessage;
use App\Support\TtsGenerator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;

/**
 * @return array<string, array<string, string>> per file, the texts by key
 */
function textsIn(Language $language): array
{
    $files = [
        'ui' => json_decode((string) file_get_contents(lang_path("{$language->value}/ui.json")), true),
        'framework' => json_decode((string) file_get_contents(lang_path("{$language->value}.json")), true),
    ];

    foreach (glob(lang_path("{$language->value}/*.php")) as $path) {
        $files[basename($path)] = Arr::dot(require $path);
    }

    return $files;
}

dataset('other languages', array_values(array_filter(Language::cases(), fn (Language $language) => $language !== Language::Dutch)));

test('no text is missing or left over', function (Language $language) {
    $own = textsIn($language);

    foreach (textsIn(Language::Dutch) as $file => $texts) {
        expect($own)->toHaveKey($file)
            ->and(array_diff(array_keys($texts), array_keys($own[$file])))->toBe([], "missing in {$language->value} {$file}")
            ->and(array_diff(array_keys($own[$file]), array_keys($texts)))->toBe([], "left over in {$language->value} {$file}");
    }

    expect(file_get_contents(resource_path("js/lang/{$language->value}.ts")))->toContain("/lang/{$language->value}/ui.json", "language: '{$language->value}'")
        ->and(file_get_contents(resource_path('js/lib/i18n.ts')))->toContain("    {$language->value}: '")
        ->and(file_get_contents(base_path('vite.config.ts')))->toContain("resources/js/lang/{$language->value}.ts");
})->with('other languages');

test('every text has the same places to fill in, and none is empty', function (Language $language) {
    $places = function (string $text): array {
        preg_match_all('/:([a-z_]+)/i', $text, $found);
        $names = array_unique(array_map(strtolower(...), $found[1]));
        sort($names);

        return $names;
    };
    $own = textsIn($language);

    foreach (Arr::except(textsIn(Language::Dutch), 'validation.php') as $file => $texts) {
        foreach ($texts as $key => $text) {
            expect(trim($own[$file][$key]) === '')->toBe(trim($text) === '', "{$file} {$key}")
                ->and($places($own[$file][$key]))->toBe($places($text), "{$file} {$key}")
                ->and(substr_count($own[$file][$key], '|'))->toBe(substr_count($text, '|'), "{$file} {$key}");
        }
    }
})->with('other languages');

test('a guest reads what the browser asks for', function (string $asked, string $language) {
    $this->withHeader('Accept-Language', $asked)->get(route('login'))
        ->assertOk()->assertSee("<html lang=\"{$language}\"", false)
        ->assertInertia(fn ($page) => $page->where('locale', $language));
})->with([
    ['en-GB,en;q=0.9,nl;q=0.5', 'en'],
    ['nl-NL,nl;q=0.9,en;q=0.8', 'nl'],
    ['ja', 'nl'],
    ['de-AT,de;q=0.9,en;q=0.5', 'de'],
    ['fr-CA', 'fr'],
    ['pt,es;q=0.8', 'es'],
    ['it', 'it'],
]);

test('a guest can choose, and keeps it', function () {
    $response = $this->from(route('login'))->patch(route('language.update'), ['language' => 'en']);
    $response->assertRedirect(route('login'))->assertCookie('language', 'en');

    $this->withCookie('language', 'en')->get(route('login'))->assertSee('<html lang="en"', false);
    $this->patch(route('language.update'), ['language' => 'xx'])->assertSessionHasErrors('language');
});

test('the choice of a user goes before the browser', function () {
    $user = User::factory()->create();
    expect($user->language)->toBe(Language::Dutch);

    $this->actingAs($user)->patch(route('language.update'), ['language' => 'en']);
    expect($user->fresh()->language)->toBe(Language::English);
    $this->actingAs($user->fresh())->get(route('productions.index'))->assertSee('<html lang="en"', false);
});

test('a page that is open in another language is loaded again', function () {
    $user = User::factory()->create();
    $headers = ['X-Inertia' => 'true'];
    $version = $this->actingAs($user)->get(route('productions.index'))->inertiaPage()['version'];
    $this->get(route('productions.index'), [...$headers, 'X-Inertia-Version' => $version])->assertOk();

    $this->patch(route('language.update'), ['language' => 'en']);
    $this->get(route('productions.index'), [...$headers, 'X-Inertia-Version' => $version])->assertStatus(409);
});

test('mistakes are told in the language of the reader', function () {
    $user = User::factory()->create(['can_create_productions' => true, 'language' => 'en']);

    $this->actingAs($user)->post(route('productions.store'), ['name' => ''])->assertSessionHasErrors(['name' => 'The name is required.']);
});

test('a production is in the language of the script', function () {
    $user = User::factory()->create(['can_create_productions' => true]);
    $this->actingAs($user)->post(route('productions.store'), ['name' => 'Ours', 'language' => 'en']);
    $this->actingAs($user)->post(route('productions.store'), ['name' => 'Onze']);

    expect(Production::query()->pluck('language', 'name')->all())->toEqual(['Ours' => Language::English, 'Onze' => Language::Dutch]);
});

test('the direction chooses the language of the script, a player does not', function () {
    $production = Production::factory()->create();
    $member = fn (MemberRole $role) => ProductionMember::factory()->for($production)->role($role)->create()->user;

    $this->actingAs($member(MemberRole::Actor))->patch(route('productions.language.update', $production), ['language' => 'en'])->assertForbidden();
    $this->actingAs($member(MemberRole::Director))->patch(route('productions.language.update', $production), ['language' => 'en'])->assertRedirect();
    expect($production->fresh()->language)->toBe(Language::English);

    // The reader reads Dutch, and the paper is for everybody.
    $this->get(route('productions.print.show', [$production, 'full']))->assertOk()->assertSee('<html lang="en"', false);
    $this->get(route('productions.show', $production))->assertSee('<html lang="nl"', false);
});

test('the voice of the server only reads a language that it speaks', function () {
    config(['voices.url' => 'http://voices.test']);

    expect(TtsGenerator::speaks(Production::factory()->create()))->toBeTrue()
        ->and(TtsGenerator::speaks(Production::factory()->create(['language' => 'en'])))->toBeFalse();
});

test('mail is in the language of who gets it', function () {
    Notification::fake();
    $production = Production::factory()->create(['language' => 'en']);
    $director = ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user;
    $this->actingAs($director)->post(route('productions.members.store', $production), ['display_name' => 'Kim', 'email' => 'kim@example.com', 'roles' => ['actor']])->assertSessionHasNoErrors();
    Notification::assertSentOnDemand(ProductionInvitation::class, fn (ProductionInvitation $invitation) => $invitation->locale === 'en');

    expect(User::factory()->create(['language' => 'en'])->preferredLocale())->toBe('en');
});

test('a mail that is sent later is still in the language of the user', function () {
    $user = User::factory()->create(['language' => 'en']);
    $user->notify(new LoginLink('token'));
    $mail = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();

    expect($mail->getSubject())->toStartWith('Log in to')
        ->and($mail->getHtmlBody())->toContain('Kind regards')
        ->and(app()->getLocale())->toBe('nl');
});

test('dates are written as in the language', function (Language $language, string $short, string $long, string $day) {
    expect($language->write(fn () => [EventText::shortDay('2027-03-01'), EventText::day('2027-03-01'), EventText::dayOnly('2027-03-01')]))->toBe([$short, $long, $day]);
})->with([
    [Language::Dutch, 'ma 1 mrt', 'maandag 1 maart', '1 maart'],
    [Language::English, 'Mon 1 Mar', 'Monday 1 March', '1 March'],
    [Language::German, 'Mo 1. Mär', 'Montag, 1. März', '1. März'],
    [Language::French, 'lun 1 mars', 'lundi 1er mars', '1er mars'],
    [Language::Spanish, 'lun 1 mar', 'lunes 1 de marzo', '1 de marzo'],
    [Language::Italian, 'lun 1 mar', 'lunedì 1 marzo', '1 marzo'],
]);

test('a German noun keeps its capital halfway a sentence', function () {
    expect(Language::inText('Hele stuk'))->toBe('hele stuk')
        ->and(Language::German->write(fn () => Language::inText('Ganzes Stück')))->toBe('Ganzes Stück');
});

test('the message for the group is in the language of the production', function () {
    $production = Production::factory()->create(['language' => 'en']);
    $event = $production->events()->create(['kind' => EventKind::RunThrough, 'status' => EventStatus::Published, 'date' => '2026-11-10', 'start_time' => '19:30', 'end_time' => '22:00']);

    expect(ScheduleMessage::event($event))->toStartWith('Run-through Tuesday 10 November');
});

test('what was kept in one language is known in the other', function () {
    expect(Language::isText('Einde scène', 'messages.cue_moment.end'))->toBeTrue()
        ->and(Language::isText(' end of scene ', 'messages.cue_moment.end'))->toBeTrue()
        ->and(Language::isText('Halverwege', 'messages.cue_moment.end'))->toBeFalse();
});

test('a page that does not exist says so in the language of the reader', function (string $address) {
    $german = User::factory()->create(['language' => Language::German]);

    $this->actingAs($german)->get($address)->assertNotFound()->assertSee('lang="de"', false)->assertSee(Language::German->write(fn () => __('Not Found')));
})->with(['/nergens', '/productions/bestaat-niet']);

test('a page that does not exist is for a guest in the language of the browser', function () {
    $this->get('/nergens', ['Accept-Language' => 'it'])->assertNotFound()->assertSee('lang="it"', false);
});
