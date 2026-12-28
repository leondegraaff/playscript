<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\ProductionMember;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Someone who may not know of an event gets a 404: a guessed URL must not
 * give a draft away.
 */
class EventPolicy
{
    public function view(User $user, Event $event): Response
    {
        $member = $event->production->memberFor($user);

        return $member !== null && Event::query()->whereKey($event->id)->seenBy($member)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Event $event): Response
    {
        $view = $this->view($user, $event);

        return $view->denied() ? $view : $this->manages($event->production->memberFor($user), $event);
    }

    /** Everyone but the players: they are on stage then. */
    public function clock(User $user, Event $event): Response
    {
        $view = $this->view($user, $event);

        return match (true) {
            $view->denied() => $view,
            ! $event->canBeClocked() => Response::denyAsNotFound(),
            $event->production->memberFor($user)?->role === MemberRole::Actor => Response::deny(),
            default => Response::allow(),
        };
    }

    private function manages(?ProductionMember $member, Event $event): Response
    {
        return $member?->canPlanEvent($event->kind, $event->department) === true ? Response::allow() : Response::deny();
    }
}
