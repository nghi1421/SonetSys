<?php

declare(strict_types=1);

return [

    'seed' => (bool) env('SEED_DEMO_DATA', false),

    'admin_password' => env('ADMIN_PASSWORD'),

    'user' => [
        'email' => env('DEMO_USER_EMAIL', 'demo@sonetsys.test'),
        'password' => env('DEMO_USER_PASSWORD', 'demo1234'),
    ],

];
