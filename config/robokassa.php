<?php

return [
    'login'     => env('ROBOKASSA_LOGIN'),
    'password1' => env('ROBOKASSA_PASSWORD1'),
    'password2' => env('ROBOKASSA_PASSWORD2'),
    'test_mode' => env('ROBOKASSA_TEST', 1),

    'success_url' => env('ROBOKASSA_SUCCESS_URL'),
    'fail_url'    => env('ROBOKASSA_FAIL_URL'),

    'base_url' => 'https://auth.robokassa.kz/Merchant/Index.aspx',
    'test' => [
        'login' => env('ROBOKASSA_TEST_LOGIN'),
        'password1' => env('ROBOKASSA_TEST_PASSWORD1'),
        'password2' => env('ROBOKASSA_TEST_PASSWORD2'),
        'base_url' => 'https://auth.robokassa.kz/Merchant/Index.aspx',
    ],
];