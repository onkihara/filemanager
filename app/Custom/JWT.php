<?php
namespace App\Custom;

use Illuminate\Http\Request;
use Firebase\JWT\JWT as FirebaseJWT;

class JWT
{

    
    /**
     * Returns Token-String from Header or Query-Params or null if none found
     */
    static public function retreiveToken(Request $request) : string|null
    {
        // Bearer-Token in Header?
        $token = @$request->header('Authorization');
        if ( ! empty($token) && strpos($token, 'Bearer') === 0) {
            $token = explode(' ',$token);
            return $token[1] ?? null;
        }

        // token as url-params
        if (isset($request['token'])) {
            return $request['token'];
        }
        if (isset($request['jwt'])) {
            return $request['jwt'];
        }

        return null;
    }



    /**
     * Decodes the token
     */
    static public function decode(string $token) : object
    {
        FirebaseJWT::$leeway = config('auth.jwt_leeway');
        $result = FirebaseJWT::decode($token,config('auth.api.v1.secret'),[config('auth.api.v1.algo')]);
        return $result;
    }




    /**
     * Retreives and decodes the token
     */
    static public function process(Request $request) : object
    {
        $token = static::retreiveToken($request);
        return static::decode($token);
    }

}
