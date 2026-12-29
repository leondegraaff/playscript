<?php

use App\Enums\AnnotationType;
use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\Annotation;
use App\Models\Comment;
use App\Models\Production;
use App\Models\User;
use App\Notifications\CommentReply;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->production = Production::query()->sole();
    $this->actingAs(User::query()->where('email', 'speler@example.com')->sole());
    $this->mark = Annotation::query()->where('type', AnnotationType::Question)->sole();
    $this->scene = $this->mark->block->scene;
    $this->thread = Comment::query()->where('mark_id', $this->mark->mark_id)->sole();
});

function dashboard()
{
    return test()->get(route('productions.show', test()->production))->assertOk();
}

function resolveQuestion(bool $isResolved)
{
    return test()->patch(route('productions.comments.update', [test()->production, test()->scene, test()->thread]), ['resolved' => $isResolved])->assertRedirect();
}

test('a question is on the dashboard once, with what was asked', function () {
    dashboard()->assertInertia(fn ($page) => $page
        ->has('questions', 1)
        ->where('questions.0.text', "{$this->mark->text}: Maria of Antoon?")
        ->where('comments', fn ($comments) => ! str_contains((string) json_encode($comments), 'Maria of Antoon?')));

    // A mark nobody wrote at is a question too.
    $this->thread->delete();

    dashboard()->assertInertia(fn ($page) => $page->has('questions', 1)->where('questions.0.text', $this->mark->text));
});

test('a resolved question no longer counts, and comes back when opened', function () {
    resolveQuestion(true);
    dashboard()->assertInertia(fn ($page) => $page->has('questions', 0));

    resolveQuestion(false);
    dashboard()->assertInertia(fn ($page) => $page->has('questions', 1));
});

test('on paper a resolved question is plain text', function () {
    $shows = fn (string $document) => str_contains(
        (string) $this->get(route('productions.print.show', [$this->production, $document]))->assertOk()->getContent(),
        'data-annotation="question"',
    );

    expect($shows('script'))->toBeTrue()->and($shows('full'))->toBeTrue();

    resolveQuestion(true);

    expect($shows('script'))->toBeFalse()->and($shows('full'))->toBeFalse();
});

test('there is one conversation at a question, and who asked it hears of an answer', function () {
    Notification::fake();
    $this->production->members()->findOrFail($this->thread->production_member_id)->user->prefer(NotificationType::CommentReply, NotificationChannel::Email, true);
    $asker = $this->production->members()->findOrFail($this->thread->production_member_id);

    $this->post(route('productions.comments.store', [$this->production, $this->scene]), [
        'block_uid' => $this->thread->block_uid, 'mark_id' => $this->mark->mark_id, 'body' => 'Antoon.',
    ])->assertRedirect();

    expect($this->thread->replies()->sole()->body)->toBe('Antoon.')
        ->and($this->thread->replies()->sole()->mark_id)->toBeNull();
    Notification::assertSentTo($asker->user, CommentReply::class);
});

test('a mark is known by a uuid', function () {
    $this->post(route('productions.comments.store', [$this->production, $this->scene]), [
        'block_uid' => $this->thread->block_uid, 'mark_id' => 'x', 'body' => 'Hoi',
    ])->assertSessionHasErrors('mark_id');
});
