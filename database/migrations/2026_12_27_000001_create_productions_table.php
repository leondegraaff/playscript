<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();
            $table->smallInteger('year')->nullable();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('production_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('display_name');
            $table->string('role', 20);
            $table->string('department', 20)->nullable();
            $table->string('invite_token', 64)->nullable()->unique();
            $table->timestamps();

            $table->unique(['production_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_members');
        Schema::dropIfExists('productions');
    }
};
