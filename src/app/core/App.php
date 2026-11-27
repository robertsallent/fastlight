<?php

/**
 * App
 *
 * Núcleo para el desarrollo de aplicaciones web en FastLight.
 *
 * Última revisión: 04/06/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 *
 * @since 0.1.0
 * @since 0.9.1 se ha cambiado el nombre de FrontController a App.
 * @since 1.5.0 el método handle() retorna un objeto de tipo Response.
 * @since 1.5.2 el método handle() usa el helper request() para mejor tolerancia a los cambios.
 * @since 2.5.0 se aceptan URLs en kebab-case, convirtiendo a camelCase.
 * @since 2.6.0 se añade el pipeline para la ejecución de los middleware.
 */
 
class App extends Kernel{

    /**
     * Lee los ajustes de src/config/.env una vez por petición o ejecución de PHP.
     *
     * El fichero es opcional y admite una asignación NOMBRE=valor por línea.
     * Se omiten las líneas vacías y los comentarios que empiezan por # o punto y coma.
     * Los valores se conservan como texto para que env() los convierta al tipo solicitado.
     *
     * @return array<string, string> Ajustes del fichero local.
     * @throws RuntimeException Si el fichero existe y es ilegible o contiene una asignación inválida.
     */
    public static function loadEnv():array{
        static $loaded = null;
        if($loaded !== null)
            return $loaded;

        $file = dirname(__DIR__, 2).'/config/.env';
        if(!file_exists($file))
            return $loaded = [];

        // Convierte el aviso de lectura de PHP en un error de configuración.
        $lines = @file($file, FILE_IGNORE_NEW_LINES);
        if($lines === false)
            throw new RuntimeException('No se pudo leer el fichero de entorno de la aplicación.');

        $values = [];
        foreach($lines as $index => $line){
            // Algunos editores de Windows guardan los ficheros UTF-8 con BOM.
            if($index === 0 && str_starts_with($line, "\xEF\xBB\xBF"))
                $line = substr($line, 3);

            $line = trim($line);
            if($line === '' || $line[0] === '#' || $line[0] === ';')
                continue;

            // Los signos igual que sigan al primero forman parte del valor.
            $parts = explode('=', $line, 2);
            $name = trim($parts[0]);
            $lineNumber = $index + 1;
            if(count($parts) !== 2 || !preg_match('/\A[A-Z_][A-Z0-9_]*\z/', $name))
                throw new RuntimeException("Ajuste inválido en src/config/.env, línea {$lineNumber}.");

            $value = trim($parts[1]);
            if(str_starts_with($value, '"')){
                // Las comillas dobles admiten los escapes de JSON.
                $value = json_decode($value);
                if(!is_string($value))
                    throw new RuntimeException("Valor entre comillas inválido en src/config/.env, línea {$lineNumber}.");
            }elseif(str_starts_with($value, "'")){
                // Las comillas simples conservan el texto literalmente.
                if(strlen($value) < 2 || !str_ends_with($value, "'"))
                    throw new RuntimeException("Valor entre comillas inválido en src/config/.env, línea {$lineNumber}.");

                $value = substr($value, 1, -1);
            }

            // Si una clave se repite, prevalece su última aparición.
            $values[$name] = $value;
        }

        // Solo guarda los valores una vez validado todo el fichero.
        return $loaded = $values;
    }
    
    
    /**
     * Inicialización de la sesión
     *
     * @return void
     */
    protected function bootSession(): void{
        // ajusta el nombre y tiempo de sesión (se configura en config.php)
        session_name(SESSION_NAME);
        ini_set('session.gc_maxlifetime', SESSION_TIME);
        
        
        // parámetros de la cookie de sesión (se configuran en config.php)
        session_set_cookie_params([
            'lifetime'  => SESSION_COOKIE_EXPIRE,   // duración de la cookie
            'path'      => '/',                     // disponible en todo el dominio
            'domain'    => '',                      // por defecto el dominio actual
            'secure'    => SESSION_COOKIE_SECURE,   // solo sobre HTTPS
            'httponly'  => SESSION_COOKIE_HTTPONLY, // no accesible desde JavaScript
            'samesite'  => 'Lax'                    // evita el envío en peticiones cross-site
        ]);
        
        // inicia la gestión de sesiones
        session_start();
    }
    
    
    
