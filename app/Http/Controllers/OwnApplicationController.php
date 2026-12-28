<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\Productions\ApplicationRequest;
use App\Models\Application;
use App\Support\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What someone asked, for that person alone. Also works when the link does not
 * any more.
 */
class OwnApplicationController extends Controller
{
    public function show(Request $request, Application $application): Response|RedirectResponse
    {
        $this->ensureOwn($request, $application);

        if ($application->status === ApplicationStatus::Admitted) {
            return to_route('productions.show', $application->production);
        }

        $jobs = Job::options($application->production);

        return Inertia::render('auth/application', [
            'application' => [
                'id' => $application->id,
                'status' => $application->status->value,
                'choices' => $application->keys(),
                'part_size' => $application->part_size?->value,
                'note' => $application->note,
            ],
            'production' => $application->production->only('name', 'title'),
            'jobs' => Job::toList(array_intersect_key($jobs, array_flip($this->choosable($application)))),
        ]);
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $this->ensureOpen($request, $application);
        $keys = $this->choosable($application);

        /** @var array{choices: list<string>, part_size?: string|null, note?: string|null} $data */
        $data = $request->validate(ApplicationRequest::rules(array_combine($keys, $keys)));
        $application->ask($data);

        return back();
    }

    public function destroy(Request $request, Application $application): RedirectResponse
    {
        $this->ensureOpen($request, $application);
        $application->decide(ApplicationStatus::Withdrawn);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.application_withdrawn')]);

        return to_route('home');
    }

    /**
     * What the link offers, and what someone chose before that changed.
     *
     * @return list<string>
     */
    private function choosable(Application $application): array
    {
        $all = array_keys(Job::options($application->production));
        $offered = $application->production->joinLink->options ?? $all;

        return array_values(array_intersect($all, [...$offered, ...$application->keys()]));
    }

    private function ensureOwn(Request $request, Application $application): void
    {
        abort_unless($application->user_id === $request->user()?->id, 404);
    }

    private function ensureOpen(Request $request, Application $application): void
    {
        $this->ensureOwn($request, $application);
        abort_unless($application->status === ApplicationStatus::Open, 409);
    }
}
