<?php

declare(strict_types=1);

use App\Controllers\RecetasController;
use App\Models\RecetasModel;
use App\Models\RecipesModel;
use App\Controllers\RecipesController;
use App\Services\Sesion;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $recetas = new RecetasController(new RecetasModel());
    $recipes = new RecipesController(new RecipesModel());

    $app->group('/Recetas', function (RouteCollectorProxy $grupo) use ($recetas): void {
        $grupo->post('/findAll', [$recetas, 'guardadas']);
        $grupo->post('/createReceta', [$recetas, 'crear']);
        $grupo->post('/createCollection', [$recetas, 'crearColeccion']);
        $grupo->post('/viewCollection', [$recetas, 'verColeccion']);
        $grupo->post('/viewAllCollection', [$recetas, 'colecciones']);
        $grupo->post('/addRecipeToCollection', [$recetas, 'agregarRecetaColeccion']);
        $grupo->post('/removeRecipeFromCollection', [$recetas, 'quitarRecetaColeccion']);
        $grupo->post('/deleteCollection', [$recetas, 'eliminarColeccion']);
        $grupo->post('/recetaChangeStatus', [$recetas, 'cambiarEstado']);
    })->add(Sesion::middleware());

    // $app->group('/Recipes',function (RouteCollectorProxy $grupo) use ($recipes): void{
    //     $grupo->get('/findRecipe/{ingrediente}', [$recipes,'obtenerRecetas']);
    // })->add(Sesion::middleware());

     $app->group('/Recipes',function (RouteCollectorProxy $grupo) use ($recipes): void{
        $grupo->get('/findRecipe/{ingrediente}', [$recipes,'obtenerRecetas']);
        $grupo->get('/findRecipes/{ingredientes}', [$recipes,'obtenerRecipes']);
    });
};
