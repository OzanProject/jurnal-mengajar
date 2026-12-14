<?php

return [
    'provider' => env('WA_GATEWAY_PROVIDER', 'fonnte'),
    'url' => env('WA_GATEWAY_URL', 'https://api.fonnte.com/send'),
    'token' => env('WA_GATEWAY_TOKEN', ''),
];
