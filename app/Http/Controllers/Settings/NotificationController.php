<?php

namespace App\Http\Controllers\Settings;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Models\ProductionMember;
use App\Models\User;
use App\Support\PushKeys;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $memberships = $user->memberships()->with('production')->get();

        return Inertia::render('settings/notifications', [
            'channels' => array_column($this->channels(), 'value'),
            'push' => ($keys = PushKeys::find()) === null ? null : [
                'key' => $keys->public,
                'endpoints' => $user->pushSubscriptions()->pluck('endpoint'),
            ],
            'preferences' => collect(NotificationType::cases())
                // Only for whoever handles cancellations.
                ->reject(fn (NotificationType $type) => $type === NotificationType::Cancellation
                    && ! $memberships->contains(fn (ProductionMember $member) => $member->canOverseePlanning()))
                // Only for whoever has a part.
                ->reject(fn (NotificationType $type) => in_array($type, [NotificationType::RecordingRejected, NotificationType::RecordAgain, NotificationType::MakeupReleased], true)
                    && ! $memberships->contains(fn (ProductionMember $member) => $member->canRecord()))
                ->map(fn (NotificationType $type) => [
                    'type' => $type->value,
                    'email' => $user->wants($type, NotificationChannel::Email),
                    'push' => $user->wants($type, NotificationChannel::Push),
                ])
                ->values(),
            'calendars' => $memberships->map(fn (ProductionMember $member) => [
                'production' => $member->production->slug,
                'name' => $member->production->name,
                'url' => $member->calendarUrl(),
            ])->sortBy('name')->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(NotificationType::class)],
            'channel' => ['required', Rule::enum(NotificationChannel::class)->only($this->channels())],
            'enabled' => ['required', 'boolean'],
        ]);
        /** @var User $user */
        $user = $request->user();
        $user->prefer(NotificationType::from($data['type']), NotificationChannel::from($data['channel']), (bool) $data['enabled']);

        return back();
    }

    /**
     * @return list<NotificationChannel>
     */
    private function channels(): array
    {
        return PushKeys::find() === null ? [NotificationChannel::Email] : NotificationChannel::cases();
    }
}
