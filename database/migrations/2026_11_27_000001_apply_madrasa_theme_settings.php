<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Switch the admin theme to the espresso + gold madrasa palette.
 *
 * Only settings that still hold the original factory default are changed,
 * so anything an admin has already customised is left alone.
 * Upgrade-safe: literal option names, DB::table() writes.
 */
return new class () extends Migration {
    /** option_name => [factory default(s), new value] */
    private const THEME = [
        'theme_primary_color' => [['#635bff', '#635BFF'], '#9c6b22'],
        'theme_secondary_color' => [['#1f2937'], '#2b1f16'],
        'sidebar_bg_lite' => [['#FFFFFF', '#ffffff', '#fff'], '#2b1f16'],
        'sidebar_bg_dark' => [['#171f2e'], '#1c140e'],
        'sidebar_text_lite' => [['#090909', '#000000'], '#f1e6d2'],
        'sidebar_text_dark' => [['#ffffff', '#FFFFFF'], '#f1e6d2'],
        'navbar_bg_lite' => [['#FFFFFF', '#ffffff', '#fff'], '#2b1f16'],
        'navbar_bg_dark' => [['#171f2e'], '#1c140e'],
        'navbar_text_lite' => [['#090909', '#000000'], '#f1e6d2'],
        'navbar_text_dark' => [['#ffffff', '#FFFFFF'], '#f1e6d2'],
        'app_name' => [['Lara Dashboard', 'Laravel'], 'مدرسہ مینجمنٹ سسٹم'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        foreach (self::THEME as $name => [$defaults, $value]) {
            $current = DB::table('settings')->where('option_name', $name)->value('option_value');

            if ($current !== null && $current !== '' && ! in_array($current, $defaults, true)) {
                continue; // customised by the admin — keep it
            }

            DB::table('settings')->updateOrInsert(
                ['option_name' => $name],
                ['option_value' => $value, 'autoload' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        foreach (self::THEME as $name => [$defaults, $value]) {
            DB::table('settings')
                ->where('option_name', $name)
                ->where('option_value', $value)
                ->update(['option_value' => $defaults[0], 'updated_at' => now()]);
        }
    }
};
