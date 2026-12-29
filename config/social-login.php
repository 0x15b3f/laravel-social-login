<?php

return [

    /*
     * Everything about the providers lives in this JSON file: which ones are
     * on, their credentials, their endpoints and how their payload maps to a
     * user. Edit the file, clear the config cache, done.
     */
    'path' => env('SOCIAL_LOGIN_FILE', config_path('social-login.json')),

    'cache' => env('SOCIAL_LOGIN_CACHE', true),
];
