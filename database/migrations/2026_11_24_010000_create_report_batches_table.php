<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk "download all reports for this class" jobs: one row per request,
 * holding the queue status and the finished PDF path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('queued'); // queued, ready, failed
            $table->string('file_path')->nullable();
            $table->timestamps();

            $table->index(['term_id', 'school_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_batches');
    }
};
