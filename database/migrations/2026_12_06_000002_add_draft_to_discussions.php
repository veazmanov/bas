<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the reader has typed but not sent yet, saved as they type.
        Schema::table('discussions', fn (Blueprint $table) => $table->text('draft')->nullable());
    }

    public function down(): void
    {
        Schema::table('discussions', fn (Blueprint $table) => $table->dropColumn('draft'));
    }
};
