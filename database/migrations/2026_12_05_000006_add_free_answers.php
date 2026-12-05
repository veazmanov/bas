<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discussions', function (Blueprint $table) {
            $table->string('mode')->default('choice')->after('level');
        });
        Schema::table('turns', function (Blueprint $table) {
            // Bas's assessment of a free answer: right, partly or wrong.
            $table->string('verdict')->nullable()->after('correct');
        });
    }

    public function down(): void
    {
        Schema::table('discussions', fn (Blueprint $table) => $table->dropColumn('mode'));
        Schema::table('turns', fn (Blueprint $table) => $table->dropColumn('verdict'));
    }
};
