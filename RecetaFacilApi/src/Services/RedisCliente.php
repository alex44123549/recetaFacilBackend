<?php

declare(strict_types=1);

namespace App\Services;

/** Una conexión a Redis por petición. */
final class RedisCliente
{
    private static ?\Redis $conexion = null;

    public static function conexion(): \Redis
    {
        if (self::$conexion === null) {
            $redis = new \Redis();
            $redis->connect($_ENV['REDIS_HOST'], (int) $_ENV['REDIS_PORT']);
            self::$conexion = $redis;
        }

        return self::$conexion;
    }
}
