<?php

namespace Database\Seeders;

use App\Actions\AddTasks;
use App\Actions\SaveCharacter;
use App\Actions\SaveEvent;
use App\Actions\TakeFromInventory;
use App\Enums\AnnotationType;
use App\Enums\CharacterKind;
use App\Enums\CleanupAudience;
use App\Enums\DossierPart;
use App\Enums\EventKind;
use App\Enums\GroupType;
use App\Enums\ItemKind;
use App\Enums\MemberRole;
use App\Enums\PropStatus;
use App\Enums\RelationKind;
use App\Enums\SceneStatus;
use App\Models\Application;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Event;
use App\Models\Inventory;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\User;
use App\Support\AnnotationIndex;
use App\Support\BlockContent;
use App\Support\CleanupList;
use App\Support\Group;
use App\Support\IdeaBoard;
use App\Support\InventoryTransport;
use App\Support\Job;
use App\Support\LocalClock;
use App\Support\PartContent;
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

    /** Where the inventory is kept, with the spots there. */
    private const PLACES = [
        [['name' => 'Schuur bij de molen', 'address' => 'Molenpad 3', 'note' => 'Een aanhanger kan tot aan de deur.', 'contact_name' => 'Wietske', 'contact_phone' => '06 00 00 00 01', 'contact_note' => 'na 18.00 uur'], ['Links achterin', 'Stelling 1', 'Stelling 2']],
        [['name' => 'Zolder buurthuis'], ['Rek kleding', 'Kist 1', 'Kist 2']],
    ];

    /** Name, kind, spot and the rest. */
    private const ITEMS = [
        ['Houten stoel', ItemKind::Set, 'Links achterin', ['quantity' => 12, 'width_mm' => 420, 'height_mm' => 880, 'depth_mm' => 450, 'keywords' => 'keuken, bruin']],
        ['Deur met kozijn', ItemKind::Set, 'Links achterin', ['width_mm' => 950, 'height_mm' => 2100, 'depth_mm' => 300, 'transport' => 'Met twee mensen tillen', 'keywords' => 'wand, groen']],
        ['Olielamp, koper', ItemKind::Prop, 'Stelling 1', ['width_mm' => 140, 'height_mm' => 320, 'depth_mm' => 140, 'keywords' => 'licht, oud']],
        ['Leren koffer', ItemKind::Prop, 'Stelling 1', ['width_mm' => 620, 'height_mm' => 425, 'depth_mm' => 200, 'keywords' => 'reis, bruin', 'broken_quantity' => 1, 'state_note' => 'Slot klemt']],
        ['Draaischijftelefoon', ItemKind::Prop, 'Stelling 2', ['quantity' => 2, 'keywords' => 'zwart, jaren 50']],
        ['Schijnwerper', ItemKind::Equipment, 'Stelling 2', ['quantity' => 6, 'keywords' => 'lamp', 'broken_quantity' => 1, 'state_note' => 'Geeft geen licht']],
        ['Zeemansjas', ItemKind::Clothing, 'Rek kleding', ['size' => '52', 'keywords' => 'blauw, wol']],
        ['Avondjurk', ItemKind::Clothing, 'Rek kleding', ['size' => '40', 'keywords' => 'rood, lang', 'lender_name' => 'Toneelgroep De Brug', 'lender_phone' => '06 00 00 00 02', 'return_by' => '2026-12-01']],
        ['Servies', ItemKind::Prop, 'Kist 1', ['quantity' => 24, 'keywords' => 'borden, kopjes, keuken']],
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

    /** Per scene: the core, the minutes it may take and who is in it. */
    private const PLAN = [
        'De lamp gaat uit' => ['Maria merkt dat Antoon iets verzwijgt.', 6, ['Maria', 'Antoon', 'Burgemeester']],
        'Drie brieven' => ['De brieven die nooit verstuurd zijn, komen toch aan.', 8, ['Maria', 'Antoon', 'Postbode']],
        'De boot die niet kwam' => ['Het dorp geeft Antoon de schuld en Maria spreekt het niet tegen.', 7, ['Maria', 'Antoon', 'Kapitein', 'Vissersvrouw']],
        'Weer licht' => [null, null, []],
        'De laatste wacht' => ['Antoon draagt de sleutel over en blijft toch zitten.', null, ['Antoon', 'Vuurtoreninspecteur']],
    ];

    /** Which part, whether the players know it, and what it says. */
    private const DOSSIERS = [
        'Maria' => [
            [DossierPart::Intro, true, ['text' => 'Vrouw van de vuurtorenwachter, houdt het licht en het huis draaiend.', 'facts' => [
                ['name' => 'Leeftijd', 'value' => '68'], ['name' => 'Woont', 'value' => 'In de vuurtoren'],
            ]]],
            [DossierPart::Traits, true, ['traits' => ['Trouw', 'Scherp', 'Praat niet graag over vroeger'], 'text' => null]],
            [DossierPart::Background, true, ['text' => 'Opgegroeid in het dorp, dochter van een zeilmaker. Ze kwam voor een zomer naar de vuurtoren en ging niet meer weg.']],
            [DossierPart::Life, true, ['moments' => [
                ['when' => '17 jaar', 'what' => 'Doet voor het eerst zelf de lamp aan', 'is_secret' => false],
                ['when' => '19 jaar', 'what' => 'Trouwt met Antoon', 'is_secret' => false],
                ['when' => '24 jaar', 'what' => 'Schrijft drie brieven en verstopt ze achter een plank', 'is_secret' => true],
                ['when' => 'Nu', 'what' => 'De lamp gaat voorgoed uit', 'is_secret' => false],
            ]]],
            [DossierPart::Drive, true, ['wants' => 'Dat het licht blijft branden', 'stops' => 'Antoon wil weg', 'fears' => 'Dat de brieven gevonden worden']],
            [DossierPart::Arc, false, ['start' => 'Zwijgt om de vrede te bewaren', 'end' => 'Leest de brieven zelf voor']],
            [DossierPart::Voice, true, ['quote' => 'Een lamp kan niet moe zijn.', 'text' => 'Korte zinnen. Staat altijd met een hand op iets van hout.']],
            [DossierPart::Secret, false, ['text' => 'De derde brief was voor de postbode.']],
        ],
        'Antoon' => [
            [DossierPart::Intro, true, ['text' => 'Laatste wachter van de vuurtoren, en moe van het wachten.', 'facts' => [['name' => 'Leeftijd', 'value' => '71']]]],
            [DossierPart::Traits, true, ['traits' => ['Koppig', 'Zacht voor dieren'], 'text' => null]],
            [DossierPart::Secret, false, ['text' => 'Hij wist al jaren van de brieven.']],
        ],
    ];

    /** Between whom, what it is, what it is at the end, and whether the players know it. */
    private const RELATIONS = [
        ['Maria', 'Antoon', RelationKind::Love, 'Getrouwd', RelationKind::Conflict, 'Praten niet meer', true],
        ['Maria', 'Postbode', RelationKind::Friendship, 'Drinken samen koffie', null, null, true],
        ['Maria', 'Postbode', RelationKind::Love, 'Oude liefde', null, null, false],
        ['Antoon', 'Burgemeester', RelationKind::Work, 'De gemeente betaalt de lamp', RelationKind::Conflict, 'De lamp moet uit', true],
    ];

    private const STACKS = ['Personages', 'Grappen', 'Einde'];

    /** The stack and the words, from the oldest. */
    private const IDEAS = [
        ['Nieuw', 'Er wacht een heel dorp op één boot, en niemand zegt hardop waarom.'],
        ['Personages', 'Een inspecteur die bang is voor hoogtes en dus nooit boven komt.'],
        ['Personages', 'De koster weet alles, maar niemand vraagt het hem.'],
        ['Grappen', "\"Is het licht aan?\"\n\"Dat hoor je toch.\""],
        ['Grappen', 'De krantenjongen brengt steeds de krant van gisteren.'],
        ['Einde', 'Het licht gaat uit en de zaal hoort alleen nog de zee.'],
        ['Niet nu', 'Een walvis op het strand.'],
        ['Nieuw', 'Wat als de brieven van iemand anders zijn?'],
        ['Nieuw', 'Mist, zo dik dat twee mensen langs elkaar lopen.'],
    ];

    /** In days from the first performance. */
    private const PERIODS = [
        'Voorbereiden' => [-140, -61],
        'Regelen' => [-60, -8],
        'Voorstellingen' => [-7, 7],
        'Na afloop' => [8, 30],
    ];

    /** Title, group, period, deadline in days, how to do it, and who did it last time with what they wrote. */
    private const TASKS = [
        ['Leesavond prikken', 'Randzaken', 'Voorbereiden', null, null, 'Hanna', null],
        ['Zaal vastleggen', 'Randzaken', 'Regelen', -50, 'Vraag ook meteen de avond van de generale aan.', 'Joris', 'De sleutel ligt bij de beheerder.'],
        ['Programmaboekje maken', 'Kaartverkoop en communicatie', 'Regelen', -21, 'Tekst rond, dan foto\'s, dan pas naar de drukker.', 'Merel', 'Honderd stuks was te weinig.'],
        ['Bericht voor het buurtblad', 'Kaartverkoop en communicatie', 'Regelen', -28, null, null, null],
        ['Barploeg voor beide avonden', 'Randzaken', 'Regelen', null, 'Vier mensen per avond.', 'Olga', null],
        ['Bloemen voor de laatste avond', 'Randzaken', 'Voorstellingen', null, null, 'Roos', null],
        ['Geleende spullen terugbrengen', 'Randzaken', 'Na afloop', null, 'Bel eerst of er iemand is.', 'Pim', null],
    ];

    /** Title, who, where to, what else, and the names. */
    private const CLEANUP = [
        ['Eigen spullen uit de kleedkamer', CleanupAudience::Everyone, 'Mee naar huis', 'Laat niets staan', []],
        ['Podiumdelen', CleanupAudience::Everyone, 'Berging, achterin', 'Netjes opstapelen', []],
        ['Lichtkamer uit elkaar halen', CleanupAudience::Members, 'Hout in de schuur', null, ['Oscar', 'Teun', 'Ravi']],
        ['Doeken en vloerkleed', CleanupAudience::Members, 'Zolder', 'Opvouwen, kleed oprollen', ['Speler', 'Wende']],
        ['Kleding', CleanupAudience::Members, 'Kledingzolder', 'Geleend apart hangen', ['Elin']],
        ['Licht en kabels', CleanupAudience::Members, 'Techniekkast', 'Lampen eerst laten afkoelen', ['Techniek', 'Bram']],
        ['Zaal stofzuigen', CleanupAudience::Members, null, 'Pas als het podium weg is', []],
        ['Lampen uit en afsluiten', CleanupAudience::Last, null, null, []],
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
            [null, 'De boot die niet kwam', 'De kade, dezelfde nacht', SceneStatus::Planned, ['A'], []],
            ['3', 'Weer licht', '1962 en 1998', SceneStatus::Sketch, ['A', 'B'], []],
            [null, 'De laatste wacht', 'De lichtkamer, bij zonsopgang', SceneStatus::Planned, ['B'], []],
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

            if ($number !== null) {
                $this->write($scene, self::TEXT[$number]);
                $this->start($scene, $number);
            }
        }

        $this->plan($production);
        $this->ideas($production);
        $this->dossiers($production);
        $this->people($production);
        $this->work($production);
        $this->inventory($production);
    }

    /**
     * Who asked to take part, when everyone can, and a casting that is still
     * on paper.
     */
    private function people(Production $production): void
    {
        $kantine = $production->customRoles()->create(['name' => 'Kantine']);
        $link = $production->joinLink()->make([
            'until' => LocalClock::now()->addWeeks(4)->toDateString(),
            'options' => array_keys(Job::options($production)),
        ]);
        $link->renew();
        $link->save();

        foreach ([
            ['Nina', ['actor', 'department:wardrobe'], 'large', null],
            ['Omar', ['department:set', 'department:tech'], null, 'Ik heb een bus en een zaagtafel.'],
            ['Petra', ['actor', "custom:{$kantine->id}"], 'small', 'In het voorjaar ben ik drie weken weg.'],
        ] as [$name, $choices, $size, $note]) {
            $application = new Application;
            $application->production()->associate($production);
            $application->user()->associate(User::factory()->create(['name' => $name, 'email' => mb_strtolower($name).'@example.com']));
            $application->ask(['choices' => $choices, 'part_size' => $size, 'note' => $note]);
        }

        $round = $production->availabilityRounds()->create([
            'title' => 'Voor de rolverdeling',
            'deadline' => LocalClock::now()->addWeeks(2)->toDateString(),
            'is_for_casting' => true,
        ]);
        $round->setGroups([(new Group(GroupType::Players))->key()]);
        $dates = collect([4, 5, 6, 7, 8, 9, 10, 11])->map(fn (int $weeks) => $round->dates()->create([
            'date' => LocalClock::now()->addWeeks($weeks)->toDateString(),
            'start_time' => '19:30',
            'end_time' => '22:00',
            'kind' => match (true) {
                $weeks > 9 => EventKind::Performance,
                $weeks === 9 => EventKind::DressRehearsal,
                default => EventKind::Rehearsal,
            },
        ]));

        // By name the dates on which someone may or cannot come. Whoever is
        // not here has not replied.
        foreach ([
            'Joris' => ['no' => [1, 3]],
            'Wende' => ['maybe' => [2], 'no' => [0]],
            'Hidde' => [],
            'Fleur' => ['no' => [0, 1, 4, 6]],
        ] as $name => $answers) {
            $member = $production->members()->where('display_name', $name)->sole();

            foreach ($answers as $status => $positions) {
                foreach ($positions as $position) {
                    $dates[$position]->availabilities()->create(['production_member_id' => $member->id, 'status' => $status]);
                }
            }

            $round->confirmations()->create(['production_member_id' => $member->id, 'confirmed_at' => now()]);
        }

        $production->castingDrafts()->create([
            'character_id' => $production->characters()->where('name', 'Burgemeester')->sole()->id,
            'production_member_id' => $production->members()->where('display_name', 'Joris')->sole()->id,
        ]);
    }

    /**
     * The work of every year, two performances and who cleans up after the last.
     */
    private function work(Production $production): void
    {
        $premiere = LocalClock::now()->addWeeks(10);
        $on = fn (int $days) => $premiere->addDays($days)->toDateString();
        $director = $production->members()->orderBy('id')->firstOrFail();

        app(AddTasks::class)->handle($production, $director, array_values(array_map(fn (array $task) => [
            'title' => $task[0],
            'group' => $task[1],
            'period' => $task[2],
            'due_date' => $task[3] === null ? null : $on($task[3]),
            'instructions' => $task[4],
            'previous_owner' => $task[5],
            'previous_note' => $task[6],
        ], self::TASKS)), array_map(fn (string $name, array $days) => [
            'name' => $name,
            'start_date' => $on($days[0]),
            'end_date' => $on($days[1]),
        ], array_keys(self::PERIODS), self::PERIODS));

        foreach ([10, 11] as $weeks) {
            $last = app(SaveEvent::class)->handle($production, new Event, [
                'event' => [
                    'kind' => EventKind::Performance,
                    'date' => LocalClock::now()->addWeeks($weeks)->toDateString(),
                    'start_time' => '19:30',
                    'end_time' => '22:00',
                ],
                'groups' => [['key' => (new Group(GroupType::Everyone))->key(), 'call_time' => '18:00']],
                'scenes' => [],
                'tasks' => [],
                'moments' => [],
            ], publish: true);
        }

        $members = $production->members()->get()->keyBy('display_name');

        foreach (self::CLEANUP as [$title, $audience, $destination, $extra, $names]) {
            $job = CleanupList::add($last, compact('title', 'audience', 'destination', 'extra'));

            foreach ($names as $name) {
                CleanupList::assign($job, $members[$name], true);
            }
        }

        // Without a message: these people do not exist.
        $last->forceFill(['cleanup_shared_at' => now()])->save();
    }

    /**
     * What the group kept from earlier plays, and what this one takes from it.
     */
    private function inventory(Production $production): void
    {
        $director = $production->members()->orderBy('id')->firstOrFail();
        $inventory = Inventory::query()->create(['name' => 'Zolder en schuur', 'owner_name' => 'Toneelgroep De Vuurtoren', 'owner_phone' => '06 00 00 00 00']);
        $inventory->managers()->attach($director->user_id);
        $production->forceFill(['inventory_id' => $inventory->id])->save();

        foreach (self::PLACES as $position => [$place, $names]) {
            $model = $inventory->places()->create([...$place, 'position' => $position]);

            foreach ($names as $index => $name) {
                $model->spots()->create(['name' => $name, 'position' => $index]);
            }
        }

        $spots = $inventory->spots()->pluck('storage_spots.id', 'storage_spots.name');

        foreach (self::ITEMS as [$name, $kind, $spot, $data]) {
            $inventory->items()->create([...$data, 'name' => $name, 'kind' => $kind, 'storage_spot_id' => $spots[$spot]]);
        }

        $item = fn (string $name) => $inventory->items()->where('name', $name)->sole();
        $take = app(TakeFromInventory::class);
        $item('Servies')->loans()->create(['quantity' => 6, 'borrower_name' => 'Marieke', 'borrower_phone' => '06 00 00 00 03', 'return_by' => LocalClock::now()->addWeeks(2)->toDateString()]);
        $take->handle($production, $item('Olielamp, koper'), 1, $production->props()->where('name', 'Olielamp')->sole());
        $take->handle($production, $item('Houten stoel'), 8);
        InventoryTransport::tickCollected($take->handle($production, $item('Schijnwerper'), 2), $director->user()->firstOrFail(), true);
    }

    /**
     * What the writers have in mind with each scene.
     */
    private function plan(Production $production): void
    {
        // Nobody but the writers knows this one yet.
        app(SaveCharacter::class)->handle($production, new Character, 'Vuurtoreninspecteur', [], CharacterKind::Supporting);

        foreach (self::PLAN as $title => [$summary, $minutes, $names]) {
            $scene = $production->planScenes()->where('title', $title)->sole();
            $scene->update(['summary' => $summary, 'planned_minutes' => $minutes]);
            $scene->plannedCharacters()->sync($production->characters()->whereIn('name', $names)->pluck('id'));
        }
    }

    private function ideas(Production $production): void
    {
        $writer = $production->members()->orderBy('id')->firstOrFail();
        $stacks = [];

        foreach (self::STACKS as $position => $name) {
            $stacks[$name] = $production->ideaStacks()->create(['name' => $name, 'position' => $position]);
        }

        foreach (self::IDEAS as [$stack, $text]) {
            IdeaBoard::add($production, $writer, [
                'text' => $text,
                'idea_stack_id' => isset($stacks[$stack]) ? $stacks[$stack]->id : null,
                'parked_at' => $stack === 'Niet nu' ? now() : null,
            ]);
        }

        $idea = $production->ideas()->where('text', self::IDEAS[0][1])->sole();
        $idea->uses()->create(['usable_type' => 'scene', 'usable_id' => $production->planScenes()->where('title', 'De boot die niet kwam')->sole()->id]);
        $idea->replies()->create(['production_member_id' => $writer->id, 'author' => $writer->display_name, 'body' => 'Dit kan na de brieven.']);
    }

    /**
     * Two that are far along, with parts that the players do not know of.
     */
    private function dossiers(Production $production): void
    {
        $characters = $production->characters()->get()->keyBy('name');

        foreach (self::DOSSIERS as $name => $parts) {
            foreach ($parts as $position => [$kind, $isShared, $content]) {
                $characters[$name]->parts()->create([
                    'production_id' => $production->id,
                    'kind' => $kind,
                    'content' => PartContent::clean($kind, $content),
                    'is_shared' => $isShared,
                    'position' => $position,
                ]);
            }
        }

        foreach (self::RELATIONS as [$one, $two, $kind, $label, $endKind, $endLabel, $isShared]) {
            $pair = [$characters[$one]->id, $characters[$two]->id];
            $production->characterRelations()->create([
                'character_id' => min($pair), 'other_character_id' => max($pair), 'kind' => $kind, 'label' => $label,
                'end_kind' => $endKind, 'end_label' => $endLabel, 'is_shared' => $isShared,
            ]);
        }

        $characters['Maria']->notes()->create([
            'production_member_id' => $production->members()->where('display_name', 'Speler')->sole()->id,
            'body' => 'Ze kijkt pas naar Antoon als hij wegkijkt.',
        ]);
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

        foreach ($scene->blocks()->with('annotations')->get() as $block) {
            foreach ($block->annotations->where('type', AnnotationType::Question) as $question) {
                $scene->comments()->create([
                    'block_uid' => $block->uid,
                    'quote' => $question->text,
                    'quote_start' => mb_strpos($block->plain_text, $question->text) ?: 0,
                    'mark_id' => $question->mark_id,
                    'production_member_id' => $scene->production->members()->orderBy('id')->value('id'),
                    'author' => 'Regie',
                    'body' => 'Maria of Antoon?',
                ]);
            }
        }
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
