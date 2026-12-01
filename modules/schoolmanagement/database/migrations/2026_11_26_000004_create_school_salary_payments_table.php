<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('school_salary_payments')) {
            return;
        }

        Schema::create('school_salary_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('school_teachers')->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('school_campuses')->nullOnDelete();
            $table->char('month', 7); // YYYY-MM
            $table->decimal('basic', 10, 2);
            $table->decimal('allowances', 10, 2)->default(0);
            $table->decimal('deductions', 10, 2)->default(0);
            $table->decimal('net', 10, 2);
            $table->date('paid_on');
            $table->string('method', 30)->default('cash');
            $table->string('remarks', 255)->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['teacher_id', 'month'], 'school_salary_unique_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_salary_payments');
    }
};
