<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http;
use App\Services\Sesion;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/** /Services/login/Jwt/Auth, /Session/Jwt/Auth y /Session/Jwt/Logout. */
class SesionController
{
    // { mail, protocol: 'getVar' }. Antes nunca renovaba (comparaba '200' con 200) y devolvía la llave de la
    // sesión en `Data`. Responde lo mismo, pero sin la llave: con ella cualquiera podía usar la sesión de otro.
    public function consultar(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $mail = $datos['mail'] ?? null;
        if (($datos['protocol'] ?? null) === 'getVar') {
            $existe = is_string($mail) && Sesion::existe($mail);

            return Http::json($response, $existe
                ? ['Message' => 'Variable obtenida correctamente', 'Code' => '200']
                : ['Message' => 'Variable no encontrada', 'Code' => '404']);
        }
        if (!$mail) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Falta mail']);
        }

        return Http::json($response, ['Code' => 400, 'Message' => 'Error al validar el protocolo']);
    }

    // { mail, token }
    public function cerrar(Request $request, Response $response): Response
    {
        return Http::json($response, Sesion::cerrar((string) (Http::cuerpo($request)['mail'] ?? '')));
    }
}
