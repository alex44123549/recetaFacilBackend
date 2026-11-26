<?php
// Local: los avisos "Deprecated" de librerías viejas no llegan al ShutdownHandler de la app, que los pegaba al JSON.
// Esta función se registra antes que la de la app, así que corre primero. Los demás errores siguen igual.
register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_DEPRECATED, E_USER_DEPRECATED], true)) {
        error_clear_last();
    }
});
