<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free credit spent by deleted accounts, keyed by a keyed hash of the email
 * (no address is kept), so deleting and signing up again doesn't reset it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spent_credits', function (Blueprint $table) {
            $table->id();
            $table->string('email_hash', 64)->unique();
            $table->decimal('server_spend_usd', 10, 6)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spent_credits');
    }
};
