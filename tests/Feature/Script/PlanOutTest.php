<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Jobs\SendIdeaReplies;
use App\Models\Idea;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Notifications\IdeaReplied;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->production = Production::factory()->create();
    [$this->noor, $this->daan, $this->iris] = array_map(
        fn (string $name) => ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => $name]),
        ['Noor', 'Daan', 'Iris'],
    );
    $this->actingAs($this->noor->user);
});

function replyAs(ProductionMember $member, Idea $idea, string $body): void
{
    test()->actingAs($member->user)
        ->post(route('productions.idea-replies.store', [$idea->production, $idea]), ['body' => $body])
        ->assertSessionHasNoErrors();
}

/** Runs what was put aside, once for each member. */
function sendIdeaReplies(): void
{
    Queue::pushed(SendIdeaReplies::class)->unique(fn (SendIdeaReplies $job) => $job->member->id)->each(fn (SendIdeaReplies $job) => $job->handle());
}

test('the plan is on paper for whoever writes', function () {
    $scene = plannedScene($this->production, null, ['title' => 'Hoogwater', 'summary' => 'Hanna hoort het.', 'setting' => 'De stuurhut', 'planned_minutes' => 7]);
    $scene->plannedCharacters()->attach($this->production->characters()->create(['name' => 'Hanna', 'kind' => 'lead', 'position' => 1]));
    startedScene($this->production, '1');

    $this->get(route('productions.print.show', [$this->production, 'scene-plan']))->assertOk()
        ->assertSeeInOrder(['Scèneplan', 'Hoogwater', 'De stuurhut', 'Hanna hoort het.', 'Hanna', '7 min', '1 · Scene 1']);
    $this->get(route('productions.print.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->where('has_plan', true));
});

test('nobody else has that paper', function (MemberRole $role, ?Department $department) {
    plannedScene($this->production);
    $this->actingAs(ProductionMember::factory()->for($this->production)->role($role, $department)->create()->user);

    $this->get(route('productions.print.show', [$this->production, 'scene-plan']))->assertNotFound();
    $this->get(route('productions.print.pdf', [$this->production, 'scene-plan']))->assertNotFound();
    $this->get(route('productions.print.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->where('has_plan', false));
    $this->get(route('productions.show', $this->production))->assertInertia(fn (AssertableInertia $page) => $page->where('planned', 0));
})->with([[MemberRole::Actor, null], [MemberRole::Department, Department::Set]]);

test('the dashboard tells a writer how many scenes are planned', function () {
    plannedScene($this->production);
    plannedScene($this->production);
    startedScene($this->production, '1');

    $this->get(route('productions.show', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('planned', 2)->where('scenes', ['sketch' => 1]));
});

test('the maker and who replied before hear of replies, in one message', function () {
    Queue::fake();
    Notification::fake();
    foreach ([$this->noor, $this->daan, $this->iris] as $member) {
        $member->user->prefer(NotificationType::CommentReply, NotificationChannel::Email, true);
    }

    $idea = ideaBy($this->noor, 'De brug gaat open');
    $other = ideaBy($this->noor, 'Mist');
    replyAs($this->daan, $idea, 'Mooi.');
    replyAs($this->iris, $idea, 'En dan?');
    replyAs($this->iris, $other, 'Ook goed.');
    replyAs($this->noor, $idea, 'Dan niets.');
    sendIdeaReplies();

    $bodies = fn (ProductionMember $member) => Notification::sent($member->user, IdeaReplied::class)->sole()->text();
    expect($bodies($this->noor)->subject)->toBe('3 nieuwe reacties op het ideeënbord')
        ->and($bodies($this->noor)->items)->toBe([
            ['title' => 'De brug gaat open', 'lines' => ['Daan: Mooi.', 'Iris: En dan?']],
            ['title' => 'Mist', 'lines' => ['Iris: Ook goed.']],
        ])
        ->and($bodies($this->daan)->items)->toBe([['title' => 'De brug gaat open', 'lines' => ['Iris: En dan?', 'Noor: Dan niets.']]])
        // Not what was there before the first reply.
        ->and($bodies($this->iris)->items)->toBe([['title' => 'De brug gaat open', 'lines' => ['Noor: Dan niets.']]]);
});

test('one wait holds all the replies for someone', function () {
    Queue::fake();
    $idea = ideaBy($this->noor, 'De brug gaat open');
    replyAs($this->daan, $idea, 'Mooi.');
    replyAs($this->daan, $idea, 'Heel mooi.');
    Queue::assertPushed(SendIdeaReplies::class, 1);
});

test('a reply on the own idea tells nobody', function () {
    Queue::fake();
    replyAs($this->noor, ideaBy($this->noor, 'Alleen'), 'Even denken.');
    Queue::assertNothingPushed();
});

test('who stopped writing hears nothing any more, and neither does a deleted reply', function () {
    $idea = ideaBy($this->noor, 'Geheim');
    $reply = $idea->replies()->create(['production_member_id' => $this->daan->id, 'author' => 'Daan', 'body' => 'Mooi.']);
    $notice = new IdeaReplied($this->noor, [$reply->id]);
    expect($notice->shouldSend())->toBeTrue()->and($notice->pushBody($notice->text()))->toBe($this->production->name);

    $this->noor->update(['role' => MemberRole::Actor]);
    expect((new IdeaReplied($this->noor->fresh(), [$reply->id]))->shouldSend())->toBeFalse();
    $this->noor->update(['role' => MemberRole::Writer]);
    $reply->delete();
    expect((new IdeaReplied($this->noor->fresh(), [$reply->id]))->shouldSend())->toBeFalse();
});

test('the message follows the choice of its reader', function () {
    $idea = ideaBy($this->noor, 'Mist');
    $reply = $idea->replies()->create(['production_member_id' => $this->daan->id, 'author' => 'Daan', 'body' => 'Mooi.']);
    $notice = new IdeaReplied($this->noor, [$reply->id]);

    expect($notice->type())->toBe(NotificationType::CommentReply)
        ->and($this->noor->user->wants(NotificationType::CommentReply, NotificationChannel::Email))->toBeFalse()
        ->and($notice->via($this->noor->user))->toBe([]);
});

test('the demo has a plan and a filled board', function () {
    $this->production->delete();
    $this->seed(DatabaseSeeder::class);
    $demo = Production::query()->sole();
    $this->actingAs($demo->members()->orderBy('id')->firstOrFail()->user);

    expect(planTitles($demo))->toContain('De boot die niet kwam', 'Weer licht')
        ->and(Scene::query()->where('title', 'De boot die niet kwam')->exists())->toBeFalse();
    $this->get(route('productions.ideas.index', $demo))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('stacks', 3)->has('ideas', 9)
        ->where('ideas', fn ($ideas) => $ideas->where('is_parked', true)->count() === 1 && $ideas->pluck('uses')->flatten(1)->pluck('name')->all() === ['De boot die niet kwam']));
    $this->get(route('productions.plan.index', $demo))->assertOk();
});
