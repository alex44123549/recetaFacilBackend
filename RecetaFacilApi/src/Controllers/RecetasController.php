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

        return Http::json($response, $this->modelo->createReceta(
            $datos['id_recipe'] ?? null,
            $request->getAttribute('user_id'),
            $datos['guardada'] ?? 0
        ));
    }

    // POST /Recetas/createCollection   { nombre }
    public function crearColeccion(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $nombre = $datos['nombre'] ?? $datos['Collectiv'] ?? null;
        if (!is_string($nombre)) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Datos corruptos o alterados']);
        }

        return Http::json(
            $response,
            $this->modelo->createCollection($nombre, $request->getAttribute('user_id'))
        );
    }

    // POST /Recetas/viewCollection   { id }
    public function verColeccion(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        $id = $datos['id'] ?? $datos['getCollection'] ?? null;
        if ($id === null) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Falta el identificador de la colección']);
        }

        return Http::json($response, $this->modelo->viewCollection($id, $request->getAttribute('user_id')));
    }

    // POST /Recetas/addRecipeToCollection   { collectionId, recipeId }
    public function agregarRecetaColeccion(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        if (!isset($datos['collectionId'], $datos['recipeId'])) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Faltan los identificadores']);
        }

        return Http::json(
            $response,
            $this->modelo->addRecipeToCollection(
                $datos['collectionId'],
                $datos['recipeId'],
                $request->getAttribute('user_id')
            )
        );
    }

    // POST /Recetas/removeRecipeFromCollection   { collectionId, recipeId }
    public function quitarRecetaColeccion(Request $request, Response $response): Response
    {
        $datos = Http::cuerpo($request);
        if (!isset($datos['collectionId'], $datos['recipeId'])) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Faltan los identificadores']);
        }

        return Http::json(
            $response,
            $this->modelo->removeRecipeFromCollection(
                $datos['collectionId'],
                $datos['recipeId'],
                $request->getAttribute('user_id')
            )
        );
    }

    // POST /Recetas/deleteCollection   { id }
    public function eliminarColeccion(Request $request, Response $response): Response
    {
        $id = Http::cuerpo($request)['id'] ?? null;
        if ($id === null) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Falta el identificador de la colección']);
        }

        return Http::json($response, $this->modelo->deleteCollection($id, $request->getAttribute('user_id')));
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
