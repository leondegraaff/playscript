<?php

namespace Tests\Support;

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\CandidateDate;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\RunningOrder;
use Illuminate\Support\Str;

/**
 * The evening of the specification: Tuesday 10 November. Scenes 1 and 4 are
 * both in the record shop and share four players, Joris comes at eight and
 * Jurre cannot come.
 */
class November
{
    private const CAST = [
        '1' => ['Selma', 'Greet', 'Koos', 'Maurits', 'Pien', 'Joris', 'Mare'],
        '3' => ['Selma', 'Jurre'],
        '4' => ['Selma', 'Greet', 'Koos', 'Maurits'],
        '6' => ['Selma', 'Greet', 'Freya'],
    ];

    public Production $production;

    public ProductionMember $director;

    public ProductionMember $band;

    public CandidateDate $date;

    /** @var array<string, ProductionMember> */
    public array $players = [];

    /** @var array<string, Scene> by number */
    public array $scenes = [];

    public function __construct()
    {
        $this->production = Production::factory()->create();
        $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
        $this->band = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Band)->create(['display_name' => 'Daan']);
        $characters = [];

        foreach (array_unique(array_merge(...array_values(self::CAST))) as $name) {
            $this->players[$name] = ProductionMember::factory()->for($this->production)->create(['display_name' => $name]);
            $characters[$name] = Character::factory()->for($this->production)->create(['name' => "Rol van {$name}"]);
            Casting::query()->create(['character_id' => $characters[$name]->id, 'production_member_id' => $this->players[$name]->id]);
        }

        foreach (self::CAST as $number => $names) {
            $scene = $this->production->scenes()->create([
                'number' => (string) $number,
                'title' => "Scène {$number}",
                'setting' => in_array((string) $number, ['1', '4'], true) ? 'De platenzaak' : "Plek {$number}",
                'status' => 'written',
            ]);
            RunningOrder::insert($this->production, $scene, null);

            foreach ($names as $index => $name) {
                $scene->blocks()->create([
                    'uid' => (string) Str::uuid(), 'type' => 'dialogue', 'character_id' => $characters[$name]->id, 'speaker' => $characters[$name]->name,
                    'content' => [['type' => 'text', 'text' => 'Dag.']], 'plain_text' => 'Dag.', 'position' => $index, 'version' => 1,
                ]);
            }

            $this->scenes[(string) $number] = $scene;
        }

        RunningOrder::insert($this->production, $this->production->musicItems()->create(['title' => 'Slotlied']), null);

        $round = $this->production->availabilityRounds()->create(['title' => 'Repetities', 'deadline' => '2026-10-30']);
        $round->setGroups(['everyone']);
        $this->date = $round->dates()->create(['date' => '2026-11-10', 'start_time' => '19:30', 'end_time' => '21:30', 'kind' => 'rehearsal']);
        $this->date->availabilities()->create(['production_member_id' => $this->players['Joris']->id, 'status' => 'partial', 'from_time' => '20:00']);
        $this->date->availabilities()->create(['production_member_id' => $this->players['Jurre']->id, 'status' => 'no']);

        foreach ($this->production->members as $member) {
            if ($member->display_name !== 'Freya') {
                $round->confirmations()->create(['production_member_id' => $member->id, 'confirmed_at' => now()]);
            }
        }
    }

    /**
     * Scene 4 first, then scene 1.
     *
     * @param  array<string, mixed>  $with
     * @return array<string, mixed>
     */
    public function rehearsal(array $with = []): array
    {
        return [
            'kind' => 'rehearsal', 'date' => '2026-11-10', 'start_time' => '19:30', 'end_time' => '21:30',
            'scenes' => [$this->row('4', '19:30'), $this->row('1', '20:15')],
            'groups' => [],
            ...$with,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function row(string $scene, string $time): array
    {
        return ['scene_id' => $this->scenes[$scene]->id, 'scene_part_id' => null, 'generation_id' => null, 'start_time' => $time];
    }

    /**
     * @param  array<string, mixed>  $with
     */
    public function save(array $with = []): Event
    {
        test()->actingAs($this->director->user)
            ->post(route('productions.planning.events.store', $this->production), $this->rehearsal($with))
            ->assertSessionHasNoErrors();

        return Event::query()->latest('id')->firstOrFail();
    }
}
