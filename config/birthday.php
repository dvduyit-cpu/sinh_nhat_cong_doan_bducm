<?php
return [
    // Only used to initialize an empty administrator password during deployment.
    'initial_admin_password' => env('BIRTHDAY_ADMIN_PASSWORD'),
    'seed_data_directory' => database_path('seed-data'),
];
