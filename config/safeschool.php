<?php

return [
    'display_timezone' => 'Europe/Warsaw',
    'invitation_ttl_hours' => 24,
    'session_absolute_hours' => 12,
    'session_idle_minutes' => 30,
    'incidents_per_page' => 25,
    'attachments' => [
        'max_files' => 3,
        'max_kb' => 5120,
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'disk' => 'private',
    ],
    'outbox_backoff' => [30, 120, 600],
    'poll_seconds' => 30,
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@example.invalid'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],
];
