<?php

declare(strict_types=1);

use App\Controllers\ReportesController;
use App\Models\RecetasModel;
use App\Services\Sesion;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $reportes = new ReportesController(new RecetasModel());

    $app->group('/Reports', function (RouteCollectorProxy $grupo) use ($reportes): void {
        $grupo->post('/home', [$reportes, 'inicio']);
    })->add(Sesion::middleware());
};
