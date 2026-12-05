<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // What this user has spent on the server's (Victor's) key, in USD.
            $table->decimal('server_spend_usd', 10, 6)->default(0);
        });

        Schema::table('turns', function (Blueprint $table) {
            $table->string('key_source')->nullable(); // 'server' | 'user'
            $table->decimal('cost_usd', 10, 6)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('turns', function (Blueprint $table) {
            $table->dropColumn(['key_source', 'cost_usd']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('server_spend_usd');
        });
    }
};
