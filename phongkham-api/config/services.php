<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'otp_sms' => [
        'driver' => env('SMS_DRIVER', ''),
        'api_key' => env('SMS_API_KEY', ''),
        'device_id' => env('SMS_DEVICE_ID', ''),
        'secret' => env('SMS_SECRET_KEY', ''),
        'endpoint' => env('SMS_ENDPOINT', ''),
        'sender' => env('SMS_SENDER', 'MEDICORE'),
        'twilio_sid' => env('TWILIO_ACCOUNT_SID', ''),
        'twilio_token' => env('TWILIO_AUTH_TOKEN', ''),
        'twilio_from' => env('TWILIO_FROM_NUMBER', ''),
        'twilio_messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID', ''),
    ],

    'payos' => [
        'client_id' => env('PAYOS_CLIENT_ID', ''),
        'api_key' => env('PAYOS_API_KEY', ''),
        'checksum_key' => env('PAYOS_CHECKSUM_KEY', ''),
        'api_url' => env('PAYOS_API_URL', 'https://api-merchant.payos.vn'),
        'return_url' => env('PAYOS_RETURN_URL', ''),
        'cancel_url' => env('PAYOS_CANCEL_URL', ''),
    ],

    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID', 'medicore-83d2b'),
        'web_api_key' => env('FIREBASE_WEB_API_KEY', 'AIzaSyDbIBJbjcPraIqC-qgrtGDmAizCNRFFO9s'),
    ],

    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME', ''),
        'api_key' => env('CLOUDINARY_API_KEY', ''),
        'api_secret' => env('CLOUDINARY_API_SECRET', ''),
        'folder' => env('CLOUDINARY_FOLDER', 'medicore'),
    ],

];
