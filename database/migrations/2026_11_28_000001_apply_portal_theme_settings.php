<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Portal look: near-black sidebar, white header, light canvas.
 *
 * A setting is only changed while it still holds the factory default or the
 * value set by the previous theme migration (2026_11_27_000001), so anything
 * an admin customised is left alone. Upgrade-safe: literal names, DB::table().
 */
return new class () extends Migration {
    /** option_name => [replaceable values, new value] */
    private const THEME = [
        'theme_primary_color' => [['#635bff', '#635BFF', '#9c6b22'], '#1f2433'],
        'theme_secondary_color' => [['#1f2937', '#2b1f16'], '#1b1b1f'],
        'sidebar_bg_lite' => [['#FFFFFF', '#ffffff', '#fff', '#2b1f16'], '#1b1b1f'],
        'sidebar_bg_dark' => [['#171f2e', '#1c140e'], '#141417'],
        'sidebar_text_lite' => [['#090909', '#000000', '#f1e6d2'], '#f3f4f6'],
        'sidebar_text_dark' => [['#ffffff', '#FFFFFF', '#f1e6d2'], '#f3f4f6'],
        'navbar_bg_lite' => [['#FFFFFF', '#ffffff', '#fff', '#2b1f16'], '#ffffff'],
        'navbar_bg_dark' => [['#171f2e', '#1c140e'], '#1b1b1f'],
        'navbar_text_lite' => [['#090909', '#000000', '#f1e6d2'], '#1f2937'],
        'navbar_text_dark' => [['#ffffff', '#FFFFFF', '#f1e6d2'], '#f3f4f6'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        foreach (self::THEME as $name => [$replaceable, $value]) {
            $current = DB::table('settings')->where('option_name', $name)->value('option_value');

            if ($current !== null && $current !== '' && ! in_array($current, $replaceable, true)) {
                continue;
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

        foreach (self::THEME as $name => [$replaceable, $value]) {
            DB::table('settings')
                ->where('option_name', $name)
                ->where('option_value', $value)
                ->update(['option_value' => end($replaceable), 'updated_at' => now()]);
        }
    }
};
