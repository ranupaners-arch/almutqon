<?php

return [
    'notifications' => [
        'email_enabled' => (bool) env('NOTIFICATIONS_EMAIL_ENABLED', false),
        'whatsapp_enabled' => (bool) env('NOTIFICATIONS_WHATSAPP_ENABLED', false),
    ],
    'google_oauth' => [
        'enabled' => (bool) env('GOOGLE_OAUTH_ENABLED', false),
    ],
];
