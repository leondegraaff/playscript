<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idea_uses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_id')->constrained()->cascadeOnDelete();
            // A scene, a character or a prop.
            $table->string('usable_type', 20);
            $table->unsignedBigInteger('usable_id');
            // What it looked like when it was made from the idea. Empty when
            // the idea was hung on something that was there already.
            $table->char('made_as', 32)->nullable();
            $table->timestamps();
            $table->unique(['idea_id', 'usable_type', 'usable_id']);
            $table->index(['usable_type', 'usable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_uses');
    }
};
