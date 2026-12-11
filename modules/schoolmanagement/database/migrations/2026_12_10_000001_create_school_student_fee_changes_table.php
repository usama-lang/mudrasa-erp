<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps a student's previous monthly charge when it changes, so months before
 * the change stay due at the old rate. Also adds the school_fee.set permission
 * for every role that can already collect fees.
 *
 * Upgrade-safe: literal strings, DB::table(), idempotent.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('school_student_fee_changes')) {
            Schema::create('school_student_fee_changes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('school_students')->cascadeOnDelete();
                // First month of the new rate; earlier months use the old_* amounts.
                $table->date('effective_from');
                $table->decimal('old_monthly_fee', 10, 2)->default(0);
                $table->decimal('old_food_charges', 10, 2)->default(0);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestamps();

                $table->unique(['student_id', 'effective_from'], 'school_fee_changes_student_month_unique');
            });
        }

        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        $values = ['name' => 'school_fee.set', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now];
        if (Schema::hasColumn('permissions', 'group_name')) {
            $values['group_name'] = 'school_fee';
        }
        DB::table('permissions')->updateOrInsert(['name' => 'school_fee.set', 'guard_name' => 'web'], $values);

        $setId = DB::table('permissions')->where('name', 'school_fee.set')->where('guard_name', 'web')->value('id');
        $collectId = DB::table('permissions')->where('name', 'school_fee.collect')->where('guard_name', 'web')->value('id');

        foreach (DB::table('role_has_permissions')->where('permission_id', $collectId)->pluck('role_id') as $roleId) {
            DB::table('role_has_permissions')->updateOrInsert(['permission_id' => $setId, 'role_id' => $roleId]);
        }

        try {
            app('cache')->forget('spatie.permission.cache');
        } catch (\Throwable) {
            // rebuilt lazily
        }
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where('name', 'school_fee.set')->value('id');
        if ($id) {
            DB::table('role_has_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }

        Schema::dropIfExists('school_student_fee_changes');
    }
};
