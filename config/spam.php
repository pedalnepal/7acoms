<?php

/*
 * Bot protection for the public registration and abstract forms.
 * See App\Http\Middleware\BlockFormSpam and the <x-spam-guard /> component.
 */
return [

    // Turn the honeypot + timing checks off (the test suite does, so tests
    // can post straight to the routes without first rendering the form).
    'enabled' => env('SPAM_GUARD_ENABLED', true),

    // Hidden field humans never see. Bots that fill every input fill it too.
    'honeypot_field' => 'website',

    // Encrypted "form rendered at" timestamp.
    'timestamp_field' => '_form_ts',

    // A person cannot fill these forms faster than this. Bots post instantly.
    'min_seconds' => env('SPAM_GUARD_MIN_SECONDS', 4),

    // A page left open longer than this must be reloaded before submitting.
    'max_seconds' => env('SPAM_GUARD_MAX_SECONDS', 60 * 60 * 12),

    // Submissions per IP address for the public forms (validation failures count too).
    'per_minute' => 5,
    'per_day'    => 40,
];
