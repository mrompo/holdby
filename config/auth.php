<?php

use App\Infrastructure\Access\Person;

return [

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => Person::class,
        ],
    ],

];
