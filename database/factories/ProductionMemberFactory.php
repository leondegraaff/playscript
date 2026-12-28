<?php

namespace Database\Factories;

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductionMember>
 */
class ProductionMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'user_id' => User::factory(),
            // Never the name a test chose for someone else.
            'display_name' => 'Lid '.fake()->unique()->numberBetween(1, 99999),
            'invite_token' => null,
        ];
    }

    /** An actor, until a state says otherwise. */
    public function configure(): static
    {
        return $this->role(MemberRole::Actor);
    }

    public function role(MemberRole $role, ?Department $department = null, bool $isHead = false): static
    {
        return $department === null
            ? $this->does([$role])
            : $this->does([], [$department], $isHead ? [$department] : []);
    }

    /**
     * Several things at once.
     *
     * @param  list<MemberRole>  $roles
     * @param  list<Department>  $departments
     * @param  list<Department>  $heads
     */
    public function does(array $roles, array $departments = [], array $heads = []): static
    {
        return $this->afterCreating(fn (ProductionMember $member) => $member->setRoles($roles, $departments, $heads));
    }

    public function departmentHead(Department $department): static
    {
        return $this->role(MemberRole::Department, $department, true);
    }

    public function invited(): static
    {
        return $this->state(fn () => ['user_id' => null, 'invite_token' => Str::random(40)]);
    }
}
