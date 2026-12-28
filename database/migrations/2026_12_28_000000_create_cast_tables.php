<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 20);
            $table->integer('position');
            $table->timestamps();

            $table->unique(['production_id', 'name']);
        });

        Schema::create('character_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('alias');
            $table->timestamps();

            $table->unique(['character_id', 'alias']);
        });

        Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('letter', 5);
            $table->string('label')->nullable();
            $table->integer('position');
            $table->timestamps();

            $table->unique(['production_id', 'letter']);
        });

        Schema::create('castings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('generation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // A database allows several rows without a generation here; the
            // controller keeps those unique.
            $table->unique(['character_id', 'generation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('castings');
        Schema::dropIfExists('generations');
        Schema::dropIfExists('character_aliases');
        Schema::dropIfExists('characters');
    }
};
