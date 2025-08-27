<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transcriptions', function (Blueprint $table) {
            $table->id();
            $table->string('audio_file_name')->nullable();
            $table->string('audio_file_path')->nullable();
            $table->string('srt_file_name')->nullable();
            $table->string('srt_file_path')->nullable();
            $table->unsignedBigInteger('created_at')->nullable();
            $table->unsignedBigInteger('processing_started_at')->nullable();
            $table->unsignedBigInteger('modified_at')->nullable();
            $table->tinyInteger('processed')->default(0); // 0: unprocessed, 1: processing, 2: done failed=0
            $table->string('project_id');
            $table->integer('user_id')->default(1);
            $table->index('processed');
            $table->string('summary_text')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transcriptions');
    }
};
