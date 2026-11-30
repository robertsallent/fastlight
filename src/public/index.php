<?php

/**
 * index.php
 *
 * Punto de entrada para todas las peticiones.
 *
 * - Registra el autoload, carga los helpers y prepara el entorno antes de la configuración.
 * - Comprueba la versión de PHP en el servidor.
 * - Lanza la aplicación.
 * - Envía la respuesta a través de ErrorHandler.
 * - Si falla el arranque o no se puede entregar una respuesta de error, usa HTTP 500 en texto plano.
 *
 * Última revisión: 31/05/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 *
 * @since 0.1.0
 * @since 1.4.5 se puede comprobar que la versión de PHP sea la adecuada
 * @since 2.6.0 se incorpora la carga del fichero de configuración del middleware
 * @since 2.8.0 se separa la creacion de APIs RESTFUL al proyecto FastLightAPI
 * @since 2.12.0 se extrae la inicialización de la sesión a la clase App
 * @since 3.0.0 se añade ErrorHandler
 */



// desactiva temporalmente la salida de errores de PHP mientras FastLight carga su configuración.
$displayErrors = ini_get('display_errors');
ini_set('display_errors', '0');
$configured = false; // este flag es el que usará ErrorHandler para saber si se cargó ya la configuración o no

try{
    // carga el autoload y los helpers
    require_once __DIR__.'/../app/autoload.php';
    require_once __DIR__.'/../app/helpers/helpers.php';

    // Carga los ajustes locales antes de que env() los consulte en config.php.
    App::loadEnv();
    require __DIR__.'/../config/config.php';
    $configured = true;

    if(DISPLAY_ERRORS && $displayErrors !== false)
        ini_set('display_errors', $displayErrors);

    if(CHECK_PHP_VERSION && version_compare(PHP_VERSION, MIN_PHP_VERSION, '<'))
        throw new BootException('Se requiere PHP '.MIN_PHP_VERSION.'. Versión instalada: '.PHP_VERSION.'.');

    $middlewareConfig = __DIR__.'/../config/middleware.php';
    if(is_file($middlewareConfig))
        require $middlewareConfig;

    ErrorHandler::send((new App())->handle());
}catch(Throwable $error){
    ini_set('display_errors', '0');

    try{
        ErrorHandler::report($error, $configured);
    }catch(Throwable){
        // El autoload también puede fallar durante el arranque.
        error_log('[FastLight] '.get_class($error).': '.str_replace(["\r", "\n"], ' ', $error->getMessage()));
    }

    // Cuando ya se han enviado datos, PHP no puede cambiar el estado HTTP.
    if(!headers_sent()){
        http_response_code(500);
        header_remove('Content-Length');
        header_remove('Content-Disposition');
        header_remove('Location');
        header_remove('Refresh');
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Se ha producido un error interno.';
    }
}
