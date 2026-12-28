<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedSmallInteger('helpers_needed')->nullable();
            $table->date('signup_deadline')->nullable();
            $table->unsignedSmallInteger('slot_minutes')->nullable();
            $table->string('slot_assignment', 20)->nullable();
            $table->string('bring_along')->nullable();
        });

        Schema::table('event_attendees', function (Blueprint $table) {
            $table->string('part_of_day', 20)->nullable();
        });

        Schema::create('event_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('event_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->time('start_time');
            $table->foreignId('production_member_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['event_id', 'start_time']);
            $table->unique(['event_id', 'production_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_slots');
        Schema::dropIfExists('event_tasks');
        Schema::table('event_attendees', fn (Blueprint $table) => $table->dropColumn('part_of_day'));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn([
            'helpers_needed', 'signup_deadline', 'slot_minutes', 'slot_assignment', 'bring_along',
        ]));
    }
};
