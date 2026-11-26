<?php

declare(strict_types=1);

namespace App\Services;

use App\Http;
use Closure;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

/**
 * Sesión con un token aleatorio guardado en Redis (reemplaza JWT + clave por sesión en Redis).
 * El front no cambia: sigue mandando `mail` y `token` en el cuerpo, y recibe el token en `JWT.token`.
 * Cerrar sesión borra la llave, así que el token deja de servir al instante.
 */
final class Sesion
{
    /** 1 hora: lo que de verdad duraba antes (el JWT vencía a la hora aunque Redis guardara 8). */
    private const DURACION = 3600;

    private static function llave(string $mail): string
    {
        return hash('sha256', $mail) . '_sesion';
    }

    /** Misma forma que el antiguo generateJWTInternal. */
    public static function crear(string $mail, string $idUsuario): array
    {
        try {
            $token = bin2hex(random_bytes(32));
            $valor = json_encode(['token' => $token, 'id_user' => $idUsuario]);
            if (!RedisCliente::conexion()->setex(self::llave($mail), self::DURACION, (string) $valor)) {
                return ['Code' => 500, 'Message' => 'Error al crear la Cookie'];
            }

            return ['Code' => 200, 'Message' => 'Jwt autenticado correctamente', 'token' => $token, 'mail' => $mail];
        } catch (\Throwable $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public static function existe(string $mail): bool
    {
        return (bool) RedisCliente::conexion()->exists(self::llave($mail));
    }

    public static function cerrar(string $mail): array
    {
        try {
            RedisCliente::conexion()->del(self::llave($mail));

            return ['Message' => 'Sesion eliminada con exito', 'Code' => '200'];
        } catch (\Throwable $e) {
            return ['Message' => $e->getMessage(), 'Code' => '500'];
        }
    }

    /** Protege un grupo de rutas. Deja el id del usuario en el atributo `user_id`. */
    public static function middleware(): Closure
    {
        return function (Request $request, Handler $handler): Response {
            $cuerpo = Http::cuerpo($request);
            $mail = $cuerpo['mail'] ?? null;
            $token = $cuerpo['token'] ?? null;
            if (!is_string($mail) || !is_string($token) || $mail === '' || $token === '') {
                return Http::noAutorizado(new SlimResponse(), 'Sesión no válida o expirada');
            }
            try {
                $guardado = RedisCliente::conexion()->get(self::llave($mail));
            } catch (\Throwable $e) {
                return Http::noAutorizado(new SlimResponse(), 'Token inválido: ' . $e->getMessage());
            }
            if (!is_string($guardado)) {
                return Http::noAutorizado(new SlimResponse(), 'Sesión no válida o expirada');
            }
            $sesion = json_decode($guardado, true);
            if (!is_array($sesion) || !is_string($sesion['token'] ?? null) || !hash_equals($sesion['token'], $token)) {
                return Http::noAutorizado(new SlimResponse(), 'Token inválido');
            }

            return $handler->handle($request->withAttribute('user_id', (string) $sesion['id_user']));
        };
    }
}
