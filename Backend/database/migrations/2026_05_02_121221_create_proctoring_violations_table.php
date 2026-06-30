<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('proctoring_violations');
        Schema::create('proctoring_violations', function (Blueprint $table) {
            $table->uuid('violationId')->primary();
            $table->unsignedBigInteger('assessmentId');

            $table->foreignUuid('candidateId')
                ->references('userId')
                ->on('users')
                ->onDelete('cascade');

            $table->string('type');

            $table->integer('duration_seconds')->default(0);
            $table->integer('violation_count')->default(1);
            $table->boolean('is_flagged')->default(true);

            $table->dateTime('occurred_at')->useCurrent();
            $table->timestamps();

            $table->foreign('assessmentId')
                ->references('id')
                ->on('assessments')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proctoring_violations');
    }
};