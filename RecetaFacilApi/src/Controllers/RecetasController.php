<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http;
use App\Models\RecetasModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/** /Recetas/*: todas con sesión; el usuario sale del atributo `user_id` que deja Sesion::middleware(). */
class RecetasController
{
    public function __construct(private RecetasModel $modelo)
    {
    }

    // POST /Recetas/findAll
    public function guardadas(Request $request, Response $response): Response
    {
        return Http::json($response, $this->modelo->findAllSaves($request->getAttribute('user_id')));
    }

    // POST /Recetas/createReceta   { Nombre, Ingredientes, id_recipe }
    public function crear(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        if (!isset($datos['Nombre']) || !isset($datos['Ingredientes'])) {
            return Http::json($response, ['Code' => '400', 'Message' => 'Informacion incompleta o alterada']);
        }

        return Http::json($response, $this->modelo->createReceta($datos['id_recipe'] ?? null, $request->getAttribute('user_id')));
    }

    // POST /Recetas/createCollection   { Collectiv, id }
    public function crearColeccion(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        if (!isset($datos['Collectiv'])) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Datos corruptos o alterados']);
        }

        return Http::json($response, $this->modelo->createCollection($datos['id'] ?? null));
    }

    // POST /Recetas/viewCollection   { getCollection }
    public function verColeccion(Request $request, Response $response): Response
    {
        if (!isset(Http::cuerpo($request)['getCollection'])) {
            return Http::json($response, ['Code' => 401, 'Message' => 'Datos incompletos o corruptos']);
        }
        // Antes llamaba a un método que no existe (error 500); se deja igual
        throw new \RuntimeException('Ver una colección no está implementado');
    }

    // POST /Recetas/viewAllCollection   { getAllCollection }
    public function colecciones(Request $request, Response $response): Response
    {
        if (!isset(Http::cuerpo($request)['getAllCollection'])) {
            return Http::json($response, ['Code' => 401, 'Message' => 'Datos incompletos o corruptos']);
        }

        return Http::json($response, $this->modelo->findAllCollection($request->getAttribute('user_id')));
    }

    // POST /Recetas/recetaChangeStatus   { value, id }
    public function cambiarEstado(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        if (!isset($datos['value']) || !isset($datos['id'])) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Datos corruptos o alterados']);
        }

        return Http::json($response, $this->modelo->updateReceta($datos['value'], $datos['id'], $request->getAttribute('user_id')));
    }
}
