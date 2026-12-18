# Teplouchet

Показания теплосчётчиков, PDF-отчёты и админка. Laravel 13, PHP 8.5, MariaDB.

## Запуск

```
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan readings:import     # загрузка CSV из IMPORT_PATH
php artisan test
```

Файлы `devices|nodes|modems|imei|day_readings|hour_readings` в формате `*.csv.gz` кладёт в `IMPORT_PATH` сервер приборов.
На сервере нужен cron: `* * * * * php artisan schedule:run` (раз в час импорт, раз в сутки очистка журнала входов старше 30 дней).

Расчёты (`app/Helpers/calculation.php`, `app/Http/Controllers/NodeController.php`) перенесены из PHP 7 без изменения формул;
значения из показаний приводятся к числу через `legacy_num()` по старым правилам PHP.
