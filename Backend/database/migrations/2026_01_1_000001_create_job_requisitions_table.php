<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::create('job_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->enum('status', ['Draft', 'Pending Approval', 'Live', 'Closed', 'Archived'])->default('Draft');
            $table->decimal('total_weight', 5, 2)->default(0);
            $table->integer('version_number')->default(1);
            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('job_requisitions');
    }
};
