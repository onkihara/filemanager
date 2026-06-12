<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Exceptions\AuthorizationException;
use App\Custom\JWT as Token;

class Jwt
{
    /**
     * Handle an incoming request and validates jwt-token
     */
    public function handle(Request $request, Closure $next) : mixed
    {
        $token = Token::retreiveToken($request);

        // no token error
        if ( ! $token) {
            throw new AuthorizationException('Token not Found!');
        }

        // token not valid
        try {
            $payload = Token::decode($token);
        } catch (\Throwable $exception) {
            throw new AuthorizationException($exception->getMessage());
        }

        return $next($request);
    }
}
