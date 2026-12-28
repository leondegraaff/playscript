<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casting_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('generation_id')->nullable()->constrained()->cascadeOnDelete();
            // Empty is a role that is taken away and given to nobody.
            $table->foreignId('production_member_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['character_id', 'generation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casting_drafts');
    }
};
