<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('assessments');

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('candidate_id')
                ->references('userId')
                ->on('users')
                ->onDelete('cascade');

            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->integer('total_score')->default(0);
            $table->string('status')->default('in_progress'); // progress, completed, expired, flagged

            $table->integer('violation_count')->default(0);
            $table->boolean('is_flagged')->default(false);

            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};