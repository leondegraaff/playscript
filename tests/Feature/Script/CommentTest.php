<?php

use App\Enums\MemberRole;
use App\Models\Block;
use App\Models\Comment;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->scene = Scene::factory()->for($this->production)->create();
    $this->block = Block::factory()->for($this->scene)->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Govert']);
    $this->actor = ProductionMember::factory()->for($this->production)->create(['display_name' => 'Selma']);
});

function comment(ProductionMember $member, array $data)
{
    return test()->actingAs($member->user)->post(route('productions.comments.store', [test()->production, test()->scene]), $data);
}

test('a comment on words is answered, forwarded and resolved', function () {
    comment($this->writer, ['block_uid' => $this->block->uid, 'quote' => 'beamer', 'quote_start' => 4, 'body' => 'Bestond die al?'])->assertRedirect();
    $thread = Comment::query()->sole();

    comment($this->actor, ['parent_id' => $thread->id, 'body' => 'Een diaprojector wel.'])->assertRedirect();
    $url = route('productions.comments.update', [$this->production, $this->scene, $thread]);
    $this->patch($url, ['department' => 'props'])->assertRedirect();
    $this->patch($url, ['resolved' => true])->assertRedirect();

    $this->get(route('productions.scenes.show', [$this->production, $this->scene]))->assertInertia(fn ($page) => $page
        ->has('comments', 1)
        ->where('comments.0.author', 'Govert')
        ->where('comments.0.quote', 'beamer')
        ->where('comments.0.department', 'props')
        ->where('comments.0.resolved', true)
        ->where('comments.0.replies.0.author', 'Selma')
        ->where('commentsVersion', 4));

    comment($this->writer, ['parent_id' => $thread->id, 'body' => 'Toch niet.']);
    expect($thread->fresh()->resolved_at)->toBeNull();
});

test('an answer belongs to a conversation in the same scene', function () {
    $other = Scene::factory()->for($this->production)->create();
    $elsewhere = $other->comments()->create(['block_uid' => $this->block->uid, 'author' => 'Govert', 'body' => 'x']);

    comment($this->writer, ['parent_id' => $elsewhere->id, 'body' => 'Antwoord'])->assertSessionHasErrors('parent_id');
    comment($this->writer, ['body' => 'Zonder plek'])->assertSessionHasErrors('block_uid');
});

test('the comment stays when its author leaves the production', function () {
    comment($this->actor, ['block_uid' => $this->block->uid, 'body' => 'Mag dit korter?']);
    $this->actor->delete();

    expect(Comment::query()->sole()->author)->toBe('Selma');
});

test('outsiders neither read nor write comments', function () {
    $outsider = ProductionMember::factory()->create();
    comment($outsider, ['block_uid' => $this->block->uid, 'body' => 'Hoi'])->assertNotFound();
});
