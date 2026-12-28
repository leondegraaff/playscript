<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idea_stacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        Schema::create('ideas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            // Without a stack it is new.
            $table->foreignId('idea_stack_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->text('text')->nullable();
            $table->string('url', 2000)->nullable();
            $table->string('photo_path')->nullable();
            // New ideas come on top, so this goes below zero.
            $table->integer('position')->default(0);
            $table->timestamp('parked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('idea_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->nullable()->constrained()->nullOnDelete();
            // Keeps the words readable when the member is gone.
            $table->string('author');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_replies');
        Schema::dropIfExists('ideas');
        Schema::dropIfExists('idea_stacks');
    }
};
