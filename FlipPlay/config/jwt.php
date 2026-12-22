<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Signing Secret
    |--------------------------------------------------------------------------
    |
    | Secret key used to sign and verify HS256 JSON Web Tokens.
    | Falls back to APP_KEY if JWT_SECRET is not explicitly set.
    |
    */
    'secret' => env('JWT_SECRET', env('APP_KEY', 'flipplay-default-jwt-secret-key-change-me')),

    /*
    |--------------------------------------------------------------------------
    | JWT Time-To-Live (Minutes)
    |--------------------------------------------------------------------------
    |
    | Duration in minutes before an issued JWT expires.
    |
    */
    'ttl' => (int) env('JWT_TTL', 60),

    /*
    |--------------------------------------------------------------------------
    | JWT Signing Algorithm
    |--------------------------------------------------------------------------
    */
    'algo' => 'HS256',

    /*
    |--------------------------------------------------------------------------
    | Token Issuer
    |--------------------------------------------------------------------------
    */
    'issuer' => env('APP_URL', 'http://localhost:8000'),
];
