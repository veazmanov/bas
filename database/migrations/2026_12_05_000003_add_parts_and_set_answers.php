<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discussions', function (Blueprint $table) {
            $table->string('part')->default('terms'); // 'terms' | 'arguments'
        });

        Schema::table('turns', function (Blueprint $table) {
            // bas: [{text, correct, feedback, citations: [{page, quote, verified}]}]
            $table->json('options')->nullable();
            // student: index into the previous bas turn's options, and whether it was right
            $table->unsignedTinyInteger('choice')->nullable();
            $table->boolean('correct')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('turns', function (Blueprint $table) {
            $table->dropColumn(['options', 'choice', 'correct']);
        });
        Schema::table('discussions', function (Blueprint $table) {
            $table->dropColumn('part');
        });
    }
};
