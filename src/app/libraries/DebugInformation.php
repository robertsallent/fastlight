<?php

/**
 * Prepara el informe HTML que acompaña a los errores en modo DEBUG.
 */
class DebugInformation{

    /**
     * Excepción o error que origina el informe.
     *
     * @var Throwable
     */
    private Throwable $throwable;
    /**
     * Nombre del controlador al que se dirigió la petición.
     *
     * @var string
     */
    private string $controller;
    /**
     * Método del controlador al que se dirigió la petición.
     *
     * @var string
     */
    private string $method;
    /**
     * Argumentos posicionales de la ruta.
     *
     * @var array
     */
    private array $parameters;

    /**
     * Inicializa el informe con el error y los datos de la operación.
     *
     * @param Throwable $t Error o excepción que se va a mostrar.
     * @param string $controlador Nombre del controlador resuelto.
     * @param string $metodo Método solicitado.
     * @param array $parametros Argumentos posicionales de la ruta.
     */
    public function __construct(
        Throwable $t,
        string $controlador,
        string $metodo,
        array $parametros = []
    ){
        $this->throwable = $t;
        $this->controller = $controlador;
        $this->method = $metodo;
        $this->parameters = $parametros;
    }

    /**
     * Genera el informe HTML con los apartados de diagnóstico configurados.
     *
     * @return string
     */
    public function toHtml():string{
        $type = self::escape($this->throwable->type ?? get_class($this->throwable));
        $message = self::escape($this->throwable->getMessage() ?: 'Sin mensaje de error.');
        $options = DEBUG_INFO;
        $report = <<<HTML
            <section class="debug-report" aria-label="Informe de depuración">
                <header class="debug-report-header">
                    <h2>Informe de depuración</h2>
                    <p class="debug-error-type"><code>{$type}</code></p>
                    <p class="debug-error-message">{$message}</p>
                </header>
            HTML;

        // DEBUG_INFO indica qué contexto se puede mostrar debajo del mensaje.
        if(in_array('trace', $options, true)){
            $route = self::fields([
                'Controlador' => $this->controller ?: null,
                'Método' => $this->method ?: null,
                'Parámetros de ruta' => $this->parameters ? count($this->parameters) : null,
                'Archivo' => $this->throwable->getFile(),
                'Línea' => $this->throwable->getLine(),
            ]);
            $report .= self::panel('Origen y traza', $route.self::trace($this->throwable), true);
        }

        if(in_array('request', $options, true)){
            $request = request();
            $http = self::fields([
                'Método HTTP' => $request->method,
                'Ruta solicitada' => self::urlWithoutQuery($request->url),
                'Ruta anterior' => self::urlWithoutQuery($request->previousUrl),
                'Token CSRF' => $request->csrfToken || isset($request->posts()['csrf_token']) ? 'Recibido' : 'Sin token',
            ]);
            $http .= self::payload('GET', $request->gets());
            $http .= self::payload('POST', $request->posts());
            $http .= self::payload('Cookies', array_fill_keys(array_keys($request->cookies()), '[oculto]'));
            $http .= self::payload('Archivos subidos', $_FILES);
            $report .= self::panel('Petición HTTP', $http);
        }

        if(in_array('user', $options, true)){
            $user = user();
            $request = request();
            $report .= self::panel('Usuario y cliente', self::fields([
                'Usuario' => $user->displayname ?? 'Sin identificar',
                'Correo' => $user->email ?? null,
                'Roles' => isset($user->roles) ? implode(', ', (array) $user->roles) : null,
                'IP remota' => $request->getIp(),
                'Navegador' => $request->getUserAgent(),
            ]));
        }

        if(in_array('session', $options, true))
            $report .= self::panel('Variables de sesión', self::payload('SESSION', Session::all()));

        return $report.'</section>';
    }

