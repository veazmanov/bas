<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Discussions started by the free-text version of Bas can't continue with set answers: close them. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('discussions')
            ->whereNull('finished_at')
            ->whereIn('id', DB::table('turns')->where('role', 'bas')->whereNull('options')->select('discussion_id'))
            ->update(['finished_at' => now()]);
    }

    public function down(): void {}
};
