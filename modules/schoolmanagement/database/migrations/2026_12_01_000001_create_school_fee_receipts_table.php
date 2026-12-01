<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fee receipts: one receipt per counter transaction, covering one or more
 * monthly fee lines (school_fee_payments). Also allows paying the rest of a
 * partly-paid month later (drops the one-row-per-month rule).
 *
 * Upgrade-safe: guarded, idempotent, DB::table() for the backfill.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('school_fee_receipts')) {
            Schema::create('school_fee_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_no', 30)->unique();
                $table->foreignId('student_id')->constrained('school_students')->cascadeOnDelete();
                $table->foreignId('campus_id')->nullable()->constrained('school_campuses')->nullOnDelete();
                $table->decimal('total_due', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('amount_paid', 12, 2)->default(0);
                $table->date('payment_date');
                $table->string('payment_method', 20)->default('cash');
                $table->text('notes')->nullable();
                $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('cancel_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['student_id', 'payment_date']);
                $table->index('payment_date');
            });
        }

        Schema::table('school_fee_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('school_fee_payments', 'receipt_id')) {
                $table->foreignId('receipt_id')->nullable()->after('id')->constrained('school_fee_receipts')->cascadeOnDelete();
            }
            if (! Schema::hasColumn('school_fee_payments', 'month_due')) {
                $table->decimal('month_due', 10, 2)->nullable()->after('food_charges');
            }
        });

        // A month may now have several lines (part payment, then the rest).
        if (Schema::hasIndex('school_fee_payments', 'school_fee_student_month_unique')) {
            Schema::table('school_fee_payments', fn (Blueprint $table) => $table->dropUnique('school_fee_student_month_unique'));
        }
        // Lines carry their receipt's number, so it is no longer unique per line.
        if (Schema::hasIndex('school_fee_payments', 'school_fee_payments_receipt_no_unique')) {
            Schema::table('school_fee_payments', fn (Blueprint $table) => $table->dropUnique('school_fee_payments_receipt_no_unique'));
        }

        $this->backfillReceipts();
    }

    /**
     * Give every existing payment line its own receipt, keeping its number.
     */
    private function backfillReceipts(): void
    {
        DB::table('school_fee_payments')->whereNull('receipt_id')->orderBy('id')->chunkById(200, function ($lines) {
            foreach ($lines as $line) {
                $due = (float) $line->monthly_fee + (float) ($line->food_charges ?? 0);
                $receiptNo = $line->receipt_no ?: ('RCP-OLD-' . $line->id);
                $now = now();

                $receiptId = DB::table('school_fee_receipts')->where('receipt_no', $receiptNo)->value('id')
                    ?? DB::table('school_fee_receipts')->insertGetId([
                        'receipt_no' => $receiptNo,
                        'student_id' => $line->student_id,
                        'campus_id' => $line->campus_id,
                        'total_due' => $due,
                        'discount' => $line->discount ?? 0,
                        'amount_paid' => $line->amount_paid ?? 0,
                        'payment_date' => $line->payment_date,
                        'payment_method' => $line->payment_method ?: 'cash',
                        'notes' => $line->notes,
                        'collected_by' => $line->collected_by,
                        'created_at' => $line->created_at ?? $now,
                        'updated_at' => $now,
                    ]);

                DB::table('school_fee_payments')->where('id', $line->id)->update([
                    'receipt_id' => $receiptId,
                    'month_due' => $line->month_due ?? $due,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_fee_payments', function (Blueprint $table) {
            if (Schema::hasColumn('school_fee_payments', 'receipt_id')) {
                $table->dropConstrainedForeignId('receipt_id');
            }
            if (Schema::hasColumn('school_fee_payments', 'month_due')) {
                $table->dropColumn('month_due');
            }
        });

        Schema::dropIfExists('school_fee_receipts');
    }
};
