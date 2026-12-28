<?php

namespace Database\Seeders;

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Accounts for local development; the password is 'password'.
     */
    public function run(): void
    {
        $production = Production::factory()->create([
            'name' => 'Demoproductie',
            'title' => 'Het licht in de vuurtoren',
        ]);

        $members = [];

        foreach ([
            ['Regie', 'regie@example.com', MemberRole::Admin],
            ['Speler', 'speler@example.com', MemberRole::Actor],
            ['Techniek', 'techniek@example.com', MemberRole::Department, Department::Tech],
        ] as $row) {
            [$name, $email, $role] = $row;
            $user = User::factory()->create(['name' => $name, 'email' => $email]);
            $user->forceFill(['can_create_productions' => $role === MemberRole::Admin])->save();

            $members[] = ProductionMember::factory()->for($production)->for($user)->role($role, $row[3] ?? null)->create(['display_name' => $name]);
        }

        foreach ([
            [Department::Tech, ['Bram', 'Jelle', 'Noud']],
            [Department::Set, ['Mila', 'Teun', 'Lotte', 'Ravi', 'Oscar']],
            [Department::Props, ['Saar', 'Koen']],
            [Department::Band, ['Daan', 'Isa', 'Milan', 'Nora', 'Finn', 'Yara']],
            [Department::Wardrobe, ['Elin', 'Marit', 'Suze', 'Gijs']],
        ] as [$department, $names]) {
            foreach ($names as $position => $name) {
                ProductionMember::factory()->for($production)->invited()
                    ->role(MemberRole::Department, $department)
                    ->create(['display_name' => $name, 'is_department_head' => $position === 0]);
            }
        }

        $this->callWith(DemoProductionSeeder::class, ['production' => $production, 'actor' => $members[1]]);
    }
}
