<?php

namespace Database\Seeders;

use App\Actions\SaveCharacter;
use App\Enums\CharacterKind;
use App\Enums\MemberRole;
use App\Enums\PropStatus;
use App\Enums\SceneStatus;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\AnnotationIndex;
use App\Support\BlockContent;
use App\Support\RunningOrder;
use App\Support\SpeakerNames;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * 'Het licht in de vuurtoren', a short play made up for this demo.
 */
class DemoProductionSeeder extends Seeder
{
    /** The small parts, by who plays them. */
    private const VILLAGE = [
        'Anouk' => 'Bakker', 'Bas' => 'Visser', 'Cato' => 'Vissersvrouw', 'Dirk' => 'Kapitein', 'Eva' => 'Lerares', 'Floor' => 'Naaister',
        'Guus' => 'Smid', 'Hanna' => 'Dokter', 'Ivo' => 'Dominee', 'Jip' => 'Krantenjongen', 'Karlijn' => 'Verpleegster', 'Lars' => 'Matroos',
        'Merel' => 'Zangeres', 'Niels' => 'Koster', 'Olga' => 'Herbergier', 'Pim' => 'Loods', 'Roos' => 'Bloemenvrouw', 'Sem' => 'Schippersknecht',
    ];

    /** Kind, text and speaker per scene. The harbour master is still unknown. */
    private const TEXT = [
        '1' => [
            ['direction', 'Winter 1962. De lichtkamer van de vuurtoren. Buiten steekt de storm op.'],
            ['dialogue', 'Antoon, de lamp knippert weer.', 'Maria'],
            ['dialogue', 'Dat doet hij al sinds het eten, Mies. Hij is moe.', 'Toon'],
            ['dialogue', 'Een lamp kan niet moe zijn.', 'Maria'],
            ['direction', 'De lamp gaat uit.'],
            ['dialogue', 'Nu wel.', 'Antoon'],
            ['dialogue', 'Vuurtoren, waar blijft het licht?', 'Havenmeester'],
        ],
        '2' => [
            ['part', '0'],
            ['direction', 'Voorjaar 1998. Maria vindt drie brieven achter een losse plank.'],
            ['dialogue', 'Post voor u. Of eigenlijk: post van u.', 'Postbode'],
            ['dialogue', 'Die heb ik nooit verstuurd.', 'Maria'],
            ['part', '1'],
            ['free', 'Antoon leest mee over haar schouder en zegt niets. Pas bij de derde brief gaat hij zitten.'],
        ],
        '3' => [
            ['free', 'Beide generaties staan samen in de lichtkamer. De jonge Maria doet de lamp aan, de oude Maria kijkt toe.'],
            ['direction', 'Het hele dorp komt de trap op.'],
            ['free', 'Nog uitzoeken: wie heeft het laatste woord?'],
        ],
    ];

    /** Per scene: the words, the kind of mark, what they point at and the name of the cue. */
    private const MARKS = [
        '1' => [
            ['Buiten steekt de storm op.', 'sound', [], 'Storm'],
            ['lamp knippert', 'light', [], 'Knipperen'],
            ['De lamp gaat uit.', 'light', [], 'Donker'],
        ],
        '2' => [
            ['Maria vindt drie brieven', 'entrance', ['Maria'], null],
            ['drie brieven', 'prop', ['Drie brieven'], null],
            ['losse plank', 'set', ['Vloer'], null],
        ],
        '3' => [
            ['doet de lamp aan', 'light', [], 'Lamp aan'],
            ['Het hele dorp', 'entrance', ['Maria', 'Antoon', 'Postbode', ...self::VILLAGE], null],
            ['wie heeft het laatste woord?', 'question', [], null],
        ],
    ];

    /** Per element: the state per scene and who changes it. */
    private const SET = [
        'Lamp' => ['1' => ['Brandt'], '2' => ['Gedoofd'], '3' => ['Brandt', 'Antoon']],
        'Vloer' => ['1' => ['Dicht'], '2' => ['Losse plank', 'Postbode']],
        'Raam' => ['1' => ['Luiken dicht'], '2' => ['Luiken open']],
        'Tafel' => ['1' => ['Gedekt voor twee']],
    ];

    private const TECH = [
        '1' => ['light' => 'Lamp draait, maanlicht', 'music' => 'Wind'],
        '2' => ['light' => 'Daglicht'],
        '3' => ['light' => 'Avondrood', 'music' => 'Storm op komst'],
    ];

