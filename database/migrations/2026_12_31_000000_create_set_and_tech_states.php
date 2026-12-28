<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('set_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('set_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('set_element_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->string('state');
            $table->string('changed_by')->nullable();
            $table->timestamps();

            $table->unique(['set_element_id', 'scene_id']);
        });

        Schema::create('tech_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('name');
            $table->timestamps();

            $table->unique(['scene_id', 'kind']);
        });

        Schema::table('scenes', function (Blueprint $table) {
            $table->string('set_photo_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scenes', fn (Blueprint $table) => $table->dropColumn('set_photo_path'));
        Schema::dropIfExists('tech_states');
        Schema::dropIfExists('set_states');
        Schema::dropIfExists('set_elements');
    }
};
