<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('looks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('casting_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->text('makeup_note')->nullable();
            $table->unsignedSmallInteger('makeup_minutes')->nullable()->default(10);
            $table->timestamps();
        });

        Schema::create('look_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('look_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('acquire', 20)->nullable();
            $table->foreignId('owner_member_id')->nullable()->constrained('production_members')->nullOnDelete();
            $table->string('status', 20)->default('to_find');
            $table->date('due_date')->nullable();
            $table->unsignedInteger('cost_cents')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('look_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('look_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->foreignId('uploaded_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamps();
        });

        // Whoever was cast before there were looks.
        DB::table('castings')->join('characters', 'characters.id', '=', 'castings.character_id')
            ->orderBy('castings.id')
            ->select('castings.id', 'characters.production_id')
            ->chunk(500, fn ($castings) => DB::table('looks')->insert($castings->map(fn (object $casting) => [
                'casting_id' => $casting->id,
                'production_id' => $casting->production_id,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all()));
    }

    public function down(): void
    {
        Schema::dropIfExists('look_photos');
        Schema::dropIfExists('look_items');
        Schema::dropIfExists('looks');
    }
};
