<?php

declare(strict_types=1);

namespace App;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpException;
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpNotImplementedException;
use Slim\Exception\HttpUnauthorizedException;
use Throwable;

/** Respuestas JSON con la forma que ya espera el front. */
final class Http
{
    private const ORIGENES = ['http://localhost:5173'];

    /** { statusCode, data } — siempre HTTP 200 con el código real adentro, como antes. */
    public static function json(Response $response, mixed $data = null, int $status = 200): Response
    {
        $payload = ['statusCode' => $status];
        if ($data !== null) {
            $payload['data'] = $data;
        }
        $response->getBody()->write((string) json_encode($payload, JSON_PRETTY_PRINT));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }

    /** Respuesta del middleware de sesión: HTTP 401 sin el envoltorio statusCode/data. */
    public static function noAutorizado(Response $response, string $mensaje): Response
    {
        $response->getBody()->write((string) json_encode(['Code' => 401, 'Message' => $mensaje]));

        return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
    }

    public static function error(Response $response, Throwable $e, bool $detalles): Response
    {
        $status = 500;
        $tipo = 'SERVER_ERROR';
        $descripcion = 'An internal error has occurred while processing your request.';

        if ($e instanceof HttpException) {
            $status = $e->getCode();
            $descripcion = $e->getMessage();
            $tipo = match (true) {
                $e instanceof HttpNotFoundException => 'RESOURCE_NOT_FOUND',
                $e instanceof HttpMethodNotAllowedException => 'NOT_ALLOWED',
                $e instanceof HttpUnauthorizedException => 'UNAUTHENTICATED',
                $e instanceof HttpForbiddenException => 'INSUFFICIENT_PRIVILEGES',
                $e instanceof HttpBadRequestException => 'BAD_REQUEST',
                $e instanceof HttpNotImplementedException => 'NOT_IMPLEMENTED',
                default => $tipo,
            };
        } elseif ($detalles) {
            $descripcion = $e->getMessage();
        }

        $payload = ['statusCode' => $status, 'error' => ['type' => $tipo, 'description' => $descripcion]];
        $response->getBody()->write((string) json_encode($payload, JSON_PRETTY_PRINT));

        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }

    public static function cors(Request $request, Response $response): Response
    {
        $origen = $request->getServerParams()['HTTP_ORIGIN'] ?? '';
        if (!in_array($origen, self::ORIGENES, true)) {
            $origen = '*';
        }

        return $response
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Allow-Origin', $origen)
            ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->withAddedHeader('Cache-Control', 'post-check=0, pre-check=0')
            ->withHeader('Pragma', 'no-cache');
    }

    /** Campos del formulario (FormData) o del JSON. */
    public static function cuerpo(Request $request): array
    {
        $cuerpo = $request->getParsedBody();

        return is_array($cuerpo) ? $cuerpo : [];
    }
}
