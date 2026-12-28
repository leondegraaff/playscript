<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timeline_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('subtitle')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('progress_source', 20);
            $table->unsignedSmallInteger('manual_done')->nullable();
            $table->unsignedSmallInteger('manual_total')->nullable();
            $table->string('manual_unit', 40)->nullable();
            $table->json('event_kinds')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('timeline_periods');
    }
};
