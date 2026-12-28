<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('displays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            // The screen leans on the rights of this member.
            $table->foreignId('linked_by')->constrained('production_members')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            // What it was linked with. After that only a name.
            $table->string('code', 8);
            $table->string('view', 10)->default('ideas');
            $table->unsignedInteger('page')->default(0);
            // The idea or the scene that fills the screen, by the view.
            $table->unsignedBigInteger('focus_id')->nullable();
            $table->unsignedInteger('focus_page')->default(0);
            // Of what is on it now. Only the screen can measure this.
            $table->unsignedInteger('page_count')->default(1);
            $table->boolean('is_dark')->default(false);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('displays');
    }
};
