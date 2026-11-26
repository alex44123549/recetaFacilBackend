<?php

declare(strict_types=1);

use App\Controllers\RecetasController;
use App\Models\RecetasModel;
use App\Services\Sesion;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $recetas = new RecetasController(new RecetasModel());

    $app->group('/Recetas', function (RouteCollectorProxy $grupo) use ($recetas): void {
        $grupo->post('/findAll', [$recetas, 'guardadas']);
        $grupo->post('/createReceta', [$recetas, 'crear']);
        $grupo->post('/createCollection', [$recetas, 'crearColeccion']);
        $grupo->post('/viewCollection', [$recetas, 'verColeccion']);
        $grupo->post('/viewAllCollection', [$recetas, 'colecciones']);
        $grupo->post('/recetaChangeStatus', [$recetas, 'cambiarEstado']);
    })->add(Sesion::middleware());
};
