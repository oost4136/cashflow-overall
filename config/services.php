<?php

return [

    'kuda' => [
        'url'               => env('KUDA_API_URL', 'https://kuda-openapi.kuda.com/v2.1'),
        'email'             => env('KUDA_EMAIL'),
        'api_key'           => env('KUDA_API_KEY'),
        'webhook_username'  => env('KUDA_WEBHOOK_USERNAME'),
        'webhook_password'  => env('KUDA_WEBHOOK_PASSWORD'),
        'webhook_secret'    => env('KUDA_WEBHOOK_SECRET'),
    ],

    'bvn' => [
        'allow_mock' => env('BVN_ALLOW_MOCK', false),
    ],

    'brevo' => [
        'key' => env('BREVO_API_KEY'),
    ],

    'vapid' => [
        'public_key'  => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'email'       => env('VAPID_EMAIL', 'mailto:admin@cashflow.oyinoost.com.ng'),
    ],

    'fcm' => [
        'credentials_path' => env('FCM_CREDENTIALS_PATH'),
        'project_id'       => env('FCM_PROJECT_ID'),
        'client_email'     => env('FCM_CLIENT_EMAIL'),
        'private_key'      => env('FCM_PRIVATE_KEY'),
    ],

];
