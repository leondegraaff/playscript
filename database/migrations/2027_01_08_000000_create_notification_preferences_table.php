<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->boolean('email');
            $table->boolean('push');
            $table->timestamps();

            $table->unique(['user_id', 'type']);
        });

        // What changed before there were messages is no news any more.
        DB::table('event_changes')->whereNull('notified_at')->update(['notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
