<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class ShareErrorsToInertia
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response|RedirectResponse)  $next
     * @return Response|RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        Inertia::share([
            'errors' => function () {
                return Session::get('errors')
                    ? Session::get('errors')->getBag('default')->toArray()
                    : (object) [];
            },
            'toast' => function () {
                return [
                    'message' => Session::get('toast_message'),
                    'type' => Session::get('toast_type', 'info'),
                ];
            },
        ]);

        return $next($request);
    }
}
