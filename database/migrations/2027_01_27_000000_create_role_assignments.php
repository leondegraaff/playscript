<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->string('department', 20)->nullable();
            $table->boolean('is_head')->default(false);
            $table->timestamps();

            $table->unique(['production_member_id', 'role', 'department']);
        });

        DB::table('role_assignments')->insertUsing(
            ['production_member_id', 'role', 'department', 'is_head', 'created_at', 'updated_at'],
            DB::table('production_members')->select('id', 'role', 'department', 'is_department_head', 'created_at', 'updated_at'),
        );

        Schema::table('production_members', function (Blueprint $table) {
            $table->dropColumn(['role', 'department', 'is_department_head']);
        });
    }

    /** There is room for one again: the first. */
    public function down(): void
    {
        Schema::table('production_members', function (Blueprint $table) {
            $table->string('role', 20)->default('actor');
            $table->string('department', 20)->nullable();
            $table->boolean('is_department_head')->default(false);
        });

        DB::table('role_assignments')->orderByDesc('id')->each(function (object $row): void {
            DB::table('production_members')->where('id', $row->production_member_id)->update([
                'role' => $row->role,
                'department' => $row->department,
                'is_department_head' => $row->is_head,
            ]);
        });

        Schema::dropIfExists('role_assignments');
    }
};
