<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('summary');
            $table->foreignId('created_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->string('author');
            // The scenes in order, with title, setting, generations and parts.
            $table->json('scenes');
            $table->timestamps();

            $table->unique(['production_id', 'number']);
        });

        Schema::create('revision_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained()->cascadeOnDelete();
            // What these point at may be gone by now, so no foreign keys.
            $table->unsignedBigInteger('scene_id');
            $table->string('uid', 36);
            $table->unsignedBigInteger('scene_part_id')->nullable();
            $table->string('type', 20);
            $table->unsignedBigInteger('character_id')->nullable();
            $table->string('speaker')->nullable();
            $table->json('content');
            $table->longText('plain_text');
            $table->integer('position');
            $table->unsignedInteger('changed_in_revision')->nullable();

            $table->index(['revision_id', 'scene_id', 'position']);
        });

        Schema::table('blocks', function (Blueprint $table) {
            $table->unsignedInteger('changed_in_revision')->nullable();
            $table->boolean('minor_change')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('blocks', fn (Blueprint $table) => $table->dropColumn(['changed_in_revision', 'minor_change']));
        Schema::dropIfExists('revision_blocks');
        Schema::dropIfExists('revisions');
    }
};
