<?php

namespace App\Http\Middleware;

use App\Enums\Department;
use App\Models\EventAttendee;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Support\CostumeChangeCalculator;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** The pages of the departments. */
    private const WITH_TABS = ['productions.looks.index', 'productions.costume-changes.index', 'productions.makeup.index', 'productions.props.index', 'productions.prop-checks.index', 'productions.set.index', 'productions.cues.index', 'productions.tasks.index', 'productions.departments.index'];

    /**
     * @var string
     */
    protected $rootView = 'app';

    /**
     * The texts are loaded once, so another language is another page.
     */
    public function version(Request $request): string
    {
        return parent::version($request).'-'.app()->getLocale();
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'donationUrl' => config('app.donation_url'),
            'manualUrl' => config('app.manual_url'),
            'website' => config('app.website'),
            'auth' => fn () => ['user' => $this->user($this->viewer($request))],
            'productions' => fn () => $this->productions($this->viewer($request)),
            'currentProduction' => fn () => $this->currentProduction($request),
            // For the tab, so only where the tabs are.
            'tightChanges' => fn () => $request->routeIs(...self::WITH_TABS) ? $this->tightChanges($request) : null,
        ];
    }

    /**
     * A large screen has a key and no user, also in a browser where someone
     * is logged in: everybody in the room can read along.
     */
    private function viewer(Request $request): ?User
    {
        return $request->routeIs('display.*') ? null : $request->user();
    }

    private function tightChanges(Request $request): ?int
    {
        $production = $request->route('production');

        return $production instanceof Production && $production->memberFor($request->user())?->canSeeLooks()
            ? count((new CostumeChangeCalculator($production))->tight())
            : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function user(?User $user): ?array
    {
        return $user === null ? null : [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'appearance' => $user->appearance->value,
            'can_create_productions' => $user->can_create_productions,
        ];
    }

    /**
     * Which one the menu leads to. Whoever may not see it, is not told.
     */
    private function inventory(ProductionMember $member): ?int
    {
        $production = $member->production;
        $isSeen = $member->canUseInventory($production) || ($member->user !== null && $production->inventory?->isManagedBy($member->user));

        return $isSeen ? $production->inventory_id : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function productions(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        return array_values(Production::query()
            ->whereHas('members', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('name')
            ->get()
            ->map(fn (Production $production) => [
                'slug' => $production->slug,
                'name' => $production->name,
                'title' => $production->title,
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentProduction(Request $request): ?array
    {
        $user = $this->viewer($request);

        if ($user === null) {
            return null;
        }

        $production = $request->route('production');
        $productionId = $production instanceof Production
            ? $production->id
            : $request->session()->get('production_id');

        $member = ProductionMember::query()
            ->with('production')
            ->where('user_id', $user->id)
            ->where('production_id', $productionId)
            ->first();

        return $member === null ? null : [
            'slug' => $member->production->slug,
            'name' => $member->production->name,
            'title' => $member->production->title,
            'language' => $member->production->language->value,
            'member' => [
                'display_name' => $member->display_name,
                ...$member->rolesToArray(),
            ],
            'inventory_id' => $this->inventory($member),
            'closed_on' => $member->production->closed_at?->timezone((string) config('app.local_timezone'))->toDateString(),
            'open_cancellations' => $member->canOverseePlanning()
                ? EventAttendee::query()->cancelledFor($member)->whereNull('cancellation_handled_at')->count()
                : 0,
            'can' => [
                'edit_script' => $member->canEditScript(),
                'create_revision' => $member->canCreateRevision(),
                'manage_members' => $member->canManageMembers(),
                'practice' => $member->canPractice(),
                'record' => $member->canRecord(),
                'review_recordings' => $member->canReviewRecordings(),
                'see_looks' => $member->canSeeLooks(),
                'own_looks' => $member->castings()->exists(),
                'manage_music' => $member->canManageMusic(),
                'close' => $member->canReviewRecordings(),
                'plan' => $member->canPlan(),
                'use_inventory' => $member->canUseInventory($member->production),
                'arrange_work' => $member->canPlan() && $member->production->closed_at === null,
                'oversee_planning' => $member->canOverseePlanning(),
                'annotate' => array_column($member->annotationTypes(), 'value'),
                'manage' => array_column(array_filter(
                    Department::cases(),
                    fn (Department $department) => $member->canManage($department),
                ), 'value'),
                'see_costs' => array_column(array_filter(
                    Department::cases(),
                    fn (Department $department) => $member->canSeeCosts($department),
                ), 'value'),
            ],
        ];
    }
}
