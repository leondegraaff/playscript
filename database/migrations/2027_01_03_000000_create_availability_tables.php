<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availability_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('deadline');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('availability_round_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('availability_round_id')->constrained()->cascadeOnDelete();
            $table->string('group_type', 20);
            $table->string('group_id', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('availability_round_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('kind', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_date_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->time('from_time')->nullable();
            $table->time('until_time')->nullable();
            $table->timestamps();

            $table->unique(['candidate_date_id', 'production_member_id']);
        });

        Schema::create('availability_confirmations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('availability_round_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->timestamp('confirmed_at');
            $table->timestamps();

            $table->unique(['availability_round_id', 'production_member_id'], 'availability_confirmations_unique');
        });

        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->date('from_date');
            $table->date('until_date');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['absences', 'availability_confirmations', 'availabilities', 'candidate_dates', 'availability_round_groups', 'availability_rounds'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
