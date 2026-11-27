<?php

/** middleware.php
 *
 * Configuración de los middlewares
 *
 * Última actualización: 10/10/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 * @since 2.6.1
  */
 
 /* -------------------------------------------------------------
 * LISTADO DE MIDDLEWARES A APLICAR
 * -------------------------------------------------------------*/

/**
 * Listado de middlewares a aplicar a la Request  antes de pasar la petición a los controladores.
 * Se pueden comentar o descomentar las líneas para activar o desactivar middlewares.
 * Podemos añadir nuevos middlewares personalizados a la carpeta app/middleware
 *
 * El orden importa, se ejecutan en orden del primero al último
 *
 * @var array
 */
define('MIDDLEWARES', [
    'Mantenimiento'          => Maintenance::class,
    'Login Throttle'         => LoginThrottle::class,
    'Usuarios bloqueados'    => BlockedUser::class,   
]);


/* -------------------------------------------------------------
 * MODO MANTENIMIENTO
 * -------------------------------------------------------------*/

// Activa o desactiva el modo mantenimiento (app/middleware/Maintenance.php)
/**
 * Activa el middleware de mantenimiento.
 *
 * @var bool
 */
define('MAINTENANCE_MODE', false);

// Password para saltarse el modo mantenimiento y poder ver el resultado durante la sesión.
// Se usa el parámetro passkey vía GET:
//  EJEMPLO: https://fastlight.org/Example/modal?passkey=1234
/**
 * Valor del parámetro passkey que permite acceder durante el mantenimiento.
 *
 * @var string
 */
define('MAINTENANCE_PASSKEY', '1234');



/* -------------------------------------------------------------
 * LOGIN THROTTLE
 * -------------------------------------------------------------*/

// activa o desactiva el middleware de limitación de intentos de login
// debe estar también añadido a la lista de MIDDLEWARES para que funcione
/**
 * Activa el registro y la limitación de los intentos fallidos de acceso.
 *
 * @var bool
 */
define('LOGIN_THROTTLE', true);

// Número máximo de intentos fallidos para una combinación usuario + IP.
/**
 * Número de intentos fallidos permitido para una combinación de usuario y dirección IP.
 *
 * @var int
 */
define('LOGIN_MAX_ATTEMPTS', 3);

// Tiempo de bloqueo, en segundos, para usuario + IP.
/**
 * Duración en segundos del bloqueo de una combinación de usuario y dirección IP.
 *
 * @var int
 */
define('LOGIN_BLOCK_SECONDS', 60);

// Número máximo de intentos fallidos globales desde una misma IP.
/**
 * Número de intentos fallidos permitido para una misma dirección IP.
 *
 * @var int
 */
define('LOGIN_IP_MAX_ATTEMPTS', 25);

// Tiempo de bloqueo global de una IP, en segundos.
/**
 * Duración en segundos del bloqueo por dirección IP.
 *
 * @var int
 */
define('LOGIN_IP_BLOCK_SECONDS', 600);


/* -------------------------------------------------------------
 * USUARIOS BLOQUEADOS
 * -------------------------------------------------------------*/

// nombre del rol para el usuario bloqueado
/**
 * Identificador del rol que el middleware interpreta como usuario bloqueado.
 *
 * @var string
 */
define('ROLE_BLOCKED', 'ROLE_BLOCKED');

// redirección para los usuarios bloqueados
// debería ser a '/Contacto' una vez implementado el formulario de contacto (lo haremos en clase)
/**
 * Ruta a la que se redirige a un usuario bloqueado.
 *
 * @var string
 */
define('BLOCKED_REDIRECT', '/');

// mensaje que se mostrará al usuario bloqueado cuando intenta hacer Login
/**
 * Mensaje que se muestra a un usuario bloqueado.
 *
 * @var string
 */
define('BLOCKED_MESSAGE', "Has sido bloqueado por un administrador,
                           si consideras que es un error puedes contactar
                           mediante el formulario de contacto.");






