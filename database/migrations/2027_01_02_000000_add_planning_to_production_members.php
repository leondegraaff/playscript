<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_members', function (Blueprint $table) {
            $table->boolean('is_department_head')->default(false);
            $table->string('calendar_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('production_members', function (Blueprint $table) {
            $table->dropUnique(['calendar_token']);
            $table->dropColumn(['is_department_head', 'calendar_token']);
        });
    }
};
