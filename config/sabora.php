<?php

return [
    'reactivation_days' => env('SABORA_REACTIVATION_DAYS', 45),
    'allow_demo_seed' => (bool) env('SABORA_ALLOW_DEMO_SEED', false),
    'business_day_cutoff' => env('SABORA_BUSINESS_DAY_CUTOFF', '04:00'),
];
