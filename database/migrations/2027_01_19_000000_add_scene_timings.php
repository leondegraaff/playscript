<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->unsignedSmallInteger('tight_change_seconds')->default(60);
            $table->unsignedSmallInteger('reading_wpm')->default(150);
            $table->unsignedSmallInteger('direction_seconds')->default(4);
        });

        Schema::table('music_items', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->nullable();
        });

        Schema::create('scene_timings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_part_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('duration_seconds');
            $table->unsignedInteger('words');
            $table->unsignedInteger('directions');
            $table->timestamp('measured_at');
            $table->timestamps();
        });

        Schema::create('costume_change_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_look_id')->constrained('looks')->cascadeOnDelete();
            $table->foreignId('to_look_id')->constrained('looks')->cascadeOnDelete();
            $table->foreignId('to_scene_id')->constrained('scenes')->cascadeOnDelete();
            $table->foreignId('to_scene_part_id')->nullable()->constrained('scene_parts')->cascadeOnDelete();
            $table->string('what')->nullable();
            $table->foreignId('helper_member_id')->nullable()->constrained('production_members')->nullOnDelete();
            $table->string('helper_location')->nullable();
            $table->boolean('no_help_needed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('costume_change_notes');
        Schema::dropIfExists('scene_timings');
        Schema::table('music_items', fn (Blueprint $table) => $table->dropColumn('duration_seconds'));
        Schema::table('productions', fn (Blueprint $table) => $table->dropColumn(['tight_change_seconds', 'reading_wpm', 'direction_seconds']));
    }
};
