<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What two characters are to each other, at the beginning and at the end.
     */
    public function up(): void
    {
        Schema::create('character_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            // The lowest of the two, so that a pair is there in one way.
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('other_character_id')->constrained('characters')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('label', 100);
            $table->string('end_kind', 20)->nullable();
            $table->string('end_label', 100)->nullable();
            $table->boolean('is_shared')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_relations');
    }
};
