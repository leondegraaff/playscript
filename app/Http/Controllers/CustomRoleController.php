<?php

namespace App\Http\Controllers;

use App\Models\CustomRole;
use App\Models\Production;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomRoleController extends Controller
{
    public function store(Request $request, Production $production): RedirectResponse
    {
        $production->customRoles()->create($this->validated($request, $production));

        return back();
    }

    public function update(Request $request, Production $production, CustomRole $customRole): RedirectResponse
    {
        $customRole->update($this->validated($request, $production, $customRole));

        return back();
    }

    /** Not while someone does it: that would leave them with nothing to do. */
    public function destroy(Production $production, CustomRole $customRole): RedirectResponse
    {
        if ($customRole->isInUse()) {
            throw ValidationException::withMessages(['name' => __('messages.custom_role_in_use', ['name' => $customRole->name])]);
        }

        $customRole->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production, ?CustomRole $customRole = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('custom_roles')->where('production_id', $production->id)->ignore($customRole)],
        ]);
    }
}
