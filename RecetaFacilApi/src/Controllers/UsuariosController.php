<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http;
use App\Models\UsuariosModel;
use App\Services\CodigoVerificacion;
use App\Services\Sesion;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/** /Services/loginUser/*: registro, activación, inicio de sesión y recuperación de clave. */
class UsuariosController
{
    public function __construct(private UsuariosModel $modelo)
    {
    }

    // GET /Services/loginUser/{username}
    public function ver(Request $request, Response $response, array $args): Response
    {
        $usuario = $this->modelo->findByUserName((string) $args['username']);
        if (isset($usuario['Data']['_email']) && isset($usuario['Data']['id'])) {
            return Http::json($response, [
                'email' => $usuario['Data']['_email'],
                'id' => $usuario['Data']['id'],
                'Code' => 200,
                'Message' => $usuario['Message'],
            ]);
        }

        return Http::json($response, $usuario);
    }

    // POST /Services/loginUser/CreateUser   { username, email, password }
    public function crear(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $existe = $this->modelo->findByUserName($datos['email'] ?? null);
        if ($existe['Code'] === 200) {
            return Http::json($response, ['Message' => 'User already exists', 'Code' => 409]);
        }
        if ($existe['Code'] !== 404) {
            // Antes esta rama no respondía nada (error 500); se deja igual
            throw new \RuntimeException($existe['Message']);
        }
        $usuario = $this->modelo->createUser($datos);
        $auditoria = $this->modelo->insertUserAuditory($usuario['id'] ?? null);
        if ($auditoria['Code'] != 201) {
            return Http::json($response, ['Message' => $auditoria['Message'], 'Code' => 500]);
        }
        $resultado = CodigoVerificacion::enviar((string) $datos['email']);
        $resultado['Data'] = $usuario;
        $resultado['Audit'] = $auditoria;

        return Http::json($response, $resultado);
    }

    // POST /Services/loginUser/SendTemporalPassword: nunca hizo nada; respondía solo { statusCode: 200 }
    public function enviarClaveTemporal(Request $request, Response $response): Response
    {
        return Http::json($response);
    }

    // POST /Services/loginUser/ActivateAccount   { email, token, id }
    public function activar(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $email = (string) ($datos['email'] ?? '');
        $verificacion = CodigoVerificacion::verificar($email, (string) ($datos['token'] ?? ''));
        if ($verificacion['Code'] !== 200) {
            return Http::json($response, $verificacion);
        }
        // Se activa la cuenta dueña del código (por el correo), no el `id` que manda el navegador
        $usuario = $this->modelo->findByUserName($email);
        if ($usuario['Code'] !== 200) {
            return Http::json($response, $usuario);
        }

        return Http::json($response, $this->modelo->ActivateAccountUser($usuario['Data']['id']));
    }

    // POST /Services/loginUser/loginUsuario   { username, password }
    public function login(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $correo = $datos['username'] ?? null;
        $usuario = $this->modelo->findByUserName($correo);
        if ($usuario['Code'] === 404) {
            return Http::json($response, $usuario);
        }
        $verificado = $usuario['Data']['_verificado'] ?? null;

        if ($verificado === '1') {
            if (!password_verify((string) ($datos['password'] ?? ''), (string) $usuario['Data']['_contrasena'])) {
                return Http::json($response, ['Message' => 'Usuario no autenticado', 'Code' => 403]);
            }
            $this->modelo->loginUserAuditory($usuario['Data']['id']);
            $sesion = Sesion::crear((string) $correo, (string) $usuario['Data']['id']);

            // La llave sigue llamándose JWT porque el front la lee así (data.data.JWT.token)
            return Http::json($response, ['Message' => 'Usuario autenticado', 'Code' => 200, 'JWT' => $sesion]);
        }

        if ($verificado === '0') {
            // Sin cambios: reenvía el código sin revisar la clave (pendiente, ver el LEEME)
            $resultado = CodigoVerificacion::enviar((string) $usuario['Data']['_email']);
            $resultado['email'] = $usuario['Data']['_email'];
            $resultado['id'] = $usuario['Data']['id'];
            switch ($resultado['Code']) {
                case 200:
                case 500:
                    return Http::json($response, $resultado);
            }

            return Http::json($response, ['Message' => $usuario, 'Code' => 403]);
        }

        return Http::json($response, ['Message' => 'BAD REQUEST', 'Code' => 400]);
    }

    // POST /Services/loginUser/RecoveryPassword
    //   pedir el código: { _email }   ·   cambiar la clave: { _email, protocol, redis_token, new_password }
    public function recuperar(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $correo = (string) ($datos['_email'] ?? '');

        if (isset($datos['protocol'])) {
            $verificacion = CodigoVerificacion::verificar($correo, (string) ($datos['redis_token'] ?? ''));
            if ($verificacion['Code'] !== 200) {
                return Http::json($response, $verificacion);
            }
            // Se cambia la clave de la cuenta dueña del código (por el correo), no la del `id` que manda el navegador
            $usuario = $this->modelo->findByUserName($correo);
            if ($usuario['Code'] !== 200) {
                return Http::json($response, $usuario);
            }

            return Http::json($response, $this->modelo->UpdateUserPassword($datos['new_password'] ?? '', $usuario['Data']['id']));
        }

        $usuario = $this->modelo->findByUserName($correo);
        if ($usuario['Code'] !== 200) {
            return Http::json($response, ['Message' => 'User not found', 'Code' => 404]);
        }
        $resultado = CodigoVerificacion::enviar($correo);
        $resultado['email'] = $correo;
        $resultado['id'] = $usuario['Data']['id'];
        switch ($resultado['Code']) {
            case 200:
            case 500:
                return Http::json($response, $resultado);
        }
        // Antes esta rama no respondía nada (error 500); se deja igual
        throw new \RuntimeException((string) $resultado['Message']);
    }
}
