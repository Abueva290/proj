<?php

return [
    'branch_name' => env('BRANCH_NAME', 'Lemongrass Buffet - Main Branch'),

    'timezone' => env('LEMONGRASS_TIMEZONE', 'Asia/Manila'),

    'extra_controller_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('CONTROLLER_NOTIFY_EMAILS', ''))))),
];
