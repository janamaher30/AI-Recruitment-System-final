<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('candidate_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_id');
            $table->string('skill_name');
            $table->integer('score')->default(0);
            $table->boolean('is_gap')->default(false);
            $table->string('impact_level')->nullable();
            $table->string('interviewer_name')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('candidate_reviews');
    }
};
