<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A question the reader asks in the middle of a quiz, and Ibid's answer to it.
        Schema::table('turns', fn (Blueprint $table) => $table->boolean('aside')->default(false));
    }

    public function down(): void
    {
        Schema::table('turns', fn (Blueprint $table) => $table->dropColumn('aside'));
    }
};
