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

    'face_recognition' => [
        'url' => env('FACE_RECOGNITION_URL', 'http://localhost:8001'),
        'timeout' => env('FACE_RECOGNITION_TIMEOUT', 3),
        'retries' => env('FACE_RECOGNITION_RETRIES', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Africa's Talking — SMS
    |--------------------------------------------------------------------------
    | Inscrivez-vous sur https://africastalking.com
    | Clés en sandbox disponibles gratuitement pour les tests.
    |
    | Variables .env à ajouter :
    |   AT_API_KEY=xxxx
    |   AT_USERNAME=sandbox   (ou votre username de production)
    |   AT_SENDER_ID=FacePass (optionnel)
    */
    'africastalking' => [
        'api_key'   => env('AT_API_KEY'),
        'username'  => env('AT_USERNAME', 'sandbox'),
        'sender_id' => env('AT_SENDER_ID'),
    ],

];
