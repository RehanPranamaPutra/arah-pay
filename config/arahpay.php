<?php

return [

    /*
    | Akun admin awal, dibuat sekali oleh AdminAccountSeeder. Isi di .env, jangan di kode.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'username' => env('ADMIN_USERNAME', 'admin'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
