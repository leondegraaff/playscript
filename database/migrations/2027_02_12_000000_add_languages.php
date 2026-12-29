<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whoever was here already keeps what they read: the language of the
     * installation.
     */
    public function up(): void
    {
        $language = in_array(config('app.locale'), ['nl', 'en', 'de', 'fr', 'es', 'it'], true) ? config('app.locale') : 'nl';

        Schema::table('users', fn (Blueprint $table) => $table->string('language', 5)->default($language));
        Schema::table('productions', fn (Blueprint $table) => $table->string('language', 5)->default($language));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('language'));
        Schema::table('productions', fn (Blueprint $table) => $table->dropColumn('language'));
    }
};
