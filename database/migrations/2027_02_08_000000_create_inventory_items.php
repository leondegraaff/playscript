<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('storage_places', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            // Who opens the door. Never in a message, a count or the search.
            $table->string('contact_name', 100)->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('contact_note')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('storage_spots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('storage_place_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 20);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('width_mm')->nullable();
            $table->unsignedInteger('height_mm')->nullable();
            $table->unsignedInteger('depth_mm')->nullable();
            $table->string('size', 50)->nullable();
            $table->string('transport')->nullable();
            $table->foreignId('storage_place_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('storage_spot_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('needs_repair')->default(false);
            $table->string('state_note')->nullable();
            $table->string('lender_name', 100)->nullable();
            $table->string('lender_phone', 50)->nullable();
            $table->date('return_by')->nullable();
            $table->string('keywords', 500)->nullable();
            $table->text('note')->nullable();
            // An index in small letters, made from the other fields.
            $table->text('search_text');
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['inventory_id', 'removed_at', 'name']);
        });

        Schema::create('inventory_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_photos');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('storage_spots');
        Schema::dropIfExists('storage_places');
    }
};
