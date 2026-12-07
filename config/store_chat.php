<?php

return [
    'enabled' => (bool) env('STORE_CHAT_ENABLED', false),
    'key' => env('GEMINI_API_KEY'),
    'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    'daily_limit' => (int) env('STORE_CHAT_DAILY_LIMIT', 300),
];
