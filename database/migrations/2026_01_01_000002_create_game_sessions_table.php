<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void { Schema::create('game_sessions',function(Blueprint $table){$table->uuid('id')->primary();$table->string('mode',16);$table->string('threshold_type',32)->default('umum');$table->string('status',16)->default('active');$table->json('question_ids');$table->json('answers')->nullable();$table->timestamp('started_at');$table->timestamp('deadline_at')->nullable();$table->timestamp('finished_at')->nullable();$table->unsignedInteger('time_limit_seconds')->nullable();$table->json('result')->nullable();$table->timestamps();$table->index(['status','deadline_at']);}); }
 public function down(): void { Schema::dropIfExists('game_sessions'); }
};
