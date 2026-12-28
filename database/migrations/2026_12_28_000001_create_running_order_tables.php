<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('number', 10);
            $table->string('title');
            $table->string('setting')->nullable();
            $table->string('status', 20);
            $table->timestamps();
        });

        Schema::create('scene_generation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->foreignId('generation_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['scene_id', 'generation_id']);
        });

        Schema::create('scene_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->integer('position');
            $table->timestamps();
        });

        Schema::create('music_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->timestamps();
        });

        Schema::create('running_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->integer('position');
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->timestamps();

            $table->unique(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('running_order_items');
        Schema::dropIfExists('music_items');
        Schema::dropIfExists('scene_parts');
        Schema::dropIfExists('scene_generation');
        Schema::dropIfExists('scenes');
    }
};
