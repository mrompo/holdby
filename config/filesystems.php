<?php

return [

    'disks' => [
        // Sin «serve»: Laravel publicaría rutas para estos archivos, y HoldBy no guarda ninguno.
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],
    ],

];
