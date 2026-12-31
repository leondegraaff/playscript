<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who a character is, in parts that are shared one by one.
     */
    public function up(): void
    {
        Schema::create('character_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            // One of each per character, except 'custom': App\Actions\SaveCharacterPart.
            $table->string('kind', 20);
            $table->string('title', 100)->nullable();
            $table->json('content');
            $table->boolean('is_shared')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_parts');
    }
};
