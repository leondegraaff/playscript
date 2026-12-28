<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Enums\ApplicationStatus;
use App\Http\Requests\Productions\AdmitRequest;
use App\Models\Application;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\Admitted;
use App\Support\Job;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who asked to take part, for whoever decides about it.
 */
class ApplicationController extends Controller
{
    public function index(Production $production): Response
    {
        $link = $production->joinLink;

        return Inertia::render('productions/applications', [
            'applications' => $production->applications()
                ->where('status', ApplicationStatus::Open)
                ->with(['user', 'choices'])
                ->orderBy('id')
                ->get()
                ->map(fn (Application $application) => [
                    'id' => $application->id,
                    'name' => $application->user->name,
                    'email' => $application->user->email,
                    'choices' => $application->keys(),
                    'part_size' => $application->part_size?->value,
                    'note' => $application->note,
                ]),
            'customRoles' => $production->customRoles()->get(['id', 'name']),
            'jobs' => Job::toList(Job::options($production)),
            'joinLink' => $link === null ? null : [
                'url' => $link->url(),
                'until' => $link->until,
                'is_open' => $link->isOpen(),
                'options' => array_keys($link->jobs()),
                'qr' => QrCode::of($link->url()),
            ],
            // To put an application with.
            'withoutAccount' => $production->members()->whereNull('user_id')->orderBy('display_name')->get(['id', 'display_name'])
                ->map(fn (ProductionMember $member) => $member->only('id', 'display_name')),
        ]);
    }

    public function admit(AdmitRequest $request, Production $production, SyncAttendees $attendees): RedirectResponse
    {
        /** @var Collection<int, ProductionMember> $members */
        $members = DB::transaction(function () use ($request, $production): Collection {
            $production->lock();

            // Whoever withdrew in the meantime stays out.
            return $production->applications()
                ->whereKey($request->validated('applications'))
                ->where('status', ApplicationStatus::Open)
                ->with('user')
                ->get()
                ->toBase()
                ->map(fn (Application $application) => $this->letIn($application, $request, $production));
        });
        $attendees->upcoming($production);
        $members->each(fn (ProductionMember $member) => (new Admitted($member))->send());

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.admitted', $members->count(), ['name' => $members->first()?->display_name])]);

        return back();
    }

    /** Without a word to whoever asked: the director tells it in person. */
    public function decline(Production $production, Application $application): RedirectResponse
    {
        abort_unless($application->status === ApplicationStatus::Open, 409);
        $application->decide(ApplicationStatus::Declined);

        return back();
    }

    private function letIn(Application $application, AdmitRequest $request, Production $production): ProductionMember
    {
        $known = $request->validated('member_id');
        $member = $known === null ? null : $production->members()->whereNull('user_id')->whereKey($known)->firstOrFail();
        [$roles, $departments, $heads, $custom] = $request->roles();

        if ($member === null) {
            $member = $production->members()->make(['display_name' => $application->user->name]);
        } else {
            // What someone already does stays.
            $roles = [...$member->roles(), ...$roles];
            $departments = [...$member->departments(), ...$departments];
            $heads = [...$member->headOf(), ...$heads];
            $custom = [...array_column($member->customRoles(), 'id'), ...$custom];
        }

        $member->user()->associate($application->user);
        $member->invite_token = null;
        $member->save();
        $member->setRoles($roles, $departments, $heads, $custom);

        $application->production_member_id = $member->id;
        $application->decide(ApplicationStatus::Admitted);

        return $member;
    }
}
