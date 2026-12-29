<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('task_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('task_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('task_period_id')->nullable()->constrained()->nullOnDelete();
            $table->text('instructions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_group_id');
            $table->dropConstrainedForeignId('task_period_id');
            $table->dropColumn('instructions');
        });
        Schema::dropIfExists('task_periods');
        Schema::dropIfExists('task_groups');
    }
};
