<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'portfolios' => $user ? $user->portfolios()->select('id', 'name', 'is_default', 'balance', 'currency', 'display_timezone')->get() : collect(),
            'currentPortfolio' => $user ? $user->portfolios()->where('is_default', true)->first() : null,
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],

            // ─── MT5 Global Data Source ───────────────────────────────────────
            // Tersedia di seluruh halaman via $page.props.mt5 / useMt5()
            // Diisi hanya ketika user login; null jika belum terkoneksi MT5.
            'mt5' => $user ? function () {
                return mq5()->currentPayload();
            } : null,

            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
                'info' => $request->session()->get('info'),
            ],
        ];
    }
}
