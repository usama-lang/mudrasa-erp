<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('school_attendances')) {
            return;
        }

        Schema::create('school_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campus_id')->nullable()->constrained('school_campuses')->nullOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->date('date');
            $table->string('attendee_type', 20); // student | teacher
            $table->unsignedBigInteger('attendee_id');
            $table->string('status', 10); // present | absent | leave | late
            $table->string('remarks', 255)->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['date', 'attendee_type', 'attendee_id'], 'school_attendance_unique_day');
            $table->index(['attendee_type', 'class_id', 'date'], 'school_attendance_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_attendances');
    }
};
