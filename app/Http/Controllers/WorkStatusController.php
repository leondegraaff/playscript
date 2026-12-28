<?php

namespace App\Http\Controllers;

use App\Contracts\Workable;
use App\Contracts\WorkStatus;
use App\Enums\StatusGroup;
use App\Models\Production;
use App\Support\DepartmentWork;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * How far any piece of work is, for the department and for whoever does it.
 */
class WorkStatusController extends Controller
{
    /**
     * Either the status itself, or the group it goes to.
     */
    public function update(Request $request, Production $production, string $type, int $id): RedirectResponse
    {
        /** @var (Workable&Model)|null $work */
        $work = DepartmentWork::find($production, $type, $id);
        abort_if($work === null, 404);
        Gate::authorize('updateStatus', $work);

        $statuses = DepartmentWork::statuses($work);
        $data = $request->validate([
            'status' => ['required_without:group', Rule::in(array_column($statuses, 'value'))],
            'group' => ['required_without:status', Rule::enum(StatusGroup::class)],
        ]);

        if (isset($data['status'])) {
            $work->update(['status' => $data['status']]);
        } elseif ($work->statusGroup()->value !== $data['group']) {
            $work->update(['status' => collect($statuses)->first(fn (WorkStatus $status) => $status->group()->value === $data['group'])]);
        }

        return back();
    }
}
