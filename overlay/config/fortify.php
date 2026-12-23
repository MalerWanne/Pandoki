<?php
use Laravel\Fortify\Features;
return [
    'guard' => 'web', 'passwords' => 'users',
    'username' => 'email', 'email' => 'email', 'lowercase_usernames' => true,
    'home' => '/dashboard', 'prefix' => '', 'domain' => null,
    'middleware' => ['web', \App\Http\Middleware\SecureTransport::class],
    'limiters' => ['login' => 'login'],
    'views' => true,
    'features' => array_values(array_filter([
        env('PANDOKI_REGISTRATION_OPEN', false) ? Features::registration() : null,
    ])),
];
