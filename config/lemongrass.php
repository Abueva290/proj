<?php

return [
    'branch_name' => env('BRANCH_NAME', 'Lemongrass Buffet - Main Branch'),

    'timezone' => env('LEMONGRASS_TIMEZONE', 'Asia/Manila'),

    // Password given to the starting accounts when the database is first seeded.
    'seed_password' => env('SEED_PASSWORD', 'password'),

    'extra_controller_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('CONTROLLER_NOTIFY_EMAILS', ''))))),
];
