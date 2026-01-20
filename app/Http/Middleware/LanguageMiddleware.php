<?php

namespace App\Http\Middleware;
use App;
use Closure;
use Illuminate\Http\Request;

class LanguageMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->hasHeader('lang')) {
             $language = $request->header('lang');

            // Validate and set the application locale if it's supported
            if (in_array($language, ['en', 'ar'])) {
                App::setLocale($language);
            } else {
                App::setLocale('en');
            }
        }
        return $next($request);
    }
}
