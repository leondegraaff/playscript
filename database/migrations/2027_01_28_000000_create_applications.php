<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();

            $table->unique(['production_id', 'name']);
        });

        Schema::table('role_assignments', function (Blueprint $table) {
            $table->foreignId('custom_role_id')->nullable()->constrained()->cascadeOnDelete();
        });

        Schema::create('join_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->date('until');
            $table->json('options');
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('part_size', 10)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 10);
            $table->foreignId('production_member_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['production_id', 'user_id']);
        });

        Schema::create('application_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->string('department', 20)->nullable();
            $table->foreignId('custom_role_id')->nullable()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_choices');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('join_links');
        DB::table('role_assignments')->where('role', 'custom')->delete();
        Schema::table('role_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('custom_role_id');
        });
        Schema::dropIfExists('custom_roles');
    }
};
