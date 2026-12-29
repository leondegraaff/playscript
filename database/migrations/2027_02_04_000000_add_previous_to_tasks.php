<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('previous_owner')->nullable();
            $table->foreignId('previous_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('previous_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_user_id');
            $table->dropColumn(['previous_owner', 'previous_note']);
        });
    }
};
