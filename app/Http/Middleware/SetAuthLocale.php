<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Auth screens live outside the localized route group, so pick their language
 * from ?lang=, then the session (shared with LaravelLocalization), defaulting to Arabic.
 */
class SetAuthLocale
{
    private const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $lang = $request->query('lang');

        if (in_array($lang, self::SUPPORTED, true)) {
            $request->session()->put('locale', $lang);
        }

        $locale = $request->session()->get('locale');
        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'ar');

        return $next($request);
    }
}
