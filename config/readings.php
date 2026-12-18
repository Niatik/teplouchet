<?php

return [
    // Папка, куда сервер приборов кладёт файлы *.csv.gz (devices, nodes, modems, imei, day_readings, hour_readings).
    // Относительный путь считается от корня проекта.
    'import_path' => env('IMPORT_PATH', 'storage/app'),
];
