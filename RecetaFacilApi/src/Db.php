<?php

declare(strict_types=1);

namespace App;

use RedBeanPHP\R;

/** Conexión única a MySQL por petición (antes se llamaba R::setup() en cada método del repositorio). */
final class Db
{
    private static bool $lista = false;

    public static function conectar(): void
    {
        if (self::$lista) {
            return;
        }
        R::setup(
            $_ENV['DB_DRIVER'] . ':host=' . $_ENV['DB_HOST'] . ';dbname=' . $_ENV['DB_NAME'] . ';port=' . $_ENV['DB_PORT'] . ';',
            $_ENV['DB_USER'],
            $_ENV['DB_PASS']
        );
        self::$lista = true;
    }
}
