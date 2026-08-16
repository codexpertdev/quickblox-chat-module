<?php

return [
    'app_id' => env('QB_APP_ID'),
    'auth_key' => env('QB_AUTH_KEY'),
    'auth_secret' => env('QB_AUTH_SECRET'),
    'account_key' => env('QB_ACCOUNT_KEY'),
    'api_endpoint' => env('QB_API_ENDPOINT', 'https://api.quickblox.com'),
    'chat_endpoint' => env('QB_CHAT_ENDPOINT', 'wss://chat.quickblox.com'),
];