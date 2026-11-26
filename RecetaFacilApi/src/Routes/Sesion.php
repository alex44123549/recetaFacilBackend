<?php

declare(strict_types=1);

use App\Controllers\SesionController;
use App\Services\Sesion;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app): void {
    $sesion = new SesionController();

    $app->group('/Session', function (RouteCollectorProxy $grupo) use ($sesion): void {
        $grupo->post('/Jwt/Auth', [$sesion, 'consultar']);
        $grupo->post('/Jwt/Logout', [$sesion, 'cerrar']);
    })->add(Sesion::middleware());
};
