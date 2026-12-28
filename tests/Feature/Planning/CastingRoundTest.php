<?php

use App\Enums\MemberRole;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;

test('someone who plays, also without a part, answers a round that counts for the casting', function () {
    $production = Production::factory()->create();
    $kantine = $production->customRoles()->create(['name' => 'Kantine']);
    [$player, $helper, $writer, $cast] = ProductionMember::factory()->count(4)->for($production)->create();
    $player->setRoles([MemberRole::Actor]);
    $helper->setRoles([], [], [], [$kantine->id]);
    $writer->setRoles([MemberRole::Writer]);
    $cast->setRoles([MemberRole::Writer]);
    Character::factory()->for($production)->create()->castings()->create(['production_member_id' => $cast->id]);

    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user)
        ->post(route('productions.planning.rounds.store', $production), ['title' => 'Voor de rollen', 'deadline' => '2027-01-20', 'groups' => ['players'], 'is_for_casting' => '1'])
        ->assertSessionHasNoErrors();
    $round = $production->availabilityRounds()->sole();
    $date = $round->dates()->create(['date' => now()->addWeek()->toDateString(), 'start_time' => '19:30', 'end_time' => '22:00']);

    $this->get(route('productions.planning.availability', $production))->assertInertia(fn ($page) => $page
        ->where('round.is_for_casting', true)
        ->where('members', fn ($members) => collect($members)->pluck('id')->sort()->values()->all() === [$player->id, $cast->id]));

    $this->actingAs($player->user)->get(route('productions.planning.my-availability', $production))
        ->assertInertia(fn ($page) => $page->where('rounds.0.is_for_casting', true)->has('rounds.0.dates', 1));
    $this->put(route('productions.planning.answer', [$production, $date]), ['status' => 'maybe'])->assertSessionHasNoErrors();
    $this->post(route('productions.planning.confirm', [$production, $round]))->assertSessionHasNoErrors();
    $this->actingAs($writer->user)->post(route('productions.planning.confirm', [$production, $round]))->assertForbidden();
});

test('a round does not count for the casting unless asked', function () {
    $production = Production::factory()->create();
    $kantine = $production->customRoles()->create(['name' => 'Kantine']);

    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user)
        ->post(route('productions.planning.rounds.store', $production), ['title' => 'Bar', 'deadline' => '2027-01-20', 'groups' => ["custom_role:{$kantine->id}"]])
        ->assertSessionHasNoErrors();

    expect($production->availabilityRounds()->sole()->is_for_casting)->toBeFalse();
});
