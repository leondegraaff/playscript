<?php

use App\Models\ProductionMember;
use App\Support\CallSheet;
use Tests\Support\Evening;
use Tests\Support\November;

beforeEach(fn () => $this->travelTo('2026-11-08 12:00'));

/** The words on the page, in order. */
function sheetText(string $html): string
{
    return trim((string) preg_replace('/\s+/', ' ', html_entity_decode((string) preg_replace(['#<head>.*?</head>#s', '#<nav.*?</nav>#s', '#<[^>]+>#'], ' ', $html))));
}

test('the call sheet of a rehearsal', function () {
    $november = new November;
    $event = $november->save(['location' => 'Repetitielokaal', 'address' => 'Schoolstraat 2', 'contact_name' => 'Marit', 'contact_phone' => '06 11111111', 'message' => 'Neem je tekst mee.']);
    $event->attendees()->where('production_member_id', $november->players['Mare']->id)->update(['response' => 'cancelled', 'cancel_reason' => 'Griep']);

    $response = $this->get(route('productions.planning.events.call-sheet', [$november->production, $event]))->assertOk();
    $text = sheetText($response->getContent());

    expect($text)
        ->toContain('Dinsdag 10 november', 'Concept', 'Afgedrukt 8 november', '19:30 tot 21:30', 'Repetitielokaal Schoolstraat 2', 'Marit 06 11111111')
        ->toContain('19:30 Scène 4 Scène 4 Selma, Greet, Koos, Maurits 20:15 Scène 1 Scène 1 Selma, Greet, Koos, Maurits, Pien, Joris Zelfde decor')
        ->toContain('Selma Rol van Selma 19:30 4 en 1', 'Pien Rol van Pien 20:15 1')
        ->toContain('Neem je tekst mee.', 'Pagina 1 van 1')
        // Who cancelled is only not on it.
        ->not->toContain('Mare')->not->toContain('Griep')
        ->and($response->getContent())->toContain('<strong>20:15</strong>')->not->toContain('<strong>19:30</strong>');
});

test('it says which generations are free', function () {
    $november = new November;
    [$a] = array_map(fn (string $letter) => $november->production->generations()->create(['letter' => $letter, 'label' => $letter, 'position' => ord($letter)]), ['A', 'B', 'C']);
    $november->scenes['1']->generations()->attach($a);
    $november->scenes['4']->generations()->attach($a);
    $url = fn ($event) => route('productions.planning.events.call-sheet', [$november->production, $event]);

    expect(sheetText($this->actingAs($november->director->user)->get($url($november->save()))->getContent()))
        ->toContain('Generatie A Dinsdag 10 november', 'Generatie B en C zijn vrij.')
        // Scene 6 is of nobody in particular, so everyone may be needed.
        ->and(sheetText($this->get($url($november->save(['scenes' => [$november->row('6', '19:30')]])))->getContent()))->not->toContain('vrij');
});

test('the call sheet of a performance puts 46 people on two pages, with every group whole', function () {
    $evening = new Evening;
    $evening->production->events()->create(['kind' => 'performance', 'date' => '2026-12-23', 'start_time' => '19:30', 'end_time' => '21:30', 'status' => 'published']);
    $sheet = (new CallSheet($evening->production, $evening->event))->toArray();
    $pages = array_map(fn (array $page) => array_merge(...$page['columns']), $sheet['pages']);
    $all = array_merge(...$pages);

    expect($pages)->toHaveCount(2)
        ->and(array_sum(array_map(fn (array $section) => count($section['people']), $all)))->toBe(46)
        ->and(array_column($all, 'name'))->toEqualCanonicalizing([
            'Techniek en decor', 'Spelers generatie A', 'Bijrollen', 'Grime en kleding', 'Band',
            'Spelers generatie B', 'Spelers generatie C', 'Spelers generatie D',
        ])
        ->and($sheet['pages'][0]['next'])->toBe('Band, generatie B, C en D: pagina 2')
        ->and($sheet['count'])->toBe('Voorstelling 1 van 2')
        ->and(array_map(fn (array $row) => implode('|', $row), $sheet['program']))->toBe([
            '18:00|Techniek en decor|Opbouw',
            '18:15|Generatie A en bijrollen|Eerst grime',
            '18:15|Grime en kleding|',
            '18:30|Band|Soundcheck',
            '18:45|Generatie B, C en D|Omkleden, daarna grime',
            '19:00|Zaal open|Niemand meer over het toneel',
            '19:30|Aanvang|',
            '20:25|Pauze|20 minuten',
            '21:30|Einde|Kostuums terughangen',
        ]);

    $text = sheetText($this->actingAs($evening->director->user)->get(route('productions.planning.events.call-sheet', [$evening->production, $evening->event]))->assertOk()->getContent());
    expect($text)->toContain('Zaal open om 19:00', 'De grote zaal Dorpsstraat 1', 'Speler A1 · Marilou', 'tech 1 · techniek', 'band 1 band 2', 'Pagina 2 van 2');
});

test('another time than the group stands behind the name', function () {
    $evening = new Evening;
    $evening->event->attendees()->where('production_member_id', $evening->members['Speler A2']->id)->update(['call_time' => '19:00']);

    expect(sheetText($this->actingAs($evening->director->user)->get(route('productions.planning.events.call-sheet', [$evening->production, $evening->event]))->getContent()))
        ->toContain('Spelers generatie A · 18:15 Speler A1 · Marilou Speler A2 · Nadine 19:00');
});

test('who may see the event may print it', function () {
    $evening = new Evening;
    $draft = $evening->production->events()->create(['kind' => 'performance', 'date' => '2026-12-23', 'start_time' => '19:30', 'end_time' => '21:30']);
    $build = $evening->production->events()->create(['kind' => 'build_day', 'date' => '2026-12-12', 'start_time' => '10:00', 'end_time' => '16:00', 'status' => 'published']);
    $url = fn ($event) => route('productions.planning.events.call-sheet', [$evening->production, $event]);

    $this->actingAs($evening->director->user)->get($url($draft))->assertOk();
    $this->get($url($build))->assertNotFound();

    $this->actingAs($evening->members['Speler A1']->user)->get($url($evening->event))->assertOk();
    foreach (['', '/pdf'] as $end) {
        $this->get($url($draft).$end)->assertNotFound();
    }

    // Called for nothing here.
    $this->actingAs(ProductionMember::factory()->for($evening->production)->create()->user)->get($url($evening->event))->assertNotFound();
});
