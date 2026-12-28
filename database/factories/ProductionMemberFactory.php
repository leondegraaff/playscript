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
            'display_name' => fake()->firstName(),
            'role' => MemberRole::Actor,
            'department' => null,
            'invite_token' => null,
        ];
    }

    public function role(MemberRole $role, ?Department $department = null): static
    {
        return $this->state(['role' => $role, 'department' => $department]);
    }

    public function departmentHead(Department $department): static
    {
        return $this->role(MemberRole::Department, $department)->state(['is_department_head' => true]);
    }

    public function invited(): static
    {
        return $this->state(fn () => ['user_id' => null, 'invite_token' => Str::random(40)]);
    }
}
