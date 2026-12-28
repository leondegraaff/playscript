<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->smallInteger('number');
            // Empty and not null: null would not count as the same.
            $table->string('suffix', 5)->default('');
            $table->foreignId('scene_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('mark_id')->nullable()->index();
            $table->foreignId('music_item_id')->nullable()->constrained()->nullOnDelete();
            $table->text('script_text')->nullable();
            $table->string('moment')->nullable();
            $table->string('description')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('owner_member_id')->nullable()->constrained('production_members')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('orphaned_at')->nullable();
            $table->timestamps();

            $table->unique(['production_id', 'kind', 'number', 'suffix']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cues');
    }
};
