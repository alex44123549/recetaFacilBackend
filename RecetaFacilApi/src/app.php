<?php

declare(strict_types=1);

use App\Http;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\App;
use Slim\Factory\AppFactory;

/**
 * Arma la aplicación: rutas, CORS y errores. Mismas rutas y mismas respuestas que RecetaFacil.com,
 * para que el front no cambie.
 */
return function (): App {
    $app = AppFactory::create();
    // El front y el nginx usan esta ruta base (VITE_URL_ENVIRONMENT)
    $app->setBasePath('/recetaFacil/RecetaFacil.com/public');

    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();

    // Errores en JSON con la misma forma de antes: { statusCode, error: { type, description } }.
    // displayErrorDetails sigue en true como en RecetaFacil.com (no se cambió en esta pasada).
    $errores = $app->addErrorMiddleware(true, false, false);
    $errores->setDefaultErrorHandler(function (Request $request, Throwable $e, bool $detalles) use ($app): Response {
        return Http::error($app->getResponseFactory()->createResponse(), $e, $detalles);
    });

    // CORS: el último middleware agregado es el primero en correr, así también cubre los errores.
    // La pregunta previa (OPTIONS) la responde el nginx.
    $app->add(function (Request $request, Handler $handler): Response {
        return Http::cors($request, $handler->handle($request));
    });

    $app->get('/', function (Request $request, Response $response): Response {
        $response->getBody()->write('Hello world!');
        return $response;
    });

    (require __DIR__ . '/Routes/Usuarios.php')($app);
    (require __DIR__ . '/Routes/Recetas.php')($app);
    (require __DIR__ . '/Routes/Sesion.php')($app);
    (require __DIR__ . '/Routes/Reportes.php')($app);

    return $app;
};
