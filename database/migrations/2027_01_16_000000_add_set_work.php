<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('set_elements', function (Blueprint $table) {
            $table->string('photo_path')->nullable();
        });
        Schema::table('set_states', function (Blueprint $table) {
            $table->unsignedSmallInteger('change_seconds')->nullable();
        });
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->nullableMorphs('workable');
        });
    }

    public function down(): void
    {
        Schema::table('event_tasks', fn (Blueprint $table) => $table->dropMorphs('workable'));
        Schema::table('set_states', fn (Blueprint $table) => $table->dropColumn('change_seconds'));
        Schema::table('set_elements', fn (Blueprint $table) => $table->dropColumn('photo_path'));
    }
};
