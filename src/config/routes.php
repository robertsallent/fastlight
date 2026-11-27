<?php

/**
 * Rutas explícitas de FastLight. Se consultan en los modos ROUTER y BOTH, que se 
 * configuran desde el fichero config.php. En modo DIRECT no se usa el router.
 *
 * Cada clave es una ruta y su valor indica [controlador, método].
 * Los segmentos fijos se comparan sin distinguir mayúsculas y minúsculas.
 * Se usa la primera regla que coincide, por eso van primero las rutas más concretas.
 * Cada {variable} ocupa un segmento completo y se pasa al método en el orden de la URL.
 */
return [
    '/'                   => [WelcomeController::class, 'index'],
    '/login'              => [LoginController::class, 'index'],
    '/login/enter'        => [LoginController::class, 'enter'],
    '/logout'             => [LogoutController::class, 'index'],

    // Solicitud del enlace y elección de la nueva contraseña.
    '/forgot-password'        => [ForgotPasswordController::class, 'index'],
    '/forgot-password/send'   => [ForgotPasswordController::class, 'send'],
    '/forgot-password/reset'  => [ForgotPasswordController::class, 'reset'],
    '/forgot-password/update' => [ForgotPasswordController::class, 'update'],

    // Ejemplo de ruta literal que puede activarse. Va antes de la ruta variable.
    // '/estadisticas/exportar' => [StatController::class, 'export'],

    // Por ejemplo, /estadisticas/2 invoca StatController::list('2').
    '/estadisticas/{page}' => [StatController::class, 'list'],
];
