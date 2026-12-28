<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\ProductionMember;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * Deleting the account must not leave a production without a manager.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $orphaned = $this->user()->memberships()->with('production')->get()
                ->first(fn (ProductionMember $member) => $member->role->canManageMembers()
                    && ! $member->production->hasOtherManager($member));

            if ($orphaned !== null) {
                $validator->errors()->add('password', __('messages.last_manager_of', [
                    'production' => $orphaned->production->name,
                ]));
            }
        }];
    }
}
