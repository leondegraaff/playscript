<?php

namespace Tests\Support;

use App\Enums\Department;
use App\Enums\GroupType;
use App\Enums\MemberRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\GroupResolver;

/**
 * The first performance of the design: 46 people in seven groups.
 */
class Evening
{
    public Production $production;

    public ProductionMember $director;

    public Event $event;

    /** @var array<string, ProductionMember> */
    public array $members = [];

    public function __construct()
    {
        $this->production = Production::factory()->create(['name' => 'Winterspel']);
        $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create(['display_name' => 'Regie']);
        $roles = array_map(fn (string $name) => Character::factory()->for($this->production)->create(['name' => $name]), ['Marilou', 'Nadine', 'Jolien', 'Percy', 'Cassander', 'Aleid', 'Vader']);
        $groups = [];

        foreach (['A', 'B', 'C', 'D'] as $index => $letter) {
            $generation = $this->production->generations()->create(['letter' => $letter, 'label' => "Tijd {$letter}", 'position' => $index]);
            $groups[] = ['group_type' => 'generation', 'group_id' => (string) $generation->id, 'call_time' => $letter === 'A' ? '18:15' : '18:45', 'note' => $letter === 'A' ? 'Eerst grime' : 'Omkleden, daarna grime'];

            foreach (range(1, 5) as $number) {
                Casting::query()->create(['character_id' => $roles[$number - 1]->id, 'generation_id' => $generation->id, 'production_member_id' => $this->member("Speler {$letter}{$number}")->id]);
            }
        }

        foreach (range(1, 6) as $number) {
            Casting::query()->create(['character_id' => $roles[4 + $number % 2 + 1]->id, 'production_member_id' => $this->member("Bijrol {$number}")->id]);
        }

        $groups[] = ['group_type' => 'supporting_cast', 'group_id' => null, 'call_time' => '18:15', 'note' => 'Eerst grime'];

        foreach (['tech' => [4, '18:00', 'Opbouw'], 'set' => [5, '18:00', 'Opbouw'], 'wardrobe' => [4, '18:15', null], 'band' => [7, '18:30', 'Soundcheck']] as $department => [$count, $time, $note]) {
            foreach (range(1, $count) as $number) {
                $this->member("{$department} {$number}", Department::from($department));
            }

            $groups[] = ['group_type' => 'department', 'group_id' => $department, 'call_time' => $time, 'note' => $note];
        }

        $this->event = $this->production->events()->create([
            'kind' => 'performance', 'date' => '2026-12-22', 'start_time' => '19:30', 'end_time' => '21:30', 'status' => 'published',
            'location' => 'De grote zaal', 'address' => 'Dorpsstraat 1', 'contact_name' => 'Regie', 'contact_phone' => '06 00000000',
        ]);
        $this->event->groups()->createMany($groups);
        $this->event->moments()->createMany([
            ['time' => '19:00', 'title' => 'Zaal open', 'note' => 'Niemand meer over het toneel'],
            ['time' => '20:25', 'title' => 'Pauze', 'note' => '20 minuten'],
            ['time' => '21:30', 'title' => 'Einde', 'note' => 'Kostuums terughangen'],
        ]);

        foreach ($groups as $group) {
            foreach ((new GroupResolver($this->production))->members(GroupType::from($group['group_type']), $group['group_id']) as $member) {
                $this->event->attendees()->create(['production_member_id' => $member->id, 'call_time' => $group['call_time'], 'source' => 'group']);
            }
        }
    }

    private function member(string $name, ?Department $department = null): ProductionMember
    {
        $factory = ProductionMember::factory()->for($this->production);

        return $this->members[$name] = ($department === null ? $factory : $factory->role(MemberRole::Department, $department))->create(['display_name' => $name]);
    }
}
