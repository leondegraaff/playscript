<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scenes', function (Blueprint $table) {
            $table->unsignedInteger('text_version')->default(0);
        });

        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->string('uid', 36);
            $table->foreignId('scene_part_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->foreignId('character_id')->nullable()->constrained()->nullOnDelete();
            $table->string('speaker', 100)->nullable();
            $table->boolean('is_literal')->default(false);
            $table->json('content');
            $table->longText('plain_text');
            $table->integer('position');
            $table->unsignedInteger('version');
            $table->string('last_client', 36)->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['scene_id', 'uid']);
            $table->index(['scene_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocks');

        Schema::table('scenes', function (Blueprint $table) {
            $table->dropColumn('text_version');
        });
    }
};
