<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('makeup_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->unique()->constrained()->cascadeOnDelete();
            $table->time('start_time');
            $table->unsignedSmallInteger('chairs')->default(2);
            $table->unsignedSmallInteger('min_margin_minutes')->default(30);
            $table->timestamp('released_at')->nullable();
            // The last change that the players may have to hear of.
            $table->timestamp('changed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('makeup_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('makeup_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('look_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('chair');
            $table->unsignedInteger('position');
            $table->unsignedSmallInteger('duration_minutes');
            $table->timestamp('done_at')->nullable();
            // The time that the player was last told.
            $table->time('told_time')->nullable();
            $table->timestamps();
            $table->unique(['makeup_plan_id', 'production_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('makeup_slots');
        Schema::dropIfExists('makeup_plans');
    }
};
