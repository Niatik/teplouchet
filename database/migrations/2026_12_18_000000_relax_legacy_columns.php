<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * В старой базе created_at / updated_at были NOT NULL с нулевой датой 0000-00-00,
 * на что строгий режим MariaDB ругается (например, при привязке узла к пользователю).
 * Делаем их nullable, нулевые даты заменяем на NULL. Заодно расширяем users.password.
 */
return new class extends Migration
{
    private const TABLES = [
        'users', 'devices', 'employees', 'nodes', 'profiles', 'node_user',
        'day_readings', 'hour_readings', 'modems', 'imei_codes', 'node_states', 'user_logs',
    ];

    public function up(): void
    {
        $oldMode = DB::scalar('select @@SESSION.sql_mode');
        DB::statement("set SESSION sql_mode = ''");

        try {
            foreach (self::TABLES as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                DB::statement("alter table `$table` modify `created_at` timestamp null default null, modify `updated_at` timestamp null default null");
                DB::statement("update `$table` set `created_at` = null where `created_at` = '0000-00-00 00:00:00'");
                DB::statement("update `$table` set `updated_at` = null where `updated_at` = '0000-00-00 00:00:00'");
            }

            if (Schema::hasTable('password_resets')) {
                DB::statement('alter table `password_resets` modify `created_at` timestamp null default null');
                DB::statement("update `password_resets` set `created_at` = null where `created_at` = '0000-00-00 00:00:00'");
            }

            if (Schema::hasTable('user_logs')) {
                DB::statement('alter table `user_logs` modify `date_login` timestamp null default null');
                DB::statement("update `user_logs` set `date_login` = null where `date_login` = '0000-00-00 00:00:00'");
            }

            DB::statement('alter table `users` modify `password` varchar(255) not null');
        } finally {
            DB::statement('set SESSION sql_mode = ?', [$oldMode]);
        }
    }

    public function down(): void
    {
        // Откат намеренно пустой: возвращать нулевые даты нет смысла.
    }
};
