<?php
// config/services.php — tambahkan bagian 'firebase' ke file yang sudah ada

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'mailgun' => [
        'domain'   => env('MAILGUN_DOMAIN'),
        'secret'   => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme'   => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key'    => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // ── Firebase / FCM ───────────────────────────────────────────────────────
    'firebase' => [
        'project_id'      => env('FIREBASE_PROJECT_ID'),
        'credentials'     => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),
    ],

];