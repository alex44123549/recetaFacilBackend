<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Código de 8 caracteres que se manda por correo para activar la cuenta o recuperar la clave
 * (antes RegistryUserApp + VerifyRedisToken). Vive 330 s en Redis con la llave "<email>_redis".
 */
final class CodigoVerificacion
{
    private const DURACION = 330;

    public static function enviar(string $email): array
    {
        try {
            $codigo = substr(bin2hex(random_bytes(4)), 0, 8);
            if (!RedisCliente::conexion()->setex($email . '_redis', self::DURACION, $codigo)) {
                return ['Code' => '500', 'Message' => 'Error al guardar el código'];
            }
            $minutos = (self::DURACION / 60) - 1;
            $cuerpo = "<html>
                <head>
                <meta charset='UTF-8'>
                <style>
                    .btn { display: inline-block; padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 5px; }
                    .card { border: 1px solid #ddd; padding: 20px; border-radius: 10px; font-family: Arial, sans-serif; }
                </style>
                </head>
                <body>
                <div class='card'>
                    <h2>Verificación de cuenta</h2>
                    <p><strong>Su código de verificación es:</strong></p>
                    <h3>$codigo</h3>
                    <p><strong>Duración del código:</strong> $minutos minutos</p>
                </div>
                </body>
                </html>";

            return Correo::enviar($email, $cuerpo, 'Codigo de verificacion');
        } catch (\Throwable $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public static function verificar(string $email, string $codigo): array
    {
        try {
            $guardado = RedisCliente::conexion()->get($email . '_redis');
            if (!is_string($guardado) || $guardado === '') {
                return ['Message' => 'Token expirado', 'Code' => 404];
            }
            if (hash_equals($guardado, $codigo)) {
                return ['Message' => 'Token Autentificado', 'Code' => 200];
            }

            return ['Message' => 'Token no valido', 'Code' => 401];
        } catch (\Throwable $e) {
            return ['Message' => $e->getMessage(), 'Code' => 500];
        }
    }
}
