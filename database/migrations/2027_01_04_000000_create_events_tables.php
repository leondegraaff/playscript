<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('title')->nullable();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location')->nullable();
            $table->string('address')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20);
            $table->timestamp('published_at')->nullable();
            $table->string('department', 20)->nullable();
            $table->timestamps();

            $table->index(['production_id', 'date']);
        });

        Schema::create('event_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('group_type', 20);
            $table->string('group_id', 20)->nullable();
            $table->time('call_time')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('event_moments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->time('time');
            $table->string('title');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('event_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->time('call_time');
            $table->string('source', 20);
            $table->string('response', 20)->default('none');
            $table->timestamp('responded_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('cancellation_handled_at')->nullable();
            $table->boolean('attended')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'production_member_id']);
        });
    }

    public function down(): void
    {
        foreach (['event_attendees', 'event_moments', 'event_groups', 'events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
