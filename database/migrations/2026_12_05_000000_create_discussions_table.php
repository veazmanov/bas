<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reading_slug')->index();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained()->cascadeOnDelete();
            // 'student' = the user's answer; 'bas' = Bas's response + next question
            $table->string('role');
            // student: the answer text. bas: the feedback on the previous answer (may be empty on the opening turn)
            $table->text('body')->nullable();
            // bas only: the question asked at the end of this turn
            $table->text('question')->nullable();
            // bas only: [{page, quote, verified}]
            $table->json('citations')->nullable();
            // bas only: the API's content blocks, replayed verbatim on later turns
            $table->json('content_blocks')->nullable();
            $table->json('usage')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('turns');
        Schema::dropIfExists('discussions');
    }
};
