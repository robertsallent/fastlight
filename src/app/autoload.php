<?php

/**
 * Registra la búsqueda de clases en los directorios de FastLight.
 *
 * @author Robert Sallent
 */

// Estas rutas se conocen antes de cargar la configuración de la aplicación.
if(!defined('AUTOLOAD_DIRECTORIES')){
    /**
     * Directorios que recorre el autoloader, en orden de búsqueda.
     *
     * @var string[]
     */
    define('AUTOLOAD_DIRECTORIES', [
        __DIR__.'/core',
        __DIR__.'/http',
        __DIR__.'/middleware',
        __DIR__.'/libraries',
        __DIR__.'/../mvc/controllers',
        __DIR__.'/../mvc/models',
        __DIR__.'/orm',
        __DIR__.'/../templates',
        __DIR__.'/exceptions',
    ]);
}

// Permite cargar este archivo también desde scripts que ya incluyeron config.php.
if(!function_exists('load')){
    /**
     * Carga una clase de FastLight desde los directorios de la aplicación.
     *
     * @param string $clase
     * @return void
     */
    function load(string $clase){
        foreach(AUTOLOAD_DIRECTORIES as $directorio){
            $ruta = "$directorio/$clase.php";
            if(is_readable($ruta)){
                require_once $ruta;
                return;
            }
        }

        // PHP ignora el caso en los nombres de clase, pero Linux distingue los nombres de fichero.
        // Una URL sin guiones puede dar ForgotpasswordController en lugar de ForgotPasswordController.
        if(!str_ends_with(strtolower($clase), 'controller'))
            return;

        foreach(AUTOLOAD_DIRECTORIES as $directorio){
            foreach(glob("$directorio/*.php") ?: [] as $ruta){
                if(strcasecmp(basename($ruta), "$clase.php") === 0 && is_readable($ruta)){
                    require_once $ruta;
                    return;
                }
            }
        }
    }

    spl_autoload_register('load');
}
