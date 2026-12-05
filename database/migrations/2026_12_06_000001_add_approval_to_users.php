<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable()->after('email_verified_at');
            $table->timestamp('declined_at')->nullable()->after('approved_at');
        });

        // Everyone who already has an account keeps it.
        DB::table('users')->update(['approved_at' => DB::raw('coalesce(email_verified_at, created_at)')]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['approved_at', 'declined_at']));
    }
};