    /**
     * Escapa un valor antes de insertarlo en el HTML del informe.
     *
     * @param string|int $value
     * @return string
     */
    private static function escape(string|int $value):string{
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // Cada bloque usa el desplegable nativo del navegador, accesible con el teclado.
    /**
     * Genera el bloque desplegable de un apartado del informe.
     *
     * @param string $title Título visible del apartado.
     * @param string $content HTML del apartado.
     * @param bool $open Indica si el apartado se abre inicialmente.
     * @return string
     */
    private static function panel(string $title, string $content, bool $open = false):string{
        $title = self::escape($title);
        $openAttribute = $open ? ' open' : '';
        return "<details class=\"debug-panel\"{$openAttribute}><summary>{$title}</summary>"
            ."<div class=\"debug-panel-body\">{$content}</div></details>";
    }

    /**
     * Genera una lista de campos HTML a partir de sus etiquetas y valores.
     *
     * @param array $fields Mapa de etiquetas a valores del informe.
     * @return string
     */
    private static function fields(array $fields):string{
        $list = '<dl class="debug-fields">';
        foreach($fields as $label => $value){
            if($value === null || $value === '')
                continue;

            $list .= '<div><dt>'.self::escape($label).'</dt><dd>'.self::escape($value).'</dd></div>';
        }
        return $list.'</dl>';
    }

    /**
     * Extrae la URL sin la cadena de consulta ni el fragmento.
     *
     * @param string|null $url URL que se va a presentar en el informe.
     * @return string|null
     */
    private static function urlWithoutQuery(?string $url):?string{
        return $url === null ? null : substr($url, 0, strcspn($url, '?#'));
    }

    /**
     * Genera una lista HTML con las llamadas y sus ubicaciones.
     *
     * @param Throwable $throwable Error del que se obtiene la traza.
     * @return string
     */
    private static function trace(Throwable $throwable):string{
        $frames = $throwable->getTrace();
        if(!$frames)
            return '<p>No hay llamadas anteriores en la traza.</p>';

        // Los argumentos pueden contener claves o credenciales. La traza muestra la llamada y su origen.
        $list = '<h3>Traza de llamadas</h3><ol class="debug-trace" start="0">';
        foreach($frames as $frame){
            $call = ($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? '').'()';
            $location = isset($frame['file']) ? $frame['file'].':'.($frame['line'] ?? '?') : 'Llamada interna de PHP';
            $list .= '<li><code>'.self::escape($call).'</code><span>'.self::escape($location).'</span></li>';
        }
        return $list.'</ol>';
    }

    /**
     * Genera la representación HTML de los datos de un bloque después de ocultar campos sensibles.
     *
     * @param string $title Título visible del bloque.
     * @param array $data Datos que se van a formatear.
     * @return string
     */
    private static function payload(string $title, array $data):string{
        $title = self::escape($title);
        $formatted = json_encode(self::redact($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $content = $data
            ? '<pre class="debug-data">'.self::escape($formatted ?: '{}').'</pre>'
            : '<p>Sin datos.</p>';

        return '<div class="debug-payload"><h3>'.$title.'</h3>'.$content.'</div>';
    }

    /**
     * Oculta los campos sensibles también dentro de arrays anidados.
     *
     * @param array $data
     * @param int $depth
     * @return array
     */
    private static function redact(array $data, int $depth = 0):array{
        if($depth >= 6)
            return ['…' => '[límite de profundidad]'];

        foreach($data as $key => $value){
            if(preg_match('/password|passwd|contraseñ|passphrase|token|secret|cookie|authorization|api.?key|app.?key|private.?key|credential|tmp_name|php.?sess.?id|^pass$/iu', (string) $key)){
                $data[$key] = '[oculto]';
            }elseif(is_array($value)){
                $data[$key] = self::redact($value, $depth + 1);
            }elseif(is_object($value)){
                $data[$key] = '[Objeto '.get_class($value).']';
            }
        }
        return $data;
    }
}
