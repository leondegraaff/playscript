<?php

use App\Enums\Department;
use App\Enums\GroupType;
use App\Enums\MemberRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\GroupResolver;

beforeEach(function () {
    $this->production = Production::factory()->create();
    [$this->a, $this->b] = [
        $this->production->generations()->create(['letter' => 'A', 'position' => 1]),
        $this->production->generations()->create(['letter' => 'B', 'position' => 2]),
    ];

    $member = fn (string $name) => ProductionMember::factory()->for($this->production);
    $cast = function (string $name, array $generations) use ($member): void {
        $player = $member($name)->create(['display_name' => $name]);

        foreach ($generations as $generation) {
            Casting::query()->create([
                'character_id' => Character::factory()->for($this->production)->create()->id,
                'generation_id' => $generation?->id,
                'production_member_id' => $player->id,
            ]);
        }
    };

    $cast('Selma', [$this->a]);
    $cast('Pien', [$this->a, $this->a]);
    $cast('Noor', [$this->b]);
    $cast('Ruth', [null]);
    $cast('Maurits', [$this->a, null]);
    $cast('Nog geen rol', []);
    $member('Regie')->role(MemberRole::Director)->create(['display_name' => 'Regie']);

    foreach (Department::cases() as $department) {
        $member($department->value)->role(MemberRole::Department, $department)->create(['display_name' => $department->value]);
    }

    ProductionMember::factory()->role(MemberRole::Department, Department::Band)->create();

    $this->names = fn (GroupType $type, ?string $id = null) => (new GroupResolver($this->production))
        ->members($type, $id)->pluck('display_name')->sort()->values()->all();
});

test('a generation holds exactly the players cast in it', function () {
    expect(($this->names)(GroupType::Generation, (string) $this->a->id))->toBe(['Maurits', 'Pien', 'Selma'])
        ->and(($this->names)(GroupType::Generation, (string) $this->b->id))->toBe(['Noor']);
});

test('the cast is everyone with a role', function () {
    expect(($this->names)(GroupType::Cast))->toBe(['Maurits', 'Noor', 'Pien', 'Ruth', 'Selma']);
});

test('the supporting cast plays a role without a generation', function () {
    expect(($this->names)(GroupType::SupportingCast))->toBe(['Maurits', 'Ruth']);
});

test('a department holds its own members of this production', function (Department $department) {
    expect(($this->names)(GroupType::Department, $department->value))->toBe([$department->value]);
})->with(Department::cases());

test('everyone is the whole production and no one else', function () {
    expect(($this->names)(GroupType::Everyone))->toHaveCount(12);
});

test('a group that needs an id is empty without one', function (GroupType $type) {
    expect(($this->names)($type))->toBe([]);
})->with([GroupType::Generation, GroupType::Department]);
