<?php

return [
    /*
     | Password for the invented demo logins. Used only by DemoSeeder, which
     | refuses to run outside the local and testing environments.
     */
    'demo_password' => env('DEMO_USER_PASSWORD'),

    // Super Admins and Admins must use two-factor login. Only a development PC can turn this off.
    'require_two_factor' => env('APP_ENV', 'production') === 'production' || env('REQUIRE_TWO_FACTOR', true),

    'locales' => ['ms', 'en'],
];
