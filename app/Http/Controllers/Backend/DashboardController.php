<?php

declare(strict_types=1);

namespace App\Http\Controllers\Backend;

use App\Enums\Hooks\AdminFilterHook;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\User;
use App\Services\Charts\PostChartService;
use App\Services\Charts\UserChartService;
use App\Services\LanguageService;
use App\Services\MenuService\AdminMenuService;
use App\Support\Facades\Hook;
use Illuminate\Contracts\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __construct(
        private readonly UserChartService $userChartService,
        private readonly LanguageService $languageService,
        private readonly PostChartService $postChartService,
        private readonly AdminMenuService $menuService
    ) {
    }

    public function index()
    {
        $user = auth()->user();

        // Day-to-day staff land on the simple tile home; only a Superadmin
        // with dashboard access sees the full CMS dashboard.
        if (! $user->isSuperadmin() || $user->cannot('viewDashboard', User::class)) {
            return $this->home();
        }

        return view(
            'backend.pages.dashboard.index',
            [
                'total_users' => number_format(User::count()),
                'total_posts' => number_format(Post::count()),
                'total_roles' => number_format(Role::count()),
                'total_permissions' => number_format(Permission::count()),
                'languages' => [
                    'total' => number_format(count($this->languageService->getLanguages())),
                    'active' => number_format(count($this->languageService->getActiveLanguages())),
                ],
                'user_growth_data' => $this->userChartService->getUserGrowthData(
                    request()->get('chart_filter_period', 'last_6_months')
                )->getData(true),
                'user_history_data' => $this->userChartService->getUserHistoryData(),
                'post_stats' => $this->postChartService->getPostActivityData(
                    request()->get('post_chart_filter_period', 'last_6_months')
                ),
                'breadcrumbs' => [
                    'title' => __('Dashboard'),
                    'show_home' => false,
                    'show_current' => false,
                ],
            ]
        );
    }

    /**
     * Tile home screen: large buttons for every section the user may open,
     * plus stat cards contributed by modules through ADMIN_HOME_STATS.
     */
    public function home(): View
    {
        $stats = array_values(array_filter(
            (array) Hook::applyFilters(AdminFilterHook::ADMIN_HOME_STATS, []),
            fn ($card) => is_array($card) && isset($card['label'], $card['value'])
        ));

        return view('backend.pages.dashboard.home', [
            'sections' => $this->menuService->getHomeTiles(),
            'stats' => $stats,
            'dates' => $this->todayLabels(),
            'breadcrumbs' => [
                'title' => __('Home'),
                'show_home' => false,
                'show_current' => false,
            ],
        ]);
    }

    /**
     * Today's date in the app locale, plus the Hijri date when intl is available.
     *
     * @return array{gregorian: string, hijri: ?string}
     */
    private function todayLabels(): array
    {
        $now = now(config('settings.timezone') ?: config('app.timezone'));
        $locale = str_replace('-', '_', app()->getLocale());

        if (! class_exists(\IntlDateFormatter::class)) {
            return ['gregorian' => $now->format('l, j F Y'), 'hijri' => null];
        }

        $tz = $now->getTimezone()->getName();
        $gregorian = (new \IntlDateFormatter($locale, \IntlDateFormatter::FULL, \IntlDateFormatter::NONE, $tz))
            ->format($now->getTimestamp());
        $hijri = (new \IntlDateFormatter(
            $locale . '@calendar=islamic-umalqura',
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            $tz,
            \IntlDateFormatter::TRADITIONAL
        ))->format($now->getTimestamp());

        return ['gregorian' => $gregorian ?: $now->format('l, j F Y'), 'hijri' => $hijri ?: null];
    }
}
