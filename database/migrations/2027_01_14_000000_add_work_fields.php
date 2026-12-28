<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('props', function (Blueprint $table) {
            $table->string('status')->default('to_find')->change();
            $table->string('acquire', 20)->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('cost_cents')->nullable();
            $table->timestamp('orphaned_at')->nullable();
        });

        DB::table('props')->where('status', 'to_make')->update(['status' => 'to_find', 'acquire' => 'make']);
        DB::table('props')->where('status', 'to_arrange')->update(['status' => 'to_find']);

        Schema::table('set_elements', function (Blueprint $table) {
            $table->foreignId('owner_member_id')->nullable()->constrained('production_members')->nullOnDelete();
            $table->string('status', 20)->default('todo');
            $table->string('acquire', 20)->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('cost_cents')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('orphaned_at')->nullable();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->string('department', 20)->nullable();
            $table->string('title');
            $table->string('status', 20);
            $table->foreignId('owner_member_id')->nullable()->constrained('production_members')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->unsignedInteger('cost_cents')->nullable();
            $table->text('note')->nullable();
            // The task stays when whoever wrote it down leaves.
            $table->foreignId('created_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');

        Schema::table('set_elements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_member_id');
            $table->dropColumn(['status', 'acquire', 'due_date', 'cost_cents', 'note', 'orphaned_at']);
        });

        DB::table('props')->where('status', 'to_find')->where('acquire', 'make')->update(['status' => 'to_make']);
        DB::table('props')->whereNotIn('status', ['to_make', 'ready'])->update(['status' => 'to_arrange']);

        Schema::table('props', function (Blueprint $table) {
            $table->string('status')->default('to_arrange')->change();
            $table->dropColumn(['acquire', 'due_date', 'cost_cents', 'orphaned_at']);
        });
    }
};
