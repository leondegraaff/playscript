<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('props', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('location')->nullable();
            $table->foreignId('owner_member_id')->nullable()->constrained('production_members')->nullOnDelete();
            $table->string('status')->default('to_arrange');
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });

        // An index of the marks in blocks.content; see App\Support\AnnotationIndex.
        Schema::create('annotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('block_id')->constrained()->cascadeOnDelete();
            $table->uuid('mark_id');
            $table->string('type');
            $table->text('text');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::table('scenes', function (Blueprint $table) {
            $table->unsignedInteger('comments_version')->default(0);
        });

        // Tied to the uid, not the row: undoing a removal makes a new row.
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->uuid('block_uid');
            $table->text('quote')->nullable();
            $table->unsignedInteger('quote_start')->nullable();
            $table->foreignId('production_member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author');
            $table->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $table->text('body');
            $table->string('department')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
        Schema::table('scenes', fn (Blueprint $table) => $table->dropColumn('comments_version'));
        Schema::dropIfExists('annotations');
        Schema::dropIfExists('props');
    }
};
