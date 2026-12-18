<?php

use Illuminate\Support\Facades\Schedule;

// Раз в сутки удаляем записи входа старше 30 дней (UserLog::prunable).
Schedule::command('model:prune')->daily();

// Раз в час подхватываем свежие CSV, если они изменились.
Schedule::command('readings:import')->hourly()->withoutOverlapping();