    public function run(Production $production, ProductionMember $actor): void
    {
        $generations = collect(['A' => '1962', 'B' => '1998'])
            ->map(fn (string $label, string $letter) => $production->generations()->create([
                'letter' => $letter,
                'label' => $label,
                'position' => $letter === 'A' ? 1 : 2,
            ]));

        $players = collect(['Joris', 'Wende', 'Hidde', 'Fleur', ...array_keys(self::VILLAGE)])
            ->mapWithKeys(fn (string $name) => [$name => ProductionMember::factory()
                ->for($production)
                ->invited()
                ->role(MemberRole::Actor)
                ->create(['display_name' => $name])])
            ->put('Speler', $actor);

        foreach ([
            ['Maria', ['Mies'], CharacterKind::Lead, ['A' => 'Speler', 'B' => 'Wende']],
            ['Antoon', ['Toon'], CharacterKind::Lead, ['A' => 'Hidde', 'B' => 'Joris']],
            ['Postbode', [], CharacterKind::Supporting, ['' => 'Fleur']],
            ['Burgemeester', [], CharacterKind::Supporting, ['' => 'Fleur']],
            ...array_map(fn (string $name, string $role) => [$role, [], CharacterKind::Supporting, ['' => $name]], array_keys(self::VILLAGE), self::VILLAGE),
            ['Iedereen', [], CharacterKind::Group, []],
        ] as [$name, $aliases, $kind, $cast]) {
            $character = app(SaveCharacter::class)->handle($production, new Character, $name, $aliases, $kind);

            foreach ($cast as $letter => $player) {
                Casting::query()->create([
                    'character_id' => $character->id,
                    'generation_id' => $letter === '' ? null : $generations[$letter]->id,
                    'production_member_id' => $players[$player]->id,
                ]);
            }
        }

        $production->props()->create(['name' => 'Drie brieven', 'status' => PropStatus::Ready, 'location' => 'Links achter, op de tafel']);
        $production->props()->create(['name' => 'Olielamp', 'status' => PropStatus::ToFind]);

        foreach (array_keys(self::SET) as $position => $name) {
            $production->setElements()->create(['name' => $name, 'position' => $position]);
        }

        foreach ([
            ['1', 'De lamp gaat uit', '1962, winter', SceneStatus::Written, ['A'], []],
            'Storm op komst',
            ['2', 'Drie brieven', '1998, voorjaar', SceneStatus::Sketch, ['B'], ['Maria leest', 'Antoon zwijgt']],
            ['3', 'Weer licht', '1962 en 1998', SceneStatus::Sketch, ['A', 'B'], []],
        ] as $row) {
            if (is_string($row)) {
                RunningOrder::insert($production, $production->musicItems()->create(['title' => $row]), null);

                continue;
            }

            [$number, $title, $setting, $status, $letters, $parts] = $row;
            $scene = $production->scenes()->create(compact('number', 'title', 'setting', 'status'));
            $scene->generations()->sync($generations->only($letters)->pluck('id'));

            foreach ($parts as $position => $part) {
                $scene->parts()->create(['title' => $part, 'position' => $position]);
            }

            RunningOrder::insert($production, $scene, null);
            $this->write($scene, self::TEXT[$number]);
            $this->start($scene, $number);
        }
    }

    /**
     * @param  list<array{0: string, 1: string, 2?: string}>  $lines
     */
    private function write(Scene $scene, array $lines): void
    {
        $names = SpeakerNames::of($scene->production);
        $parts = $scene->parts()->pluck('id');
        $part = null;

        foreach ($lines as $index => $line) {
            [$type, $text] = $line;

            if ($type === 'part') {
                $part = $parts[(int) $text];

                continue;
            }

            $speaker = $line[2] ?? null;

            $content = $this->mark($text, self::MARKS[(int) $scene->number], $scene->production);

            $scene->blocks()->create([
                'uid' => (string) Str::uuid(),
                'scene_part_id' => $part,
                'type' => $type,
                'speaker' => $speaker,
                'character_id' => $speaker === null ? null : ($names[SpeakerNames::key($speaker)] ?? null)?->id,
                'content' => $content,
                'plain_text' => $text,
                'position' => ($index + 1) * 1000,
                'version' => 1,
            ]);
        }

        $scene->update(['text_version' => 1]);
        AnnotationIndex::rebuild($scene);

        $block = $scene->blocks()->orderBy('position')->firstOrFail();
        $scene->comments()->create([
            'block_uid' => $block->uid,
            'production_member_id' => $scene->production->members()->orderBy('id')->value('id'),
            'author' => 'Regie',
            'body' => 'Klopt dit met het decor?',
        ]);
    }

    private function start(Scene $scene, string $number): void
    {
        foreach ($scene->production->setElements()->get() as $element) {
            $state = self::SET[$element->name][$number] ?? null;

            if ($state !== null) {
                $element->states()->create(['scene_id' => $scene->id, 'state' => $state[0], 'changed_by' => $state[1] ?? null]);
            }
        }

        foreach (self::TECH[$number] as $kind => $name) {
            $scene->techStates()->create(['kind' => $kind, 'name' => $name]);
        }
    }

    /**
     * Cuts the text where a mark starts or ends.
     *
     * @param  list<array{0: string, 1: string, 2: array<int|string, string>, 3: string|null}>  $marks
     * @return list<array<string, mixed>>
     */
    private function mark(string $text, array $marks, Production $production): array
    {
        $ranges = [];
        $cuts = [0, strlen($text)];

        foreach ($marks as [$words, $kind, $names, $note]) {
            $from = strpos($text, $words);

            if ($from === false) {
                continue;
            }

            $list = match ($kind) {
                'entrance' => $production->characters(),
                'prop' => $production->props(),
                'set' => $production->setElements(),
                default => null,
            };
            array_push($cuts, $from, $from + strlen($words));
            $ranges[] = [$from, $from + strlen($words), ['type' => 'annotation', 'attrs' => [
                'id' => (string) Str::uuid(),
                'kind' => $kind,
                'subjects' => $list === null ? [] : $list->whereIn('name', $names)->pluck('id')->all(),
                'direction' => $kind === 'entrance' ? 'on' : null,
                'note' => $note,
            ]]];
        }

        $cuts = array_values(array_unique($cuts));
        sort($cuts);
        $nodes = [];

        for ($index = 1; $index < count($cuts); $index++) {
            [$from, $to] = [$cuts[$index - 1], $cuts[$index]];
            $here = array_values(array_map(
                fn (array $range) => $range[2],
                array_filter($ranges, fn (array $range) => $range[0] <= $from && $range[1] >= $to),
            ));
            $nodes[] = ['type' => 'text', 'text' => substr($text, $from, $to - $from), ...($here === [] ? [] : ['marks' => $here])];
        }

        return BlockContent::clean($nodes);
    }
}
