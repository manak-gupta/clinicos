<?php

return [
    // Public demo: one-click logins for each role on the sign-in page. Never enable with real data.
    'demo' => (bool) env('CLINICOS_DEMO', false),
    'demo_clinic' => env('CLINICOS_DEMO_CLINIC', 'sunrise-dental'),

    // How far ahead patients can book online.
    'booking_window_days' => (int) env('CLINICOS_BOOKING_WINDOW_DAYS', 30),
];
