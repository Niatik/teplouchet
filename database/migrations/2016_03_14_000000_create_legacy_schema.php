<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Схема сайта, как она была в боевой базе (Laravel 5.0).
 * Уже существующие таблицы не трогаем: миграция одинаково подходит
 * и для копии боевой базы, и для пустой.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password', 60);
                $table->rememberToken();
                $table->timestamps();
                $table->boolean('is_admin')->default(false);
            });
        }

        if (! Schema::hasTable('password_resets')) {
            Schema::create('password_resets', function (Blueprint $table) {
                $table->string('email')->index();
                $table->string('token')->index();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('devices')) {
            Schema::create('devices', function (Blueprint $table) {
                $table->unsignedInteger('id')->primary();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('employees')) {
            Schema::create('employees', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('nodes')) {
            Schema::create('nodes', function (Blueprint $table) {
                $table->unsignedInteger('mark_hash')->primary();
                $table->unsignedInteger('device_id')->index();
                $table->unsignedInteger('employee_id')->nullable()->index();
                $table->integer('connection_id')->nullable();
                $table->string('name');
                $table->string('address')->nullable();
                $table->integer('kod_edinic');
                $table->string('mark');
                $table->string('check_date')->nullable();
                $table->integer('fail');
                $table->integer('fail_last');
                $table->integer('date_reading')->default(0);
                $table->string('message_reading');
                $table->string('tps')->nullable();
                $table->string('tps_date')->nullable();
                $table->string('rashodomer1')->nullable();
                $table->string('rashodomer1_date')->nullable();
                $table->string('rashodomer2')->nullable();
                $table->string('rashodomer2_date')->nullable();
                $table->timestamps();

                $table->foreign('device_id')->references('id')->on('devices');
                $table->foreign('employee_id')->references('id')->on('employees')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('profiles')) {
            Schema::create('profiles', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->index();
                $table->date('contract_date');
                $table->string('last_ip', 23)->nullable();
                $table->timestamp('last_login')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('node_user')) {
            Schema::create('node_user', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->index();
                $table->unsignedInteger('mark_hash')->index();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('mark_hash')->references('mark_hash')->on('nodes');
            });
        }

        foreach (['day_readings', 'hour_readings'] as $name) {
            if (! Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $table) {
                    $table->integer('date_reading');
                    $table->unsignedInteger('mark_hash')->index();
                    $table->mediumText('data_reading');
                    $table->boolean('ignore_fail')->default(false);
                    $table->timestamps();

                    $table->primary(['date_reading', 'mark_hash']);
                    $table->foreign('mark_hash')->references('mark_hash')->on('nodes')->cascadeOnDelete()->cascadeOnUpdate();
                });
            }
        }

        if (! Schema::hasTable('modems')) {
            Schema::create('modems', function (Blueprint $table) {
                $table->unsignedInteger('ip_hash')->primary();
                $table->unsignedInteger('mark_hash')->index();
                $table->string('ip_address');
                $table->integer('port');
                $table->timestamps();

                $table->foreign('mark_hash')->references('mark_hash')->on('nodes')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('imei_codes')) {
            Schema::create('imei_codes', function (Blueprint $table) {
                $table->unsignedBigInteger('imei')->primary();
                $table->unsignedInteger('ip_hash')->index();
                $table->timestamps();

                $table->foreign('ip_hash')->references('ip_hash')->on('modems')->cascadeOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('node_states')) {
            Schema::create('node_states', function (Blueprint $table) {
                $table->integer('mark_hash');
                $table->integer('date_message');
                $table->string('message');
                $table->integer('code');
                $table->timestamps();

                $table->primary(['mark_hash', 'date_message']);
            });
        }

        if (! Schema::hasTable('user_logs')) {
            Schema::create('user_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->index();
                $table->string('ip', 23);
                $table->timestamp('date_login')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Откат намеренно пустой: таблицы содержат боевые данные.
    }
};
