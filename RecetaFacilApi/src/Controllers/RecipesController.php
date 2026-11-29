<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http;
use App\Models\RecipesModel;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RecipesController{
    public function __construct(private RecipesModel $modelo)
    {
    }

    public function obtenerRecetas(Request $request, Response $response, array $args): Response
    {
        $ingrediente = $args['ingrediente'];
        if (!isset($ingrediente) || empty($ingrediente)) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Datos incompletos o corruptos']);
        }

        $recetas = $this->modelo->obtenerRecetas($ingrediente);
        return Http::json($response, ['Code' => 200, 'Message' => 'Recetas obtenidas', 'Data' => $recetas]);
    }

    public function obtenerRecipes(Request $request, Response $response, array $args): Response
    {
        $ingredientes = $args['ingredientes'];
        if (!isset($ingredientes) || empty($ingredientes)) {
            return Http::json($response, ['Code' => 400, 'Message' => 'Datos incompletos o corruptos']);
        }

        $recetas = $this->modelo->obtenerRecipes($ingredientes);
        return Http::json($response, ['Code' => 200, 'Message' => 'Recetas obtenidas', 'Data' => $recetas]);
    }
}