<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AuthSimple
{
    /**
     * Handle an incoming request and validates the session auth
     */
    public function handle(Request $request, Closure $next) : mixed
    {
        if (session()->has('accesstoken')) {
            return $next($request);
        }

        // store request params
        $request->session()->put('request',$request->all());

        return redirect()->route('login');
    }
}
