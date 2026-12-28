<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blocks', function (Blueprint $table) {
            $table->foreignId('generation_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('characters', function (Blueprint $table) {
            $table->string('tts_voice')->nullable();
        });

        Schema::table('music_items', function (Blueprint $table) {
            $table->string('recording_path')->nullable();
            $table->unsignedInteger('recording_duration_ms')->nullable();
            $table->foreignId('recording_uploaded_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->boolean('play_in_practice')->default(true);
        });

        Schema::table('production_members', function (Blueprint $table) {
            $table->timestamp('recording_consent_at')->nullable();
        });

        Schema::table('productions', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable();
        });

        Schema::create('recordings', function (Blueprint $table) {
            $table->id();
            // Empty while a line is cut from the script; undo brings it back.
            $table->foreignId('block_id')->nullable()->constrained()->nullOnDelete();
            $table->string('block_uid', 36)->index();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('raw_path')->nullable();
            $table->string('path')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('block_revision')->default(0);
            $table->string('text_hash', 32);
            $table->string('director_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['block_id', 'production_member_id']);
        });

        Schema::create('tts_clips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('block_id')->constrained()->cascadeOnDelete();
            $table->string('voice', 100);
            $table->string('kind', 20);
            $table->string('text_hash', 32);
            $table->string('path');
            $table->unsignedInteger('duration_ms');
            $table->timestamps();

            $table->unique(['block_id', 'voice', 'kind']);
        });

        // No timestamps: those would keep the time of day after all.
        Schema::create('practice_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('count')->default(0);
            $table->date('last_practiced_on');
            $table->unsignedInteger('since_revision')->default(0);

            $table->unique(['production_member_id', 'scene_id']);
        });

        Schema::create('practice_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('read_directions')->default(false);
            $table->boolean('play_music')->default(true);
            $table->boolean('auto_advance')->default(false);
            $table->decimal('tempo', 2, 1)->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_settings');
        Schema::dropIfExists('practice_stats');
        Schema::dropIfExists('tts_clips');
        Schema::dropIfExists('recordings');

        Schema::table('productions', fn (Blueprint $table) => $table->dropColumn('closed_at'));
        Schema::table('production_members', fn (Blueprint $table) => $table->dropColumn('recording_consent_at'));
        Schema::table('music_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recording_uploaded_by');
            $table->dropColumn(['recording_path', 'recording_duration_ms', 'play_in_practice']);
        });
        Schema::table('characters', fn (Blueprint $table) => $table->dropColumn('tts_voice'));
        Schema::table('blocks', fn (Blueprint $table) => $table->dropConstrainedForeignId('generation_id'));
    }
};
