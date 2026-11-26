<?php

declare(strict_types=1);

use App\Controllers\SesionController;
use App\Controllers\UsuariosController;
use App\Models\UsuariosModel;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

// Rutas públicas: registro, activación, inicio de sesión y recuperación de clave
return function (App $app): void {
    $usuarios = new UsuariosController(new UsuariosModel());
    $sesion = new SesionController();

    $app->group('/Services', function (RouteCollectorProxy $grupo) use ($usuarios, $sesion): void {
        $grupo->get('/loginUser/{username}', [$usuarios, 'ver']);
        $grupo->post('/loginUser/CreateUser', [$usuarios, 'crear']);
        $grupo->post('/loginUser/SendTemporalPassword', [$usuarios, 'enviarClaveTemporal']);
        $grupo->post('/loginUser/ActivateAccount', [$usuarios, 'activar']);
        $grupo->post('/loginUser/loginUsuario', [$usuarios, 'login']);
        $grupo->post('/loginUser/RecoveryPassword', [$usuarios, 'recuperar']);
        $grupo->post('/login/Jwt/Auth', [$sesion, 'consultar']);
    });
};