    /**
     * Ejecuta la operación que corresponde a la ruta solicitada.
     *
     * Redirige al login si hace falta identificarse. ErrorHandler prepara
     * la respuesta para las demás excepciones del despacho.
     *
     * @return Response Respuesta del controlador, de un middleware o del manejador de errores.
     */
    protected function dispatch():Response{
        // Estos valores también se usan si la resolución falla y se muestra el informe de depuración.
        $controller = $method = '';
        $parameters = [];
        $routedUrl = null;

        try{
            $routing = defined('ROUTING') ? ROUTING : 'DIRECT';
            $destination = null;

            if($routing === 'ROUTER' || $routing === 'BOTH'){
                // Solo el path se compara con las reglas. La consulta sigue disponible en Request.
                $requestedUrl = $this->request->getUrl();
                $path = explode('?', $requestedUrl, 2)[0];
                $destination = $this->resolveRoute($path);

                if($destination !== null){
                    // Guardamos el alias y su consulta para regresar a esta página tras el login.
                    $routedUrl = ltrim($requestedUrl, '/\\');
                }elseif($routing === 'ROUTER'){
                    throw new NotFoundException('La URL indicada no coincide con ninguna ruta.');
                }
            }elseif($routing !== 'DIRECT'){
                throw new ConfigException('ROUTING debe ser DIRECT, ROUTER o BOTH.');
            }

            // DIRECT y las peticiones sin regla en BOTH usan el mapeo clásico.
            [$controller, $method, $parameters] = $destination ?? $this->resolveDirect();

            // si el controlador calculado anteriormente no existe...
            if(!class_exists($controller))
                throw new NotFoundException("La URL indicada no existe.");
                
            // crea una instancia del controlador.
            $controllerInstance = new $controller();
            
            // comprueba si ese controlador tiene ese método y éste puede ser invocado
            if(!is_callable([$controllerInstance, $method]))
                throw new NotFoundException("La operación indicada no existe.");
                
            // recupera los middlewares a aplicar
            $middlewares = defined('MIDDLEWARES') ? MIDDLEWARES : [];
            
            // Pipeline para la ejecución de los middlewares
            return $this->runPipeline($this->request, $middlewares,
                function ($request) use ($controllerInstance, $method, $parameters) {
                    
                    // Los argumentos llegan en el orden de sus segmentos en la URL.
                    return $controllerInstance->$method(...$parameters);
                });
            
        }catch(NotIdentifiedException $e){
            ErrorHandler::report($e);
            
            // recuperamos la operación para la redirección tras login, que puede ser (por orden de prioridad):
            // - la indicada en la excepción
            // - la operación que se estaba intentando hacer
            // - lo que diga el fichero de config
            // - la portada del sitio
            $redirectUrl = $e->getUrl() ?? $routedUrl ?? $this->request->get('url') ?? REDIRECT_AFTER_LOGIN ?? '/';
            
            // guardamos en sesión la operación a la que queramos redirigir tras login
            Session::set('_pending_operation', "/{$redirectUrl}");
            
            // ... y redirigimos a login (tras el login recuperaremos la operación pendiente).
            return redirect('/Login');
            
            
        }catch(Throwable $t){
            return ErrorHandler::response($t, $controller, $method, $parameters);
        }
    }
    
    
    
    /**
     * Resuelve la operación recibida en el parámetro url con el mapeo clásico.
     *
     * @return array
     */
    private function resolveDirect():array{
        $url = $this->request->get('url');
        // libro/add-ejemplar/3 se convierte en LibroController::addEjemplar(3).
        $segments = $url ? explode('/', rtrim($url, '/')) : [];
        $controller = empty($segments[0])
            ? DEFAULT_CONTROLLER
            : kebabToCamel(strtolower(array_shift($segments)), true).'Controller';

        $method = empty($segments[0])
            ? DEFAULT_METHOD
            : kebabToCamel(strtolower(array_shift($segments)));

        return [$controller, $method, $segments];
    }


    /**
     * Carga las reglas declaradas en PHP y busca el destino de la ruta solicitada.
     *
     * @param string $path
     * @return array|null
     */
    private function resolveRoute(string $path):?array{
        $file = dirname(__DIR__, 2).'/config/routes.php';
        if(!is_readable($file))
            throw new ConfigException('No se pudo leer config/routes.php.');

        $routes = require $file;
        if(!is_array($routes))
            throw new ConfigException('El fichero config/routes.php debe devolver un array.');

        return (new Router($routes))->match($path);
    }


    /**
     * Método handle
     * 
     * @return Response la respuesta que será enviada al cliente.
     */
    public function handle():Response{
        
        // inicializa los parámetros de sesión y la sesión
        $this->bootSession();
        
        // crea un objeto Request a partir de los datos de la petición del cliente
        $this->request = Request::createFromGlobals(); 
        
        // inicializa el sistema de identificación
        // actualiza los datos de la Request con el usuario identificado
        $this->request->user = Login::init();
        
        // despacha, ejecuta y trata excepciones
        return $this->dispatch();
    }
}
