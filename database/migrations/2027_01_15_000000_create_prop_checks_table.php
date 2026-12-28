<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prop_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->string('round', 20);
            $table->foreignId('checked_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamp('checked_at');
            $table->timestamps();

            $table->unique(['event_id', 'prop_id', 'scene_id', 'round']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prop_checks');
    }
};
