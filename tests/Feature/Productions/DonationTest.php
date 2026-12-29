<?php

use App\Models\ProductionMember;

test('the menu leads to the donations and shares the site', function () {
    $member = ProductionMember::factory()->create();

    $this->actingAs($member->user)->get(route('productions.show', $member->production))
        ->assertInertia(fn ($page) => $page->where('donationUrl', 'https://playscript.nl/doneren/')->where('website', 'https://playscript.nl'));
});
