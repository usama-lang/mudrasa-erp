<?php

declare(strict_types=1);

if (! function_exists('bi')) {
    /**
     * Return the Urdu label when the app locale is Urdu, otherwise English.
     * Example: bi('Students') → "طلباء" (ur) or "Students" (en)
     */
    function bi(string $english): string
    {
        static $map = null;

        if ($map === null) {
            $path = __DIR__ . '/../../lang/ur.php';
            $map = file_exists($path) ? require $path : [];
        }

        $urdu = $map[$english] ?? null;

        // Urdu-only when the app runs in Urdu; English everywhere else.
        if (str_starts_with(app()->getLocale(), 'ur')) {
            return $urdu ?: $english;
        }

        return $english;
    }
}
