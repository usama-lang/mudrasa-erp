<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('school_hifz_records')) {
            return;
        }

        Schema::create('school_hifz_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('school_students')->cascadeOnDelete();
            $table->date('date');
            $table->string('sabaq', 255)->nullable();   // new lesson
            $table->string('sabqi', 255)->nullable();   // recent revision
            $table->string('manzil', 255)->nullable();  // older revision
            $table->string('quality', 20)->nullable();  // excellent | good | average | weak
            $table->string('remarks', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'date'], 'school_hifz_unique_day');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_hifz_records');
    }
};
