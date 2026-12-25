<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void { Schema::create('questions', function(Blueprint $table){$table->id();$table->string('question_key',80)->unique();$table->string('category',8)->index();$table->string('subcategory',100)->index();$table->string('difficulty',12);$table->text('prompt');$table->json('stimulus')->nullable();$table->json('options');$table->string('answer_key',1)->nullable();$table->json('weights')->nullable();$table->text('explanation');$table->json('option_explanations')->nullable();$table->text('reference')->nullable();$table->boolean('active')->default(false);$table->string('quality_status',24)->default('draft');$table->timestamps();}); }
 public function down(): void { Schema::dropIfExists('questions'); }
};
