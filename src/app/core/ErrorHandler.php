<?php

/**
 * Registra los errores de la aplicación y prepara sus respuestas HTTP.
 *
 * El registro en fichero y base de datos es independiente. Un fallo de
 * cualquiera de los destinos se comunica al log del servidor y permite
 * continuar con la excepción original.
 */
final class ErrorHandler{

    /**
     * Registra una excepción sin depender de que exista una petición.
     *
     * @param Throwable $error Excepción o error de PHP que se quiere registrar.
     * @param bool $configured Indica si el arranque ha cargado toda la configuración.
     * @return void
     */
    public static function report(Throwable $error, bool $configured = true):void{
        $type = $error instanceof FastLightException ? ($error->type ?? get_class($error)) : get_class($error);
        $message = $error->getMessage();
        $debug = defined('DEBUG') && DEBUG;

        // En producción se evita registrar el fragmento de ruta que añade PHP a ciertos errores.
        if(!$debug && ($position = strpos($message, ', called in')) !== false)
            $message = substr($message, 0, $position);

        // El log del servidor está disponible aunque la configuración haya fallado.
        if(!$configured){
            self::writeServerLog("$type: $message");
            return;
        }

        if(defined('LOG_ERRORS') && LOG_ERRORS){
            try{
                $cause = $error->getPrevious();
                $logMessage = $debug && $cause !== null
                    ? "$message (causa: ".get_class($cause).': '.$cause->getMessage().')'
                    : $message;
                if(Log::addMessage(ERROR_LOG_FILE, $type, $logMessage) < 0)
                    self::writeServerLog("No se pudo escribir en el fichero de errores. $type: $message");
            }catch(Throwable $loggingError){
                self::writeServerLog('Fallo al escribir en el fichero de errores ('.get_class($loggingError)."). $type: $message");
            }
        }

        if(defined('DB_ERRORS') && DB_ERRORS){
            try{
                // Un fallo de conexión ya confirma que la base de datos no está disponible.
                if($error instanceof ConnectionException || Request::retrieve() === null){
                    if(!defined('LOG_ERRORS') || !LOG_ERRORS)
                        self::writeServerLog("$type: $message");
                    return;
                }

                AppError::new($type, $message)->save();
            }catch(Throwable $loggingError){
                self::writeServerLog('Fallo al registrar el error en la base de datos ('.get_class($loggingError)."). $type: $message");
            }
        }
    }

    /**
     * Registra un error de la petición y crea la vista HTTP correspondiente.
     *
     * @param Throwable $error Error original que determina el estado HTTP.
     * @param string $controller Controlador que se intentó ejecutar.
     * @param string $method Método que se intentó invocar.
     * @param array $parameters Argumentos de la operación.
     * @return ViewErrorResponse Respuesta de error, con diagnóstico si está habilitado.
     */
    public static function response(
        Throwable $error,
        string $controller = '',
        string $method = '',
        array $parameters = []
    ):ViewErrorResponse{
        self::report($error);

        $user = Request::retrieve()?->getUser();
        // En un fallo de renderizado, el diagnóstico apunta a la línea de la vista que falló.
        $diagnostic = $error instanceof ViewException ? ($error->getPrevious() ?? $error) : $error;
        $message = DEBUG || $user?->hasRole('ROLE_DEBUG')
            ? (new DebugInformation($diagnostic, $controller, $method, $parameters))->toHtml()
            : 'No se pudo realizar la operación solicitada.';

        return new ViewErrorResponse($error, message: $message);
    }

    /**
     * Envía una respuesta y permite un único intento de mostrar una vista de error.
     *
     * @param Response $response Respuesta que se va a enviar al cliente.
     * @return void
     * @throws Throwable Si el fallo requiere la respuesta mínima del punto de entrada.
     */
    public static function send(Response $response):void{
        try{
            $response->send();
        }catch(ViewException $error){
            // Una vista de error rota se deriva directamente a la respuesta mínima.
            if($response instanceof ViewErrorResponse || headers_sent())
                throw $error;

            self::response($error)->send();
        }
    }

    /**
     * Usa el registro de PHP como último recurso.
     *
     * @param string $message Diagnóstico que se escribe en el servidor.
     * @return void
     */
    private static function writeServerLog(string $message):void{
        try{
            error_log('[FastLight] '.str_replace(["\r", "\n"], ' ', $message));
        }catch(Throwable){
            // El último destino de registro tampoco debe interrumpir la respuesta.
        }
    }
}
