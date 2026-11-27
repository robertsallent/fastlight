<?php

/**
 * Resuelve el camino de una petición mediante las reglas de config/routes.php.
 */
class Router{

    /** @var array Reglas preparadas en el mismo orden que en el fichero de rutas. */
    private array $rules = [];

    /**
     * Valida las reglas y prepara los patrones de las rutas en orden de declaración.
     *
     * @param array $routes Mapa de patrones de URL a pares de controlador y método.
     * @throws ConfigException Si un patrón o un destino tiene un formato inválido.
     */
    public function __construct(array $routes){
        foreach($routes as $pattern => $destination){
            if(!is_string($pattern) || !str_starts_with($pattern, '/') || strpbrk($pattern, '?#') !== false)
                throw new ConfigException('Cada ruta debe empezar por / y no puede incluir consulta ni fragmento.');

            // La clase puede incluir un namespace. El método es un nombre simple.
            if(!is_array($destination) || array_keys($destination) !== [0, 1]
                || !is_string($destination[0]) || !preg_match('/\A\\\\?(?:[a-z_\x80-\xff][a-z0-9_\x80-\xff]*\\\\)*[a-z_\x80-\xff][a-z0-9_\x80-\xff]*\z/i', $destination[0])
                || !is_string($destination[1]) || !preg_match('/\A[a-z_\x80-\xff][a-z0-9_\x80-\xff]*\z/i', $destination[1]))
                throw new ConfigException("La ruta {$pattern} debe indicar [Controlador::class, 'metodo'].");

            $segments = self::splitPath($pattern);
            $parameterNames = [];
            foreach($segments as $index => $segment){
                if($segment === '')
                    throw new ConfigException("La ruta {$pattern} contiene un segmento vacío.");

                if(strpbrk($segment, '{}') === false){
                    // Se escapa el segmento fijo y se compara sin distinguir mayúsculas en UTF-8.
                    $segments[$index] = '~\\A'.preg_quote($segment, '~').'\\z~iu';
                    continue;
                }

                if(!preg_match('/\A\{([a-z_][a-z0-9_]*)\}\z/i', $segment, $matches) || isset($parameterNames[$matches[1]]))
                    throw new ConfigException("La ruta {$pattern} contiene un parámetro inválido o repetido.");

                // null identifica un parámetro, que se entrega tal como llegó.
                $parameterNames[$matches[1]] = true;
                $segments[$index] = null;
            }

            $this->rules[] = [$segments, $destination[0], $destination[1]];
        }
    }


    /**
     * Busca la primera regla coincidente para un camino sin cadena de consulta.
     *
     * @param string $path Camino de la URL, sin cadena de consulta.
     * @return array|null Controlador, método y argumentos posicionales, o null si no hay coincidencia.
     */
    public function match(string $path):?array{
        // Separa antes de decodificar para que un carácter codificado no cambie los segmentos.
        $segments = array_map('rawurldecode', self::splitPath($path));

        foreach($this->rules as [$pattern, $controller, $method]){
            if(count($pattern) !== count($segments))
                continue;

            $parameters = [];

            foreach($pattern as $index => $segment){
                $value = $segments[$index];
                if($value === '' || ($segment !== null && preg_match($segment, $value) !== 1))
                    continue 2;

                if($segment === null)
                    $parameters[] = $value;
            }

            return [$controller, $method, $parameters];
        }

        return null;
    }


    /**
     * Separa el camino y admite una barra final opcional. La raíz tiene cero segmentos.
     *
     * @param string $path Camino de la URL que se va a dividir.
     * @return array
     */
    private static function splitPath(string $path):array{
        if($path === '/' || $path === '')
            return [];

        if(str_starts_with($path, '/'))
            $path = substr($path, 1);

        if(str_ends_with($path, '/'))
            $path = substr($path, 0, -1);

        return explode('/', $path);
    }
}
