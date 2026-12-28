<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scenes', function (Blueprint $table) {
            // Empty as long as the scene is only planned.
            $table->string('number', 10)->nullable()->change();
        });

        Schema::table('scenes', function (Blueprint $table) {
            $table->string('summary', 280)->nullable();
            $table->unsignedSmallInteger('planned_minutes')->nullable();
        });

        Schema::create('planned_characters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['scene_id', 'character_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planned_characters');

        // Before this a scene without a number did not exist.
        DB::table('scenes')->whereNull('number')->update(['number' => '-']);
        DB::table('scenes')->where('status', 'planned')->update(['status' => 'sketch']);

        Schema::table('scenes', fn (Blueprint $table) => $table->dropColumn(['summary', 'planned_minutes']));
        Schema::table('scenes', fn (Blueprint $table) => $table->string('number', 10)->nullable(false)->change());
    }
};
