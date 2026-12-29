<?php

use App\Enums\MemberRole;
use App\Models\ProductionMember;

test('cancellations are only offered to who handles them', function () {
    $types = ['schedule_published', 'schedule_changed', 'reminder', 'script_updated', 'comment_reply'];

    $this->actingAs(ProductionMember::factory()->create()->user)->get(route('notifications.edit'))
        ->assertInertia(fn ($page) => $page->component('settings/notifications')->where('preferences', fn ($rows) => $rows->pluck('type')->all() === [...$types, 'work_assigned', 'work_due', 'admitted', 'casting_changed', 'cleanup_shared']));
    $this->actingAs(ProductionMember::factory()->role(MemberRole::Director)->create()->user)->get(route('notifications.edit'))
        ->assertInertia(fn ($page) => $page->where('preferences', fn ($rows) => $rows->pluck('type')->all() === [...$types, 'cancellation', 'work_assigned', 'work_due', 'admitted', 'casting_changed', 'cleanup_shared']));
});

test('an unknown kind or channel is refused', function () {
    $this->actingAs(ProductionMember::factory()->create()->user)
        ->put(route('notifications.update'), ['type' => 'spam', 'channel' => 'fax', 'enabled' => true])
        ->assertSessionHasErrors(['type', 'channel']);
});
